<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Ui\Component\Listing\Column;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Ui\Component\Listing\Columns\Column;

/**
 * Store view, website or "All Store Views" for a snapshot; NULL scope means every store.
 */
class Scope extends Column
{
    /**
     * @param array<string, mixed> $components
     * @param array<string, mixed> $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        private readonly StoreManagerInterface $storeManager,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    /**
     * @param array<string, mixed> $dataSource
     * @return array<string, mixed>
     */
    #[\Override]
    public function prepareDataSource(array $dataSource): array
    {
        $field = $this->getData('name');
        foreach ($dataSource['data']['items'] ?? [] as $index => $item) {
            $dataSource['data']['items'][$index][$field] = $this->getLabel(
                isset($item['website_id']) ? (int)$item['website_id'] : null,
                isset($item['store_id']) ? (int)$item['store_id'] : null
            );
        }

        return $dataSource;
    }

    private function getLabel(?int $websiteId, ?int $storeId): string
    {
        try {
            if ($storeId !== null) {
                return (string)$this->storeManager->getStore($storeId)->getName();
            }
            if ($websiteId !== null) {
                return (string)$this->storeManager->getWebsite($websiteId)->getName();
            }
        } catch (LocalizedException) {
            return (string)__('Deleted scope');
        }

        return (string)__('All Store Views');
    }
}
