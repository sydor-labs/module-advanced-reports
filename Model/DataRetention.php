<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model;

use Magento\Framework\Stdlib\DateTime\DateTime;
use Psr\Log\LoggerInterface;
use Sydor\AdvancedReports\Model\Aggregation\AggregateRefresher;
use Sydor\AdvancedReports\Model\ResourceModel\Snapshot as SnapshotResource;

/**
 * Applies the retention rules: tiered snapshot lifetimes by source and period length, optional
 * aggregated data lifetime, and recovery of snapshots stuck in "processing".
 */
class DataRetention
{
    public const string RULE_MANUAL = 'manual_days';
    public const string RULE_CRON_DAILY = 'cron_daily_days';
    public const string RULE_CRON_WEEKLY = 'cron_weekly_days';
    public const string RULE_CRON_MONTHLY = 'cron_monthly_days';
    public const string RULE_FAILED = 'failed_days';
    public const string RULE_FACTS = 'facts_days';

    private const int STALE_PROCESSING_MINUTES = 30;
    private const int SECONDS_PER_DAY = 86400;

    public function __construct(
        private readonly Config $config,
        private readonly SnapshotResource $snapshotResource,
        private readonly AggregateRefresher $aggregateRefresher,
        private readonly DateTime $dateTime,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @return array<string, int> deleted or updated rows per rule
     */
    public function apply(): array
    {
        $now = $this->dateTime->gmtTimestamp();
        $result = [
            'stale_processing' => $this->snapshotResource->failStaleProcessing(
                gmdate('Y-m-d H:i:s', $now - self::STALE_PROCESSING_MINUTES * 60),
                (string)__('Generation did not finish within %1 minutes.', self::STALE_PROCESSING_MINUTES)
            ),
        ];

        // Cron snapshots are tiered by period length: a single day, up to a week, or longer.
        $snapshotRules = [
            self::RULE_FAILED => [[], null, SnapshotStatus::Failed->value],
            self::RULE_MANUAL => [[SnapshotSource::Manual->value, SnapshotSource::Api->value], null, null],
            self::RULE_CRON_DAILY => [[SnapshotSource::Cron->value], [0, 0], null],
            self::RULE_CRON_WEEKLY => [[SnapshotSource::Cron->value], [1, 6], null],
            self::RULE_CRON_MONTHLY => [[SnapshotSource::Cron->value], [7, null], null],
        ];
        foreach ($snapshotRules as $rule => [$sources, $spanDays, $status]) {
            $days = $this->config->getRetentionDays($rule);
            if ($days > 0) {
                $result[$rule] = $this->snapshotResource->deleteExpired(
                    gmdate('Y-m-d H:i:s', $now - $days * self::SECONDS_PER_DAY),
                    $sources,
                    $spanDays,
                    $status
                );
            }
        }

        $factsDays = $this->config->getRetentionDays(self::RULE_FACTS);
        if ($factsDays > 0) {
            $beforeDay = gmdate('Y-m-d', $now - $factsDays * self::SECONDS_PER_DAY);
            $result[self::RULE_FACTS] = 0;
            foreach ($this->aggregateRefresher->getAggregates() as $aggregate) {
                $result[self::RULE_FACTS] += $aggregate->deleteBefore($beforeDay);
            }
        }

        $this->logger->info('Advanced Reports: retention applied', $result);

        return $result;
    }
}
