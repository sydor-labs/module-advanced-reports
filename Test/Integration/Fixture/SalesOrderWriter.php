<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Fixture;

use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * Writes minimal sales_order / sales_order_payment rows directly.
 * Aggregation tests only need the columns the SQL reads; full order placement would add noise and minutes.
 */
class SalesOrderWriter
{
    private static int $sequence = 0;

    private ResourceConnection $resource;

    public function __construct()
    {
        $this->resource = Bootstrap::getObjectManager()->get(ResourceConnection::class);
    }

    /**
     * @param array<string, mixed> $data sales_order columns plus optional 'payment_method'
     */
    public function create(array $data): int
    {
        $connection = $this->resource->getConnection();
        $paymentMethod = $data['payment_method'] ?? 'checkmo';
        unset($data['payment_method']);

        $now = gmdate('Y-m-d H:i:s');
        $connection->insert($this->resource->getTableName('sales_order'), $data + [
            'increment_id' => 'ADVREP' . ++self::$sequence . '-' . uniqid(),
            'store_id' => 1,
            'state' => 'complete',
            'status' => 'complete',
            'customer_group_id' => 1,
            'shipping_method' => 'flatrate_flatrate',
            'base_grand_total' => 100,
            'base_subtotal' => 90,
            'base_tax_amount' => 0,
            'base_shipping_amount' => 10,
            'base_discount_amount' => 0,
            'base_total_invoiced' => 100,
            'base_total_refunded' => 0,
            'base_total_canceled' => 0,
            'base_to_global_rate' => 1,
            'total_qty_ordered' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $orderId = (int)$connection->lastInsertId($this->resource->getTableName('sales_order'));

        if ($paymentMethod !== null) {
            $connection->insert(
                $this->resource->getTableName('sales_order_payment'),
                ['parent_id' => $orderId, 'method' => $paymentMethod]
            );
        }

        return $orderId;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $orderId, array $data): void
    {
        $this->resource->getConnection()->update(
            $this->resource->getTableName('sales_order'),
            $data + ['updated_at' => gmdate('Y-m-d H:i:s')],
            ['entity_id = ?' => $orderId]
        );
    }
}
