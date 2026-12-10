<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Api\ReportTypeInterface;
use Sydor\AdvancedReports\Model\Report\ReportData;
use Sydor\AdvancedReports\Model\Report\ReportFilter;
use Sydor\AdvancedReports\Model\ReportTypePool;
use Sydor\AdvancedReports\Model\ResourceModel\Aggregate\SalesDaily;
use Sydor\AdvancedReports\Model\ResourceModel\Snapshot as SnapshotResource;
use Sydor\AdvancedReports\Model\SnapshotGenerator;
use Sydor\AdvancedReports\Model\SnapshotSource;
use Sydor\AdvancedReports\Test\Integration\Fixture\SalesOrderWriter;

#[DbIsolation(true)]
class SnapshotGeneratorTest extends TestCase
{
    private SnapshotGenerator $generator;
    private SalesOrderWriter $orders;

    protected function setUp(): void
    {
        $this->generator = Bootstrap::getObjectManager()->create(SnapshotGenerator::class);
        $this->orders = new SalesOrderWriter();
    }

    #[Config('general/locale/timezone', 'UTC', 'store', 'default')]
    public function testBuildsSalesOverviewWithFilters(): void
    {
        $this->orders->create(['created_at' => '2025-02-03 10:00:00', 'base_grand_total' => 100]);
        $this->orders->create(['created_at' => '2025-02-03 11:00:00', 'base_grand_total' => 60]);
        $this->orders->create([
            'created_at' => '2025-02-05 10:00:00',
            'base_grand_total' => 40,
            'payment_method' => 'banktransfer',
        ]);
        $this->orders->create([
            'created_at' => '2025-02-05 12:00:00',
            'base_grand_total' => 30,
            'state' => 'canceled',
            'status' => 'canceled',
            'base_total_canceled' => 30,
        ]);
        Bootstrap::getObjectManager()->create(SalesDaily::class)->rebuild('2025-02-01', '2025-02-07');

        $all = $this->generator->generate('sales_overview', $this->filter([]), SnapshotSource::Manual, 1);
        $checkmoOnly = $this->generator->generate(
            'sales_overview',
            $this->filter(['payment_method' => ['checkmo']]),
            SnapshotSource::Manual
        );

        $this->assertSame('complete', $all->getStatus());
        $this->assertSame(4, $all->getOrdersCount());
        $this->assertSame(1, $all->getCanceledCount());
        $this->assertEqualsWithDelta(200.0, $all->getRevenue(), 0.0001);
        $this->assertEqualsWithDelta(200.0 / 3, $all->getAvgOrderValue(), 0.0001);
        $this->assertSame(1, $all->getCreatedBy());
        $this->assertSame(3, $checkmoOnly->getOrdersCount());

        $data = ReportData::fromArray(Bootstrap::getObjectManager()->get(Json::class)
            ->unserialize((string)$all->getReportData()));
        $this->assertCount(7, $data->rows, 'Every day of the period is present, empty days as zeros.');
        $this->assertSame(0, $data->rows[1]['orders_count']);
    }

    #[Config('general/locale/timezone', 'UTC', 'store', 'default')]
    #[Config('sydor_advreports/indicators/min_orders', 1)]
    #[Config('sydor_advreports/indicators/revenue_change_percent', 20)]
    public function testComparesWithPreviousPeriodAndRaisesIndicators(): void
    {
        // Previous period 2025-01-25..2025-01-31 earned 1000, the report period 2025-02-01..07 only 400.
        $this->orders->create(['created_at' => '2025-01-28 10:00:00', 'base_grand_total' => 1000]);
        $this->orders->create(['created_at' => '2025-02-03 10:00:00', 'base_grand_total' => 400]);
        Bootstrap::getObjectManager()->create(SalesDaily::class)->rebuild('2025-01-20', '2025-02-10');

        $snapshot = $this->generator->generate('sales_overview', $this->filter([]), SnapshotSource::Manual);

        $json = Bootstrap::getObjectManager()->get(Json::class);
        $comparison = $json->unserialize((string)$snapshot->getComparison());
        $this->assertSame(['2025-01-25', '2025-01-31'], [$comparison['previous_from'], $comparison['previous_to']]);
        $this->assertEqualsWithDelta(1000.0, $comparison['metrics']['revenue']['previous'], 0.0001);
        $this->assertEqualsWithDelta(-60.0, $comparison['metrics']['revenue']['change_percent'], 0.0001);

        $indicators = array_column($json->unserialize((string)$snapshot->getIndicators()), 'severity', 'metric');
        $this->assertSame('critical', $indicators['revenue']);
        $this->assertSame('critical', $snapshot->getAlertLevel());
    }

    public function testRepeatedGenerationUpdatesTheSameSnapshot(): void
    {
        $first = $this->generator->generate('sales_overview', $this->filter([]), SnapshotSource::Manual);
        $second = $this->generator->generate('sales_overview', $this->filter([]), SnapshotSource::Manual);

        $this->assertSame($first->getSnapshotId(), $second->getSnapshotId());
        $this->assertSame(1, $this->countSnapshots($first->getFilterHash()));
    }

    public function testRejectsUnknownReportType(): void
    {
        $this->expectException(NoSuchEntityException::class);

        $this->generator->generate('unknown', $this->filter([]), SnapshotSource::Manual);
    }

    public function testRejectsFiltersTheReportDoesNotSupport(): void
    {
        $generator = $this->generatorWith($this->reportType(supportedFilters: [], fails: false));

        $this->expectException(InputException::class);
        $generator->generate('test_report', $this->filter(['order_status' => ['complete']]), SnapshotSource::Manual);
    }

    public function testStoresBuildErrorOnSnapshot(): void
    {
        $generator = $this->generatorWith($this->reportType(supportedFilters: [], fails: true));

        $snapshot = $generator->generate('test_report', $this->filter([]), SnapshotSource::Cron);

        $this->assertSame('failed', $snapshot->getStatus());
        $this->assertSame('Report source is unavailable', $snapshot->getErrorMessage());
        $this->assertNotNull($snapshot->getSnapshotId());
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function filter(array $filters): ReportFilter
    {
        return ReportFilter::fromArray(['from' => '2025-02-01', 'to' => '2025-02-07'] + $filters, 366);
    }

    private function countSnapshots(string $filterHash): int
    {
        $resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
        $connection = $resource->getConnection();

        return (int)$connection->fetchOne(
            $connection->select()
                ->from($resource->getTableName(SnapshotResource::TABLE), ['COUNT(*)'])
                ->where('filter_hash = ?', $filterHash)
        );
    }

    private function generatorWith(ReportTypeInterface $reportType): SnapshotGenerator
    {
        $objectManager = Bootstrap::getObjectManager();

        return $objectManager->create(SnapshotGenerator::class, [
            'reportTypes' => $objectManager->create(ReportTypePool::class, ['reportTypes' => [$reportType]]),
        ]);
    }

    /**
     * @param string[] $supportedFilters
     */
    private function reportType(array $supportedFilters, bool $fails): ReportTypeInterface
    {
        return new class ($supportedFilters, $fails) implements ReportTypeInterface {
            /**
             * @param string[] $supportedFilters
             */
            public function __construct(private readonly array $supportedFilters, private readonly bool $fails)
            {
            }

            public function getCode(): string
            {
                return 'test_report';
            }

            public function getLabel(): string
            {
                return 'Test Report';
            }

            public function getSupportedFilters(): array
            {
                return $this->supportedFilters;
            }

            public function build(ReportFilter $filter): ReportData
            {
                if ($this->fails) {
                    throw new \RuntimeException('Report source is unavailable');
                }

                return new ReportData([], [], []);
            }
        };
    }
}
