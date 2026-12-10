<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Ui\Component\Listing\Column;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

class SnapshotActions extends Column
{
    /**
     * @param array<string, mixed> $components
     * @param array<string, mixed> $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        private readonly UrlInterface $urlBuilder,
        private readonly AuthorizationInterface $authorization,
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
        foreach ($dataSource['data']['items'] ?? [] as $index => $item) {
            $params = ['id' => $item['snapshot_id']];
            $actions = [
                'view' => [
                    'href' => $this->urlBuilder->getUrl('sydor_advreports/snapshot/view', $params),
                    'label' => __('View'),
                ],
            ];
            if ($this->authorization->isAllowed('Sydor_AdvancedReports::export')
                && ($item['status'] ?? '') === 'complete'
            ) {
                $actions['export_csv'] = [
                    'href' => $this->urlBuilder->getUrl(
                        'sydor_advreports/snapshot/export',
                        $params + ['format' => 'csv']
                    ),
                    'label' => __('Export CSV'),
                ];
            }
            if ($this->authorization->isAllowed('Sydor_AdvancedReports::snapshot_generate')) {
                $actions['regenerate'] = [
                    'href' => $this->urlBuilder->getUrl('sydor_advreports/snapshot/regenerate', $params),
                    'label' => __('Regenerate'),
                    'post' => true,
                ];
                $actions['pin'] = [
                    'href' => $this->urlBuilder->getUrl('sydor_advreports/snapshot/pin', $params),
                    'label' => empty($item['is_pinned']) ? __('Pin') : __('Unpin'),
                    'post' => true,
                ];
            }
            if ($this->authorization->isAllowed('Sydor_AdvancedReports::snapshot_delete')) {
                $actions['delete'] = [
                    'href' => $this->urlBuilder->getUrl('sydor_advreports/snapshot/delete', $params),
                    'label' => __('Delete'),
                    'post' => true,
                    'confirm' => [
                        'title' => __('Delete report #%1', $item['snapshot_id']),
                        'message' => __('Are you sure you want to delete this report?'),
                    ],
                ];
            }
            $dataSource['data']['items'][$index][$this->getData('name')] = $actions;
        }

        return $dataSource;
    }
}
