<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Block\Adminhtml\Snapshot;

use Magento\Backend\Block\Widget\Button\SplitButton;
use Magento\Backend\Block\Widget\Container;
use Sydor\AdvancedReports\Model\Export\ExportFormat;
use Sydor\AdvancedReports\Model\SnapshotStatus;

/**
 * Snapshot details page; adds toolbar buttons the current admin is allowed to use.
 */
class View extends Container
{
    #[\Override]
    protected function _construct(): void
    {
        parent::_construct();

        $snapshotId = (int)$this->getRequest()->getParam('id');
        $this->buttonList->add('back', [
            'label' => __('Back'),
            'class' => 'back',
            'on_click' => sprintf("location.href = '%s';", $this->getUrl('*/*/')),
        ], -1);

        if ($this->_authorization->isAllowed('Sydor_AdvancedReports::export') && $this->isComplete()) {
            $options = [];
            foreach (ExportFormat::cases() as $format) {
                $options[$format->value] = [
                    'label' => $format->label(),
                    'onclick' => sprintf(
                        "location.href = '%s';",
                        $this->getUrl('*/*/export', ['id' => $snapshotId, 'format' => $format->value])
                    ),
                ];
            }
            $this->buttonList->add('export', [
                'label' => __('Export'),
                'class_name' => SplitButton::class,
                'options' => $options,
                'onclick' => $options[ExportFormat::Csv->value]['onclick'],
            ]);
        }

        if ($this->_authorization->isAllowed('Sydor_AdvancedReports::ai_insights') && $this->isComplete()) {
            $this->buttonList->add('regenerate_insight', [
                'label' => __('Explain with AI'),
                'on_click' => sprintf(
                    "deleteConfirm('%s', '%s', {data: {}})",
                    $this->escapeJs((string)__(
                        'Aggregated figures of this report will be sent to the AI provider. Continue?'
                    )),
                    $this->getUrl('*/*/regenerateInsight', ['id' => $snapshotId])
                ),
            ]);
        }

        if ($this->_authorization->isAllowed('Sydor_AdvancedReports::snapshot_delete')) {
            $this->buttonList->add('delete', [
                'label' => __('Delete'),
                'class' => 'delete',
                'on_click' => sprintf(
                    "deleteConfirm('%s', '%s', {data: {}})",
                    $this->escapeJs((string)__('Are you sure you want to delete this report?')),
                    $this->getUrl('*/*/delete', ['id' => $snapshotId])
                ),
            ]);
        }

        if ($this->_authorization->isAllowed('Sydor_AdvancedReports::snapshot_generate')) {
            $this->buttonList->add('pin', [
                'label' => $this->isPinned() ? __('Unpin') : __('Pin'),
                'on_click' => sprintf(
                    "deleteConfirm('%s', '%s', {data: {}})",
                    $this->escapeJs((string)($this->isPinned()
                        ? __('Unpinned reports are removed by retention when they expire. Continue?')
                        : __('Pinned reports are never removed by retention. Continue?'))),
                    $this->getUrl('*/*/pin', ['id' => $snapshotId])
                ),
            ]);
            $this->buttonList->add('regenerate', [
                'label' => __('Regenerate'),
                'class' => 'primary',
                'on_click' => sprintf(
                    "deleteConfirm('%s', '%s', {data: {}})",
                    $this->escapeJs((string)__('Rebuild this report from the current aggregated data?')),
                    $this->getUrl('*/*/regenerate', ['id' => $snapshotId])
                ),
            ]);
        }
    }

    private function isComplete(): bool
    {
        return $this->getData('view_model')?->getSnapshot()->getStatus() === SnapshotStatus::Complete->value;
    }

    private function isPinned(): bool
    {
        return (bool)$this->getData('view_model')?->getSnapshot()->getIsPinned();
    }
}
