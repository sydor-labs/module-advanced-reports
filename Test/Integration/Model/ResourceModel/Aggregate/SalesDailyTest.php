<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Model\ResourceModel\Aggregate;

use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Model\ResourceModel\Aggregate\SalesDaily;
use Sydor\AdvancedReports\Test\Integration\Fixture\SalesOrderWriter;

// Config fixtures are applied per method only, so each test pins the store timezone itself.
#[DbIsolation(true)]
class SalesDailyTest extends TestCase
{
    private SalesDaily $aggregate;
    private SalesOrderWriter $orders;

    protected function setUp(): void
    {
        $this->aggregate = Bootstrap::getObjectManager()->create(SalesDaily::class);
        $this->orders = new SalesOrderWriter();
    }

    #[Config('general/locale/timezone', 'Europe/Kyiv', 'store', 'default')]
    public function testGroupsOrdersByStoreLocalDay(): void
    {
        // Kyiv is UTC+3 in summer: 20:30 UTC is still June 1st there, 21:30 UTC is already June 2nd.
        $this->orders->create(['created_at' => '2026-06-01 20:30:00']);
        $this->orders->create(['created_at' => '2026-06-01 21:30:00']);

        $this->aggregate->rebuild('2026-06-01', '2026-06-02');

        $this->assertSame(['2026-06-01' => 1, '2026-06-02' => 1], $this->ordersPerDay());
    }

    #[Config('general/locale/timezone', 'Europe/Kyiv', 'store', 'default')]
    public function testStoresAdditiveAmountsInGlobalCurrency(): void
    {
        $common = ['created_at' => '2026-05-10 10:00:00', 'base_to_global_rate' => 2];
        $this->orders->create($common + [
            'base_grand_total' => 100,
            'base_subtotal' => 90,
            'base_discount_amount' => -5,
            'base_tax_amount' => 4,
            'base_shipping_amount' => 11,
            'base_total_invoiced' => 100,
            'total_qty_ordered' => 2,
        ]);
        $this->orders->create($common + [
            'base_grand_total' => 50,
            'base_subtotal' => 50,
            'base_discount_amount' => 0,
            'base_tax_amount' => 0,
            'base_shipping_amount' => 0,
            'base_total_invoiced' => 0,
            'total_qty_ordered' => 3,
        ]);

        $this->aggregate->rebuild('2026-05-10', '2026-05-10');

        $rows = $this->rows();
        $this->assertCount(1, $rows);
        $this->assertSame(2, (int)$rows[0]['orders_count']);
        $this->assertEqualsWithDelta(5.0, (float)$rows[0]['items_qty'], 0.0001);
        $this->assertEqualsWithDelta(300.0, (float)$rows[0]['gross_revenue'], 0.0001);
        $this->assertEqualsWithDelta(280.0, (float)$rows[0]['subtotal'], 0.0001);
        $this->assertEqualsWithDelta(10.0, (float)$rows[0]['discount'], 0.0001);
        $this->assertEqualsWithDelta(8.0, (float)$rows[0]['tax'], 0.0001);
        $this->assertEqualsWithDelta(22.0, (float)$rows[0]['shipping'], 0.0001);
        $this->assertEqualsWithDelta(200.0, (float)$rows[0]['invoiced'], 0.0001);
    }

    #[Config('general/locale/timezone', 'Europe/Kyiv', 'store', 'default')]
    public function testCountsCanceledOrders(): void
    {
        $this->orders->create(['created_at' => '2026-05-11 10:00:00']);
        $this->orders->create([
            'created_at' => '2026-05-11 11:00:00',
            'state' => 'canceled',
            'status' => 'canceled',
            'base_total_canceled' => 100,
        ]);

        $this->aggregate->rebuild('2026-05-11', '2026-05-11');

        $totals = $this->totals();
        $this->assertSame(2, $totals['orders_count']);
        $this->assertSame(1, $totals['canceled_count']);
        $this->assertEqualsWithDelta(100.0, $totals['canceled_amount'], 0.0001);
    }

    #[Config('general/locale/timezone', 'Europe/Kyiv', 'store', 'default')]
    public function testGuestAndVirtualOrdersShareEmptyDimensions(): void
    {
        $this->orders->create([
            'created_at' => '2026-05-12 10:00:00',
            'customer_group_id' => null,
            'shipping_method' => null,
        ]);
        $this->orders->create([
            'created_at' => '2026-05-12 11:00:00',
            'customer_group_id' => 0,
            'shipping_method' => null,
        ]);

        $this->aggregate->rebuild('2026-05-12', '2026-05-12');

        $rows = $this->rows();
        $this->assertCount(1, $rows);
        $this->assertSame(0, (int)$rows[0]['customer_group_id']);
        $this->assertSame('', $rows[0]['shipping_method']);
        $this->assertSame(2, (int)$rows[0]['orders_count']);
    }

    #[Config('general/locale/timezone', 'Europe/Kyiv', 'store', 'default')]
    public function testIncrementalRefreshMatchesFullRebuild(): void
    {
        $oldDay = gmdate('Y-m-d', strtotime('-120 days'));
        $middleDay = gmdate('Y-m-d', strtotime('-60 days'));
        $newDay = gmdate('Y-m-d', strtotime('-1 day'));
        $oldOrder = $this->orders->create(['created_at' => "$oldDay 10:00:00", 'updated_at' => "$oldDay 10:00:00"]);
        $this->orders->create(['created_at' => "$middleDay 10:00:00", 'updated_at' => "$middleDay 10:00:00"]);
        $this->aggregate->refresh();

        // A late refund of an old order and a brand-new order arrive after the first run.
        $this->orders->update($oldOrder, ['base_total_refunded' => 40, 'state' => 'closed', 'status' => 'closed']);
        $this->orders->create(['created_at' => "$newDay 10:00:00"]);
        $this->aggregate->refresh();
        $incremental = $this->rows();

        $this->aggregate->rebuild();

        // The test database may already hold orders, so compare everything but count only this test's days.
        $this->assertEquals($this->rows(), $incremental);
        $perDay = $this->ordersPerDay();
        $this->assertSame(1, $perDay[$middleDay] ?? 0);
        $this->assertGreaterThanOrEqual(1, $perDay[$newDay] ?? 0);
        $refunded = array_column(
            array_filter($incremental, static fn (array $row): bool => $row['order_status'] === 'closed'),
            'refunded',
            'period'
        );
        $this->assertEqualsWithDelta(40.0, (float)$refunded[$oldDay], 0.0001);
        $this->assertSame('ok', $this->aggregate->getState()['status']);
    }

    #[Config('general/locale/timezone', 'Europe/Kyiv', 'store', 'default')]
    public function testReportsLastUpdateOfDayRange(): void
    {
        $this->orders->create(['created_at' => '2026-04-10 10:00:00']);

        $this->aggregate->rebuild('2026-04-10', '2026-04-10');

        $this->assertNotNull($this->aggregate->getLastUpdatedAt('2026-04-01', '2026-04-30'));
        $this->assertNull($this->aggregate->getLastUpdatedAt('2026-05-01', '2026-05-31'));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function rows(): array
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $rows = $connection->fetchAll(
            $connection->select()
                ->from($resource->getTableName(SalesDaily::TABLE))
                ->order(['period', 'store_id', 'order_status', 'customer_group_id'])
        );

        return array_map(static function (array $row): array {
            unset($row['id'], $row['updated_at']);
            return $row;
        }, $rows);
    }

    /**
     * @return array<string, int>
     */
    private function ordersPerDay(): array
    {
        $perDay = [];
        foreach ($this->rows() as $row) {
            $perDay[$row['period']] = ($perDay[$row['period']] ?? 0) + (int)$row['orders_count'];
        }

        return $perDay;
    }

    /**
     * @return array{orders_count: int, canceled_count: int, canceled_amount: float}
     */
    private function totals(): array
    {
        $totals = ['orders_count' => 0, 'canceled_count' => 0, 'canceled_amount' => 0.0];
        foreach ($this->rows() as $row) {
            $totals['orders_count'] += (int)$row['orders_count'];
            $totals['canceled_count'] += (int)$row['canceled_count'];
            $totals['canceled_amount'] += (float)$row['canceled_amount'];
        }

        return $totals;
    }
}
