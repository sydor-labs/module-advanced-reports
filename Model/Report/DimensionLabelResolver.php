<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Report;

use Magento\Customer\Model\ResourceModel\Group\CollectionFactory as GroupCollectionFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Payment\Helper\Data as PaymentHelper;
use Magento\Sales\Model\ResourceModel\Order\Status\CollectionFactory as StatusCollectionFactory;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Human-readable labels for stored dimension values; unknown values (e.g. removed methods) fall back to the code.
 */
class DimensionLabelResolver
{
    /**
     * @var array<string, array<string, string>>
     */
    private array $labels = [];

    public function __construct(
        private readonly StatusCollectionFactory $statusCollectionFactory,
        private readonly GroupCollectionFactory $groupCollectionFactory,
        private readonly PaymentHelper $paymentHelper,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    public function getLabel(Dimension $dimension, string $value): string
    {
        if ($value === '') {
            return (string)__('(none)');
        }
        if ($dimension === Dimension::ShippingMethod) {
            return $this->getShippingLabel($value);
        }

        $this->labels[$dimension->value] ??= $this->loadLabels($dimension);

        return $this->labels[$dimension->value][$value] ?? $value;
    }

    /**
     * @return array<string, string>
     */
    private function loadLabels(Dimension $dimension): array
    {
        return array_map('strval', match ($dimension) {
            Dimension::OrderStatus => $this->statusCollectionFactory->create()->toOptionHash(),
            Dimension::CustomerGroup => $this->groupCollectionFactory->create()->toOptionHash(),
            Dimension::PaymentMethod => $this->paymentHelper->getPaymentMethodList(),
            Dimension::Store => array_map(
                static fn ($store): string => (string)$store->getName(),
                $this->storeManager->getStores()
            ),
            Dimension::ShippingMethod => [],
        });
    }

    /**
     * Shipping methods are stored as "<carrier>_<method>"; the carrier title is the meaningful part.
     */
    private function getShippingLabel(string $value): string
    {
        $carrierCode = strstr($value, '_', true) ?: $value;
        $title = (string)$this->scopeConfig->getValue('carriers/' . $carrierCode . '/title');

        return $title !== '' ? sprintf('%s (%s)', $title, $value) : $value;
    }
}
