<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Unit\Model\Report;

use Magento\Framework\Exception\InputException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Model\Report\Granularity;
use Sydor\AdvancedReports\Model\Report\ReportFilter;

class ReportFilterTest extends TestCase
{
    public function testHashIgnoresOptionOrderAndDuplicates(): void
    {
        $first = ReportFilter::fromArray([
            'from' => '2026-03-01',
            'to' => '2026-03-31',
            'order_status' => ['pending', 'complete'],
            'customer_group_id' => ['1', '0'],
        ], 366);
        $second = ReportFilter::fromArray([
            'from' => '2026-04-01',
            'to' => '2026-04-30',
            'order_status' => ['complete', 'pending', 'complete'],
            'customer_group_id' => [0, 1],
        ], 366);

        $this->assertSame($first->hash(), $second->hash());
    }

    public function testHashChangesWithScopeAndGranularity(): void
    {
        $base = ['from' => '2026-03-01', 'to' => '2026-03-31'];

        $this->assertNotSame(
            ReportFilter::fromArray($base, 366)->hash(),
            ReportFilter::fromArray($base + ['store_id' => 1], 366)->hash()
        );
        $this->assertNotSame(
            ReportFilter::fromArray($base, 366)->hash(),
            ReportFilter::fromArray($base + ['granularity' => 'month'], 366)->hash()
        );
    }

    #[DataProvider('previousPeriodProvider')]
    public function testPreviousPeriodHasSameLengthAndEndsTheDayBefore(
        string $from,
        string $to,
        string $expectedFrom,
        string $expectedTo
    ): void {
        $previous = ReportFilter::fromArray(['from' => $from, 'to' => $to], 366)->previousPeriod();

        $this->assertSame([$expectedFrom, $expectedTo], [$previous->from, $previous->to]);
    }

    /**
     * @return array<string, string[]>
     */
    public static function previousPeriodProvider(): array
    {
        return [
            'single day' => ['2026-03-01', '2026-03-01', '2026-02-28', '2026-02-28'],
            'march into february' => ['2026-03-01', '2026-03-31', '2026-01-29', '2026-02-28'],
            'week across year end' => ['2026-01-01', '2026-01-07', '2025-12-25', '2025-12-31'],
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('invalidInputProvider')]
    public function testRejectsInvalidInput(array $data): void
    {
        $this->expectException(InputException::class);

        ReportFilter::fromArray($data, 31);
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function invalidInputProvider(): array
    {
        return [
            'missing dates' => [[]],
            'impossible date' => [['from' => '2026-02-30', 'to' => '2026-03-01']],
            'reversed period' => [['from' => '2026-03-02', 'to' => '2026-03-01']],
            'too long' => [['from' => '2026-01-01', 'to' => '2026-03-01']],
            'unknown granularity' => [['from' => '2026-01-01', 'to' => '2026-01-02', 'granularity' => 'year']],
            'unknown breakdown' => [['from' => '2026-01-01', 'to' => '2026-01-02', 'breakdown_by' => 'sku']],
        ];
    }

    public function testKeepsOnlyFiltersThatAreSet(): void
    {
        $filter = ReportFilter::fromArray([
            'from' => '2026-03-01',
            'to' => '2026-03-01',
            'granularity' => 'week',
            'payment_method' => ['checkmo', ''],
        ], 31);

        $this->assertSame(Granularity::Week, $filter->granularity);
        $this->assertSame(['payment_method' => ['checkmo']], $filter->getDimensionFilters());
    }

    public function testBreakdownChangesHashOnlyWhenSet(): void
    {
        $base = ['from' => '2026-03-01', 'to' => '2026-03-31'];
        $plain = ReportFilter::fromArray($base, 31);

        $this->assertSame($plain->hash(), ReportFilter::fromArray($base + ['breakdown_by' => ''], 31)->hash());
        $this->assertNotSame(
            $plain->hash(),
            ReportFilter::fromArray($base + ['breakdown_by' => 'payment_method'], 31)->hash()
        );
        $this->assertSame(
            ['payment_method', 'breakdown_by'],
            ReportFilter::fromArray(
                $base + ['breakdown_by' => 'store_id', 'payment_method' => ['checkmo']],
                31
            )->getUsedOptions()
        );
    }
}
