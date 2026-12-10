<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Unit\Model\Report;

use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Model\Report\SalesMetrics;

class SalesMetricsTest extends TestCase
{
    public function testDerivesRatiosFromSums(): void
    {
        $metrics = SalesMetrics::fromSums([
            'orders_count' => 10,
            'items_qty' => 25,
            'gross_revenue' => 1100,
            'subtotal' => 1000,
            'discount' => 50,
            'invoiced' => 900,
            'refunded' => 110,
            'canceled_count' => 2,
            'canceled_amount' => 100,
        ]);

        $this->assertEqualsWithDelta(1000.0, $metrics->revenue(), 0.0001);
        $this->assertEqualsWithDelta(890.0, $metrics->netRevenue(), 0.0001);
        // Canceled orders are left out of both sides of the average.
        $this->assertEqualsWithDelta(125.0, $metrics->averageOrderValue(), 0.0001);
        $this->assertEqualsWithDelta(0.2, $metrics->cancelRate(), 0.0001);
        $this->assertEqualsWithDelta(0.1, $metrics->refundRate(), 0.0001);
        $this->assertEqualsWithDelta(0.05, $metrics->discountRate(), 0.0001);
        $this->assertEqualsWithDelta(2.5, $metrics->itemsPerOrder(), 0.0001);
        $this->assertEqualsWithDelta(100.0, $metrics->invoiceGap(), 0.0001);
    }

    public function testEmptyPeriodHasZeroRatiosInsteadOfDivisionErrors(): void
    {
        $metrics = SalesMetrics::fromSums([]);

        $this->assertSame(0.0, $metrics->averageOrderValue());
        $this->assertSame(0.0, $metrics->cancelRate());
        $this->assertSame(0.0, $metrics->refundRate());
    }

    public function testAllOrdersCanceledGivesZeroAverage(): void
    {
        $metrics = SalesMetrics::fromSums(['orders_count' => 2, 'canceled_count' => 2, 'gross_revenue' => 100]);

        $this->assertSame(0.0, $metrics->averageOrderValue());
    }
}
