<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Model\ReportType;

use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Model\Report\ReportFilter;
use Sydor\AdvancedReports\Model\ReportType\ProductPerformance;
use Sydor\AdvancedReports\Model\ResourceModel\Aggregate\ProductDaily;
use Sydor\AdvancedReports\Test\Integration\Fixture\SalesOrderWriter;

#[DbIsolation(true)]
class ProductPerformanceTest extends TestCase
{
    #[Config('general/locale/timezone', 'UTC', 'store', 'default')]
    public function testRanksProductsAndComparesWithPreviousPeriod(): void
    {
        $orders = new SalesOrderWriter();
        // Previous period (2025-04-24..30): the simple product earned 100. Report period (2025-05-01..07): 300.
        $this->addItem($orders->create(['created_at' => '2025-04-25 10:00:00']), 501, 'SKU-A', 'simple', 100);
        $current = $orders->create(['created_at' => '2025-05-02 10:00:00']);
        $this->addItem($current, 501, 'SKU-A', 'simple', 300);
        $configurable = $this->addItem($current, 502, 'SKU-B', 'configurable', 80);
        // The child of a configurable product must not be counted on its own.
        $this->addItem($current, 503, 'SKU-B-RED', 'simple', 80, $configurable);
        Bootstrap::getObjectManager()->create(ProductDaily::class)->rebuild('2025-04-20', '2025-05-10');

        $data = Bootstrap::getObjectManager()->create(ProductPerformance::class)->build(
            ReportFilter::fromArray(['from' => '2025-05-01', 'to' => '2025-05-07'], 31)
        );

        $this->assertSame(['SKU-A', 'SKU-B'], array_column($data->rows, 'sku'));
        $this->assertEqualsWithDelta(200.0, $data->rows[0]['revenue_change'], 0.0001);
        $this->assertEqualsWithDelta(2.0, $data->rows[0]['revenue_change_percent'], 0.0001);
        $this->assertNull($data->rows[1]['revenue_change_percent'], 'New products have no previous revenue.');
        $this->assertEqualsWithDelta(380.0, $data->totals['revenue'], 0.0001);

        $configurableOnly = Bootstrap::getObjectManager()->create(ProductPerformance::class)->build(
            ReportFilter::fromArray(['from' => '2025-05-01', 'to' => '2025-05-07', 'product_type' => ['configurable']], 31)
        );
        $this->assertSame(['SKU-B'], array_column($configurableOnly->rows, 'sku'));
    }

    private function addItem(
        int $orderId,
        int $productId,
        string $sku,
        string $type,
        float $rowTotal,
        ?int $parentItemId = null
    ): int {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $resource->getConnection()->insert($resource->getTableName('sales_order_item'), [
            'order_id' => $orderId,
            'parent_item_id' => $parentItemId,
            'product_id' => $productId,
            'sku' => $sku,
            'name' => 'Product ' . $sku,
            'product_type' => $type,
            'qty_ordered' => 1,
            'base_row_total' => $rowTotal,
            'base_discount_amount' => 0,
        ]);

        return (int)$resource->getConnection()->lastInsertId($resource->getTableName('sales_order_item'));
    }
}
