<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Unit\Model\Report;

use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Model\Report\Granularity;

class GranularityTest extends TestCase
{
    public function testWeekBucketsStartOnMonday(): void
    {
        // 2026-03-04 is a Wednesday, 2026-03-15 a Sunday.
        $this->assertSame(['2026-03-02', '2026-03-09'], Granularity::Week->buckets('2026-03-04', '2026-03-15'));
    }

    public function testMonthBucketsCoverPartialMonths(): void
    {
        $this->assertSame(
            ['2026-01-01', '2026-02-01', '2026-03-01'],
            Granularity::Month->buckets('2026-01-31', '2026-03-01')
        );
    }

    public function testDayBucketsAreInclusive(): void
    {
        $this->assertSame(['2026-02-28', '2026-03-01'], Granularity::Day->buckets('2026-02-28', '2026-03-01'));
    }
}
