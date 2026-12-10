<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\ReportType;

use Magento\Framework\Exception\InputException;
use Sydor\AdvancedReports\Api\ReportTypeInterface;
use Sydor\AdvancedReports\Model\Report\DimensionLabelResolver;
use Sydor\AdvancedReports\Model\Report\ReportData;
use Sydor\AdvancedReports\Model\Report\ReportFilter;
use Sydor\AdvancedReports\Model\Report\SalesMetrics;
use Sydor\AdvancedReports\Model\ResourceModel\Aggregate\SalesDaily;

/**
 * Sales metrics per value of one dimension (status, customer group, payment, shipping or store).
 */
class SalesBreakdown implements ReportTypeInterface
{
    public const string CODE = 'sales_breakdown';

    public function __construct(
        private readonly SalesDaily $salesDaily,
        private readonly DimensionLabelResolver $labelResolver
    ) {
    }

    public function getCode(): string
    {
        return self::CODE;
    }

    public function getLabel(): string
    {
        return (string)__('Sales Breakdown');
    }

    public function getSupportedFilters(): array
    {
        return [
            ReportFilter::FILTER_ORDER_STATUS,
            ReportFilter::FILTER_CUSTOMER_GROUP,
            ReportFilter::FILTER_PAYMENT_METHOD,
            ReportFilter::FILTER_SHIPPING_METHOD,
            ReportFilter::OPTION_BREAKDOWN,
        ];
    }

    /**
     * @throws InputException when no dimension is chosen
     */
    public function build(ReportFilter $filter): ReportData
    {
        $dimension = $filter->breakdownBy
            ?? throw new InputException(__('Choose what to break the sales down by.'));

        $totals = SalesMetrics::fromSums($this->salesDaily->fetchTotals($filter));
        $rows = [];
        foreach ($this->salesDaily->fetchBreakdown($filter, $dimension) as $sums) {
            $metrics = SalesMetrics::fromSums($sums);
            $rows[] = [
                'value' => $this->labelResolver->getLabel($dimension, (string)$sums['value']),
                'revenue_share' => $totals->revenue() > 0 ? $metrics->revenue() / $totals->revenue() : 0.0,
            ] + $metrics->toArray();
        }

        return new ReportData(
            [
                'value' => ['label' => (string)$dimension->label(), 'type' => 'text'],
                'orders_count' => ['label' => (string)__('Orders'), 'type' => 'number'],
                'revenue' => ['label' => (string)__('Revenue'), 'type' => 'amount'],
                'revenue_share' => ['label' => (string)__('Share of Revenue'), 'type' => 'percent'],
                'net_revenue' => ['label' => (string)__('Net Revenue'), 'type' => 'amount'],
                'avg_order_value' => ['label' => (string)__('Average Order Value'), 'type' => 'amount'],
                'canceled_count' => ['label' => (string)__('Canceled Orders'), 'type' => 'number'],
                'cancel_rate' => ['label' => (string)__('Cancel Rate'), 'type' => 'percent'],
                'refund_rate' => ['label' => (string)__('Refund Rate'), 'type' => 'percent'],
            ],
            $rows,
            $totals->toArray()
        );
    }
}
