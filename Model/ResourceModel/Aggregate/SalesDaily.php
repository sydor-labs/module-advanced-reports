<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\ResourceModel\Aggregate;

use Magento\Framework\DB\Select;
use Magento\Sales\Model\Order;
use Sydor\AdvancedReports\Model\Report\Dimension;
use Sydor\AdvancedReports\Model\Report\ReportFilter;
use Sydor\AdvancedReports\Model\Report\SalesMetrics;

/**
 * Order-level daily sales facts: additive sums and counters only, amounts converted to global currency.
 */
class SalesDaily extends AbstractAggregate
{
    public const string TABLE = 'sydor_advreports_sales_daily';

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
        $amount = static fn (string $column): \Zend_Db_Expr => new \Zend_Db_Expr(
            sprintf('SUM(%s * %s)', $connection->getIfNullSql($column, 0), $rate)
        );
        // GROUP BY must use the expressions: MySQL resolves bare names against table columns first,
        // so grouping by "customer_group_id" would split NULL and 0 into rows with the same key.
        $dimensions = [
            'period' => $periodExpr,
            'store_id' => new \Zend_Db_Expr('o.store_id'),
            'order_status' => $connection->getIfNullSql('o.status', "''"),
            'customer_group_id' => $connection->getIfNullSql('o.customer_group_id', 0),
            'payment_method' => $connection->getIfNullSql('p.method', "''"),
            'shipping_method' => $connection->getIfNullSql('o.shipping_method', "''"),
        ];

        return $connection->select()
            ->from(
                ['o' => $this->getTable('sales_order')],
                $dimensions + [
                    'orders_count' => new \Zend_Db_Expr('COUNT(o.entity_id)'),
                    'items_qty' => new \Zend_Db_Expr(
                        sprintf('SUM(%s)', $connection->getIfNullSql('o.total_qty_ordered', 0))
                    ),
                    'gross_revenue' => $amount('o.base_grand_total'),
                    'subtotal' => $amount('o.base_subtotal'),
                    // Magento stores discounts as negative amounts.
                    'discount' => new \Zend_Db_Expr(
                        sprintf('SUM(ABS(%s) * %s)', $connection->getIfNullSql('o.base_discount_amount', 0), $rate)
                    ),
                    'tax' => $amount('o.base_tax_amount'),
                    'shipping' => $amount('o.base_shipping_amount'),
                    'invoiced' => $amount('o.base_total_invoiced'),
                    'refunded' => $amount('o.base_total_refunded'),
                    'canceled_count' => new \Zend_Db_Expr(
                        $connection->quoteInto('SUM(CASE WHEN o.state = ? THEN 1 ELSE 0 END)', Order::STATE_CANCELED)
                    ),
                    'canceled_amount' => $amount('o.base_total_canceled'),
                ]
            )
            ->joinLeft(['p' => $this->getTable('sales_order_payment')], 'p.parent_id = o.entity_id', [])
            ->where('o.store_id = ?', $storeId)
            ->where('o.created_at >= ?', $utcFrom)
            ->where('o.created_at < ?', $utcTo)
            ->group(array_values($dimensions));
    }

    /**
     * Sums of SalesMetrics::SUM_COLUMNS for the whole filtered period.
     *
     * @return array<string, string|null>
     */
    public function fetchTotals(ReportFilter $filter): array
    {
        return $this->getConnection()->fetchRow($this->createReportSelect($filter)->columns($this->sumColumns()))
            ?: [];
    }

    /**
     * Sums per granularity bucket; "period" holds the first day of each bucket that has data.
     *
     * @return array<int, array<string, string|null>>
     */
    public function fetchSeries(ReportFilter $filter): array
    {
        $bucket = new \Zend_Db_Expr($filter->granularity->bucketExpression('d.period'));
        $select = $this->createReportSelect($filter)
            ->columns(['period' => $bucket] + $this->sumColumns())
            ->group($bucket)
            ->order($bucket);

        return $this->getConnection()->fetchAll($select);
    }

    /**
     * Sums per value of one dimension, largest revenue first.
     *
     * @return array<int, array<string, string|null>>
     */
    public function fetchBreakdown(ReportFilter $filter, Dimension $dimension): array
    {
        // The column name comes from the Dimension enum, never from request input.
        $column = new \Zend_Db_Expr('d.' . $dimension->value);
        $select = $this->createReportSelect($filter)
            ->columns(['value' => $column] + $this->sumColumns())
            ->group($column)
            ->order(new \Zend_Db_Expr('SUM(d.gross_revenue - d.canceled_amount) DESC'));

        return $this->getConnection()->fetchAll($select);
    }

    /**
     * @return array<string, \Zend_Db_Expr>
     */
    private function sumColumns(): array
    {
        $columns = [];
        foreach (SalesMetrics::SUM_COLUMNS as $column) {
            $columns[$column] = new \Zend_Db_Expr("SUM(d.$column)");
        }

        return $columns;
    }
}
