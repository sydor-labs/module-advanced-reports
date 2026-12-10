<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Unit\Model;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Model\ScheduledPeriod;

class ScheduledPeriodTest extends TestCase
{
    /**
     * @param string[] $expected [from, to]
     */
    #[DataProvider('periodProvider')]
    public function testComputesPeriodRelativeToToday(ScheduledPeriod $period, string $today, array $expected): void
    {
        $data = $period->toFilterData(new DateTimeImmutable($today));

        $this->assertSame($expected, [$data['from'], $data['to']]);
    }

    /**
     * @return array<string, array{0: ScheduledPeriod, 1: string, 2: string[]}>
     */
    public static function periodProvider(): array
    {
        return [
            'yesterday across month end' => [ScheduledPeriod::Yesterday, '2026-03-01', ['2026-02-28', '2026-02-28']],
            // 2026-10-08 is a Thursday; 2026-10-05 is a Monday.
            'last week from a weekday' => [ScheduledPeriod::LastWeek, '2026-10-08', ['2026-09-28', '2026-10-04']],
            'last week from a Monday' => [ScheduledPeriod::LastWeek, '2026-10-05', ['2026-09-28', '2026-10-04']],
            'last week from a Sunday' => [ScheduledPeriod::LastWeek, '2026-10-11', ['2026-09-28', '2026-10-04']],
            'last month in January' => [ScheduledPeriod::LastMonth, '2026-01-15', ['2025-12-01', '2025-12-31']],
            'last month on the 31st' => [ScheduledPeriod::LastMonth, '2026-03-31', ['2026-02-01', '2026-02-28']],
            'month to date' => [ScheduledPeriod::MonthToDate, '2026-10-08', ['2026-10-01', '2026-10-07']],
            'month to date on the 1st ends in previous month' => [
                ScheduledPeriod::MonthToDate,
                '2026-10-01',
                ['2026-09-01', '2026-09-30'],
            ],
        ];
    }
}
