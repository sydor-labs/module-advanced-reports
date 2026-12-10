<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\ReportType;

use Sydor\AdvancedReports\Api\ReportTypeInterface;
use Sydor\AdvancedReports\Model\Report\ReportData;
use Sydor\AdvancedReports\Model\Report\ReportFilter;
use Sydor\AdvancedReports\Model\Report\SalesMetrics;
use Sydor\AdvancedReports\Model\ResourceModel\Aggregate\SalesDaily;

/**
 * Totals and a time series of order-level sales metrics.
 */
class SalesOverview implements ReportTypeInterface
{
    public const string CODE = 'sales_overview';

    public function __construct(
        private readonly SalesDaily $salesDaily
    ) {
    }

    public function getCode(): string
    {
        return self::CODE;
    }

    public function getLabel(): string
    {
        return (string)__('Sales Overview');
    }

    public function getSupportedFilters(): array
    {
        return [
            ReportFilter::FILTER_ORDER_STATUS,
            ReportFilter::FILTER_CUSTOMER_GROUP,
            ReportFilter::FILTER_PAYMENT_METHOD,
            ReportFilter::FILTER_SHIPPING_METHOD,
        ];
    }

    public function build(ReportFilter $filter): ReportData
    {
        $sumsByPeriod = array_column($this->salesDaily->fetchSeries($filter), null, 'period');

        $rows = [];
        foreach ($filter->granularity->buckets($filter->from, $filter->to) as $period) {
            $rows[] = ['period' => $period] + SalesMetrics::fromSums($sumsByPeriod[$period] ?? [])->toArray();
        }

        return new ReportData(
            $this->getColumns(),
            $rows,
            SalesMetrics::fromSums($this->salesDaily->fetchTotals($filter))->toArray()
        );
    }

    /**
     * @return array<string, array{label: string, type: string}>
     */
    private function getColumns(): array
    {
        return [
            'period' => ['label' => (string)__('Period'), 'type' => 'text'],
            'orders_count' => ['label' => (string)__('Orders'), 'type' => 'number'],
            'items_qty' => ['label' => (string)__('Items'), 'type' => 'number'],
            'revenue' => ['label' => (string)__('Revenue'), 'type' => 'amount'],
            'discount' => ['label' => (string)__('Discounts'), 'type' => 'amount'],
            'refunded' => ['label' => (string)__('Refunded'), 'type' => 'amount'],
            'net_revenue' => ['label' => (string)__('Net Revenue'), 'type' => 'amount'],
            'avg_order_value' => ['label' => (string)__('Average Order Value'), 'type' => 'amount'],
            'canceled_count' => ['label' => (string)__('Canceled Orders'), 'type' => 'number'],
            'cancel_rate' => ['label' => (string)__('Cancel Rate'), 'type' => 'percent'],
            'refund_rate' => ['label' => (string)__('Refund Rate'), 'type' => 'percent'],
        ];
    }
}
