<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\ReportType;

use Sydor\AdvancedReports\Api\ReportTypeInterface;
use Sydor\AdvancedReports\Model\Report\ReportData;
use Sydor\AdvancedReports\Model\Report\ReportFilter;
use Sydor\AdvancedReports\Model\ResourceModel\Aggregate\ProductDaily;

/**
 * Best-selling products with their revenue change against the previous period (top movers).
 */
class ProductPerformance implements ReportTypeInterface
{
    public const string CODE = 'product_performance';
    // Keeps snapshots and exports bounded on large catalogs; the rest is summarized in the totals.
    private const int MAX_PRODUCTS = 500;

    public function __construct(
        private readonly ProductDaily $productDaily
    ) {
    }

    public function getCode(): string
    {
        return self::CODE;
    }

    public function getLabel(): string
    {
        return (string)__('Product Performance');
    }

    public function getSupportedFilters(): array
    {
        return [ReportFilter::FILTER_ORDER_STATUS, ReportFilter::FILTER_PRODUCT_TYPE];
    }

    public function build(ReportFilter $filter): ReportData
    {
        $products = $this->productDaily->fetchProducts($filter, self::MAX_PRODUCTS);
        $previousRevenue = $this->productDaily->fetchRevenueByProduct(
            $filter->previousPeriod(),
            array_map('intval', array_column($products, 'product_id'))
        );

        $rows = [];
        foreach ($products as $product) {
            $revenue = (float)$product['revenue'];
            $before = $previousRevenue[(int)$product['product_id']] ?? 0.0;
            $rows[] = [
                'sku' => (string)$product['sku'],
                'name' => (string)$product['name'],
                'product_type' => (string)$product['product_type'],
                'orders_count' => (int)$product['orders_count'],
                'qty_ordered' => (float)$product['qty_ordered'],
                'qty_refunded' => (float)$product['qty_refunded'],
                'revenue' => $revenue,
                'refunded_amount' => (float)$product['refunded_amount'],
                'revenue_change' => $revenue - $before,
                'revenue_change_percent' => $before > 0 ? ($revenue - $before) / $before : null,
            ];
        }

        $totals = $this->productDaily->fetchTotals($filter);

        return new ReportData(
            [
                'sku' => ['label' => (string)__('SKU'), 'type' => 'text'],
                'name' => ['label' => (string)__('Product'), 'type' => 'text'],
                'product_type' => ['label' => (string)__('Type'), 'type' => 'text'],
                'orders_count' => ['label' => (string)__('Orders'), 'type' => 'number'],
                'qty_ordered' => ['label' => (string)__('Qty Ordered'), 'type' => 'number'],
                'qty_refunded' => ['label' => (string)__('Qty Refunded'), 'type' => 'number'],
                'revenue' => ['label' => (string)__('Revenue'), 'type' => 'amount'],
                'refunded_amount' => ['label' => (string)__('Refunded'), 'type' => 'amount'],
                'revenue_change' => ['label' => (string)__('Revenue Change'), 'type' => 'amount'],
                'revenue_change_percent' => ['label' => (string)__('Revenue Change, %'), 'type' => 'percent'],
            ],
            $rows,
            [
                // Orders containing several products would be counted once per product, so no order total here.
                'qty_ordered' => (float)($totals['qty_ordered'] ?? 0),
                'qty_refunded' => (float)($totals['qty_refunded'] ?? 0),
                'revenue' => (float)($totals['revenue'] ?? 0),
                'refunded' => (float)($totals['refunded_amount'] ?? 0),
                'products_count' => count($rows),
            ]
        );
    }
}
