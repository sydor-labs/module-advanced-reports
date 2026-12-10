<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\ResourceModel\Aggregate;

use Magento\Framework\DB\Select;
use Sydor\AdvancedReports\Model\Report\ReportFilter;

/**
 * Daily product sales from order items; only top-level items are counted, so configurable and bundle
 * children are not added twice.
 */
class ProductDaily extends AbstractAggregate
{
    public const string TABLE = 'sydor_advreports_product_daily';

    #[\Override]
    protected function _construct(): void
    {
        $this->_init(self::TABLE, 'id');
    }

    #[\Override]
    protected function buildAggregationSelect(
        int $storeId,
        \Zend_Db_Expr $periodExpr,
        string $utcFrom,
        string $utcTo
    ): Select {
        $connection = $this->getConnection();
        $rate = $connection->getIfNullSql('o.base_to_global_rate', 0);
        $dimensions = [
            'period' => $periodExpr,
            'store_id' => new \Zend_Db_Expr('o.store_id'),
            'order_status' => $connection->getIfNullSql('o.status', "''"),
            'product_id' => $connection->getIfNullSql('i.product_id', 0),
        ];

        return $connection->select()
            ->from(['i' => $this->getTable('sales_order_item')], [])
            ->joinInner(['o' => $this->getTable('sales_order')], 'o.entity_id = i.order_id', [])
            ->columns($dimensions + [
                // Names and SKUs can change between orders; the latest alphabetical value is good enough for display.
                'sku' => new \Zend_Db_Expr('MAX(LEFT(' . $connection->getIfNullSql('i.sku', "''") . ', 64))'),
                'name' => new \Zend_Db_Expr('MAX(LEFT(' . $connection->getIfNullSql('i.name', "''") . ', 255))'),
                'product_type' => new \Zend_Db_Expr('MAX(' . $connection->getIfNullSql('i.product_type', "''") . ')'),
                'qty_ordered' => new \Zend_Db_Expr('SUM(' . $connection->getIfNullSql('i.qty_ordered', 0) . ')'),
                'qty_refunded' => new \Zend_Db_Expr('SUM(' . $connection->getIfNullSql('i.qty_refunded', 0) . ')'),
                'qty_canceled' => new \Zend_Db_Expr('SUM(' . $connection->getIfNullSql('i.qty_canceled', 0) . ')'),
                'revenue' => new \Zend_Db_Expr(sprintf(
                    'SUM((%s - %s) * %s)',
                    $connection->getIfNullSql('i.base_row_total', 0),
                    $connection->getIfNullSql('i.base_discount_amount', 0),
                    $rate
                )),
                'refunded_amount' => new \Zend_Db_Expr(sprintf(
                    'SUM(%s * %s)',
                    $connection->getIfNullSql('i.base_amount_refunded', 0),
                    $rate
                )),
                // Each order falls into exactly one (day, store, status) cell, so these counts stay additive.
                'orders_count' => new \Zend_Db_Expr('COUNT(DISTINCT o.entity_id)'),
            ])
            ->where('i.parent_item_id IS NULL')
            ->where('o.store_id = ?', $storeId)
            ->where('o.created_at >= ?', $utcFrom)
            ->where('o.created_at < ?', $utcTo)
            ->group(array_values($dimensions));
    }

    /**
     * Sums per product for the filtered period, best sellers first.
     *
     * @return array<int, array<string, string|null>>
     */
    public function fetchProducts(ReportFilter $filter, int $limit): array
    {
        $select = $this->createReportSelect($filter)
            ->columns([
                'product_id' => 'd.product_id',
                'sku' => new \Zend_Db_Expr('MAX(d.sku)'),
                'name' => new \Zend_Db_Expr('MAX(d.name)'),
                'product_type' => new \Zend_Db_Expr('MAX(d.product_type)'),
            ] + $this->sumColumns())
            ->group('d.product_id')
            ->order(new \Zend_Db_Expr('SUM(d.revenue) DESC'))
            ->limit($limit);

        return $this->getConnection()->fetchAll($select);
    }

    /**
     * Revenue per product for the given products only, e.g. to compare with a previous period.
     *
     * @param int[] $productIds
     * @return array<int, float> product ID => revenue
     */
    public function fetchRevenueByProduct(ReportFilter $filter, array $productIds): array
    {
        if (!$productIds) {
            return [];
        }
        $select = $this->createReportSelect($filter)
            ->columns(['product_id' => 'd.product_id', 'revenue' => new \Zend_Db_Expr('SUM(d.revenue)')])
            ->where('d.product_id IN (?)', $productIds)
            ->group('d.product_id');

        return array_map('floatval', $this->getConnection()->fetchPairs($select));
    }

    /**
     * @return array<string, string|null>
     */
    public function fetchTotals(ReportFilter $filter): array
    {
        return $this->getConnection()->fetchRow($this->createReportSelect($filter)->columns($this->sumColumns()))
            ?: [];
    }

    /**
     * @return array<string, \Zend_Db_Expr>
     */
    private function sumColumns(): array
    {
        $columns = [];
        foreach (['qty_ordered', 'qty_refunded', 'qty_canceled', 'revenue', 'refunded_amount', 'orders_count'] as $column) {
            $columns[$column] = new \Zend_Db_Expr("SUM(d.$column)");
        }

        return $columns;
    }
}
