<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Report;

use DateTimeImmutable;
use Magento\Framework\Phrase;

enum Granularity: string
{
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';

    public function label(): Phrase
    {
        return match ($this) {
            self::Day => __('Day'),
            self::Week => __('Week'),
            self::Month => __('Month'),
        };
    }

    /**
     * SQL expression mapping a DATE column to the first day of its bucket (weeks start on Monday).
     */
    public function bucketExpression(string $dateColumn): string
    {
        return match ($this) {
            self::Day => $dateColumn,
            self::Week => sprintf('DATE_SUB(%1$s, INTERVAL WEEKDAY(%1$s) DAY)', $dateColumn),
            self::Month => sprintf("DATE_FORMAT(%s, '%%Y-%%m-01')", $dateColumn),
        };
    }

    /**
     * Start days (Y-m-d) of every bucket overlapping [$from, $to], so empty buckets can be shown as zeros.
     *
     * @return string[]
     */
    public function buckets(string $from, string $to): array
    {
        $cursor = $this->bucketStart(new DateTimeImmutable($from));
        $end = new DateTimeImmutable($to);
        $step = match ($this) {
            self::Day => '+1 day',
            self::Week => '+1 week',
            self::Month => '+1 month',
        };

        $buckets = [];
        while ($cursor <= $end) {
            $buckets[] = $cursor->format('Y-m-d');
            $cursor = $cursor->modify($step);
        }

        return $buckets;
    }

    private function bucketStart(DateTimeImmutable $day): DateTimeImmutable
    {
        return match ($this) {
            self::Day => $day,
            self::Week => $day->modify('monday this week'),
            self::Month => $day->modify('first day of this month'),
        };
    }
}
