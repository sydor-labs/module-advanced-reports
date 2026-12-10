<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model;

use DateTimeImmutable;
use Magento\Framework\Phrase;
use Sydor\AdvancedReports\Model\Report\Granularity;

/**
 * Periods that cron snapshots are generated for, relative to "today" in the reporting timezone.
 */
enum ScheduledPeriod: string
{
    case Yesterday = 'yesterday';
    case LastWeek = 'last_week';
    case LastMonth = 'last_month';
    case MonthToDate = 'month_to_date';

    public function label(): Phrase
    {
        return match ($this) {
            self::Yesterday => __('Yesterday'),
            self::LastWeek => __('Last Week (Monday – Sunday)'),
            self::LastMonth => __('Last Month'),
            self::MonthToDate => __('Month to Date'),
        };
    }

    /**
     * @return array{from: string, to: string, granularity: string}
     */
    public function toFilterData(DateTimeImmutable $today): array
    {
        $yesterday = $today->modify('-1 day');
        [$from, $to] = match ($this) {
            self::Yesterday => [$yesterday, $yesterday],
            self::LastWeek => [$today->modify('monday last week'), $today->modify('sunday last week')],
            self::LastMonth => [$today->modify('first day of last month'), $today->modify('last day of last month')],
            // Today is still in progress, so the snapshot ends yesterday; on the 1st it equals last month
            // and is deduplicated into the same snapshot.
            self::MonthToDate => [$yesterday->modify('first day of this month'), $yesterday],
        };

        return [
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'granularity' => Granularity::Day->value,
        ];
    }
}
