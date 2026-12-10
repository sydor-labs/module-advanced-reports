<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Model\ReportType;

use Magento\Framework\Exception\InputException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Model\Report\ReportData;
use Sydor\AdvancedReports\Model\Report\ReportFilter;
use Sydor\AdvancedReports\Model\ResourceModel\Aggregate\SalesDaily;
use Sydor\AdvancedReports\Model\SnapshotGenerator;
use Sydor\AdvancedReports\Model\SnapshotSource;
use Sydor\AdvancedReports\Test\Integration\Fixture\SalesOrderWriter;

#[DbIsolation(true)]
class SalesBreakdownTest extends TestCase
{
    #[Config('general/locale/timezone', 'UTC', 'store', 'default')]
    public function testBreaksSalesDownByPaymentMethodWithShares(): void
    {
        $orders = new SalesOrderWriter();
        $orders->create(['created_at' => '2025-06-02 10:00:00', 'base_grand_total' => 300]);
        $orders->create([
            'created_at' => '2025-06-03 10:00:00',
            'base_grand_total' => 100,
            'payment_method' => 'banktransfer',
        ]);
        Bootstrap::getObjectManager()->create(SalesDaily::class)->rebuild('2025-06-01', '2025-06-30');

        $snapshot = $this->generator()->generate(
            'sales_breakdown',
            $this->filter(['breakdown_by' => 'payment_method']),
            SnapshotSource::Manual
        );

        $data = ReportData::fromArray(
            Bootstrap::getObjectManager()->get(Json::class)->unserialize((string)$snapshot->getReportData())
        );
        $this->assertSame('complete', $snapshot->getStatus());
        $this->assertCount(2, $data->rows);
        $this->assertSame('Check / Money order', $data->rows[0]['value'], 'Largest revenue first, with method titles.');
        $this->assertEqualsWithDelta(0.75, $data->rows[0]['revenue_share'], 0.0001);
        $this->assertEqualsWithDelta(400.0, $data->totals['revenue'], 0.0001);
    }

    public function testFailsWithoutDimension(): void
    {
        $snapshot = $this->generator()->generate('sales_breakdown', $this->filter([]), SnapshotSource::Manual);

        $this->assertSame('failed', $snapshot->getStatus());
        $this->assertSame('Choose what to break the sales down by.', $snapshot->getErrorMessage());
    }

    public function testOverviewRejectsBreakdownOption(): void
    {
        $this->expectException(InputException::class);

        $this->generator()->generate(
            'sales_overview',
            $this->filter(['breakdown_by' => 'store_id']),
            SnapshotSource::Manual
        );
    }

    /**
     * @param array<string, mixed> $options
     */
    private function filter(array $options): ReportFilter
    {
        return ReportFilter::fromArray(['from' => '2025-06-01', 'to' => '2025-06-30'] + $options, 366);
    }

    private function generator(): SnapshotGenerator
    {
        return Bootstrap::getObjectManager()->create(SnapshotGenerator::class);
    }
}
