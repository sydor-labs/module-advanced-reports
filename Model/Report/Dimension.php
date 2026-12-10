<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Report;

use Magento\Framework\Phrase;

/**
 * Columns of the daily sales aggregate a report can be broken down by; values equal column names.
 */
enum Dimension: string
{
    case OrderStatus = 'order_status';
    case CustomerGroup = 'customer_group_id';
    case PaymentMethod = 'payment_method';
    case ShippingMethod = 'shipping_method';
    case Store = 'store_id';

    public function label(): Phrase
    {
        return match ($this) {
            self::OrderStatus => __('Order Status'),
            self::CustomerGroup => __('Customer Group'),
            self::PaymentMethod => __('Payment Method'),
            self::ShippingMethod => __('Shipping Method'),
            self::Store => __('Store View'),
        };
    }
}
