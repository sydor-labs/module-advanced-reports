<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\ResourceModel\Snapshot\Grid;

use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;

/**
 * Listing collection without the JSON payload columns, which can be large and are never shown in the grid.
 */
class Collection extends SearchResult
{
    private const array LISTING_COLUMNS = [
        'snapshot_id',
        'report_type',
        'period_from',
        'period_to',
        'granularity',
        'website_id',
        'store_id',
        'status',
        'source',
        'orders_count',
        'revenue',
        'avg_order_value',
        'refunded_amount',
        'canceled_count',
        'alert_level',
        'ai_status',
        'is_pinned',
        'generated_at',
    ];

    #[\Override]
    protected function _initSelect(): self
    {
        $this->getSelect()->from(['main_table' => $this->getMainTable()], self::LISTING_COLUMNS);

        return $this;
    }
}
