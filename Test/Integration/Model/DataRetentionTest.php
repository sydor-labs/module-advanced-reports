<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Model\DataRetention;
use Sydor\AdvancedReports\Model\ResourceModel\Aggregate\SalesDaily;
use Sydor\AdvancedReports\Model\ResourceModel\Snapshot as SnapshotResource;

#[DbIsolation(true)]
class DataRetentionTest extends TestCase
{
    private const int DAY = 86400;

    #[Config('sydor_advreports/retention/manual_days', 90)]
    #[Config('sydor_advreports/retention/cron_daily_days', 30)]
    #[Config('sydor_advreports/retention/cron_weekly_days', 365)]
    #[Config('sydor_advreports/retention/cron_monthly_days', 0)]
    #[Config('sydor_advreports/retention/failed_days', 7)]
    public function testAppliesTieredRules(): void
    {
        $expiredManual = $this->insertSnapshot('manual', 0, 'complete', 100);
        $freshManual = $this->insertSnapshot('manual', 30, 'complete', 10);
        $pinnedManual = $this->insertSnapshot('manual', 0, 'complete', 400, true);
        $expiredDaily = $this->insertSnapshot('cron', 0, 'complete', 40);
        $keptWeekly = $this->insertSnapshot('cron', 6, 'complete', 40);
        $keptMonthly = $this->insertSnapshot('cron', 30, 'complete', 4000);
        $expiredFailed = $this->insertSnapshot('cron', 30, 'failed', 8);
        $processing = $this->insertSnapshot('manual', 0, 'processing', 1);

        $result = Bootstrap::getObjectManager()->create(DataRetention::class)->apply();

        $remaining = $this->snapshotIds();
        $this->assertNotContains($expiredManual, $remaining);
        $this->assertNotContains($expiredDaily, $remaining);
        $this->assertNotContains($expiredFailed, $remaining);
        $this->assertContains($freshManual, $remaining);
        $this->assertContains($pinnedManual, $remaining);
        $this->assertContains($keptWeekly, $remaining);
        $this->assertContains($keptMonthly, $remaining, 'Monthly retention 0 keeps reports forever.');
        $this->assertContains($processing, $remaining, 'Recent processing snapshots are left alone.');
        $this->assertArrayNotHasKey('cron_monthly_days', $result);
    }

    public function testFailsSnapshotsStuckInProcessing(): void
    {
        $stuck = $this->insertSnapshot('manual', 0, 'processing', 1);

        Bootstrap::getObjectManager()->create(DataRetention::class)->apply();

        $this->assertSame('failed', $this->snapshotStatus($stuck));
    }

    #[Config('sydor_advreports/retention/facts_days', 1500)]
    public function testRemovesAggregatedDaysOnlyWhenEnabled(): void
    {
        $connection = $this->connection();
        $table = Bootstrap::getObjectManager()->get(ResourceConnection::class)->getTableName(SalesDaily::TABLE);
        $connection->insert($table, ['period' => gmdate('Y-m-d', time() - 2000 * self::DAY), 'store_id' => 1]);
        $connection->insert($table, ['period' => gmdate('Y-m-d', time() - 100 * self::DAY), 'store_id' => 1]);

        $result = Bootstrap::getObjectManager()->create(DataRetention::class)->apply();

        $this->assertSame(1, $result['facts_days']);
    }

    private function insertSnapshot(
        string $source,
        int $spanDays,
        string $status,
        int $ageDays,
        bool $pinned = false
    ): int {
        static $sequence = 0;
        $updatedAt = gmdate('Y-m-d H:i:s', time() - $ageDays * self::DAY - 60);
        $this->connection()->insert($this->table(), [
            'report_type' => 'sales_overview',
            'period_from' => '2025-01-01',
            'period_to' => gmdate('Y-m-d', strtotime('2025-01-01 +' . $spanDays . ' days')),
            'granularity' => 'day',
            'filters' => '{}',
            'filter_hash' => 'retention-' . ++$sequence . '-' . uniqid(),
            'status' => $status,
            'source' => $source,
            'is_pinned' => (int)$pinned,
            'created_at' => $updatedAt,
            'updated_at' => $updatedAt,
        ]);

        return (int)$this->connection()->lastInsertId($this->table());
    }

    /**
     * @return int[]
     */
    private function snapshotIds(): array
    {
        return array_map('intval', $this->connection()->fetchCol(
            $this->connection()->select()->from($this->table(), ['snapshot_id'])
        ));
    }

    private function snapshotStatus(int $snapshotId): string
    {
        return (string)$this->connection()->fetchOne(
            $this->connection()->select()->from($this->table(), ['status'])->where('snapshot_id = ?', $snapshotId)
        );
    }

    private function table(): string
    {
        return Bootstrap::getObjectManager()->get(ResourceConnection::class)->getTableName(SnapshotResource::TABLE);
    }

    private function connection(): \Magento\Framework\DB\Adapter\AdapterInterface
    {
        return Bootstrap::getObjectManager()->get(ResourceConnection::class)->getConnection();
    }
}
