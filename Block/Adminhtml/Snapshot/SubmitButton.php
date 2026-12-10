<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Block\Adminhtml\Snapshot;

use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

class SubmitButton implements ButtonProviderInterface
{
    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function getButtonData(): array
    {
        return [
            'label' => __('Generate'),
            'class' => 'save primary',
            'data_attribute' => [
                'mage-init' => ['button' => ['event' => 'save']],
                'form-role' => 'save',
            ],
            'sort_order' => 90,
        ];
    }
}
