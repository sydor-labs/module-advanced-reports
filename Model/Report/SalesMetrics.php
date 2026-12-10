<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Report;

/**
 * Additive sales sums plus the ratios derived from them.
 * Ratios are computed only after summing, never averaged across days.
 */
class SalesMetrics
{
    public const array SUM_COLUMNS = [
        'orders_count',
        'items_qty',
        'gross_revenue',
        'subtotal',
        'discount',
        'tax',
        'shipping',
        'invoiced',
        'refunded',
        'canceled_count',
        'canceled_amount',
    ];

    private function __construct(
        public readonly int $ordersCount,
        public readonly float $itemsQty,
        public readonly float $grossRevenue,
        public readonly float $subtotal,
        public readonly float $discount,
        public readonly float $tax,
        public readonly float $shipping,
        public readonly float $invoiced,
        public readonly float $refunded,
        public readonly int $canceledCount,
        public readonly float $canceledAmount
    ) {
    }

    /**
     * @param array<string, mixed> $sums row with SUM_COLUMNS keys; missing keys count as zero
     */
    public static function fromSums(array $sums): self
    {
        return new self(
            (int)($sums['orders_count'] ?? 0),
            (float)($sums['items_qty'] ?? 0),
            (float)($sums['gross_revenue'] ?? 0),
            (float)($sums['subtotal'] ?? 0),
            (float)($sums['discount'] ?? 0),
            (float)($sums['tax'] ?? 0),
            (float)($sums['shipping'] ?? 0),
            (float)($sums['invoiced'] ?? 0),
            (float)($sums['refunded'] ?? 0),
            (int)($sums['canceled_count'] ?? 0),
            (float)($sums['canceled_amount'] ?? 0)
        );
    }

    /**
     * Revenue of orders that were not canceled, the same definition as core "total_income_amount".
     */
    public function revenue(): float
    {
        return $this->grossRevenue - $this->canceledAmount;
    }

    public function netRevenue(): float
    {
        return $this->revenue() - $this->refunded;
    }

    /**
     * Canceled orders are excluded from both sides so they do not drag the average down.
     */
    public function averageOrderValue(): float
    {
        return self::ratio($this->revenue(), $this->ordersCount - $this->canceledCount);
    }

    public function cancelRate(): float
    {
        return self::ratio($this->canceledCount, $this->ordersCount);
    }

    public function refundRate(): float
    {
        return self::ratio($this->refunded, $this->grossRevenue);
    }

    public function discountRate(): float
    {
        return self::ratio($this->discount, $this->subtotal);
    }

    public function itemsPerOrder(): float
    {
        return self::ratio($this->itemsQty, $this->ordersCount);
    }

    /**
     * Revenue of non-canceled orders that has not been invoiced yet.
     */
    public function invoiceGap(): float
    {
        return max(0.0, $this->revenue() - $this->invoiced);
    }

    /**
     * @return array<string, int|float>
     */
    public function toArray(): array
    {
        return [
            'orders_count' => $this->ordersCount,
            'items_qty' => $this->itemsQty,
            'gross_revenue' => $this->grossRevenue,
            'revenue' => $this->revenue(),
            'net_revenue' => $this->netRevenue(),
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'tax' => $this->tax,
            'shipping' => $this->shipping,
            'invoiced' => $this->invoiced,
            'invoice_gap' => $this->invoiceGap(),
            'refunded' => $this->refunded,
            'canceled_count' => $this->canceledCount,
            'canceled_amount' => $this->canceledAmount,
            'avg_order_value' => $this->averageOrderValue(),
            'cancel_rate' => $this->cancelRate(),
            'refund_rate' => $this->refundRate(),
            'discount_rate' => $this->discountRate(),
            'items_per_order' => $this->itemsPerOrder(),
        ];
    }

    private static function ratio(float|int $numerator, float|int $denominator): float
    {
        return $denominator > 0 ? $numerator / $denominator : 0.0;
    }
}
