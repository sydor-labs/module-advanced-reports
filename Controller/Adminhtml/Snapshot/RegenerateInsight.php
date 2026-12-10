<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Controller\Adminhtml\Snapshot;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use Sydor\AdvancedReports\Api\SnapshotRepositoryInterface;
use Sydor\AdvancedReports\Model\Insight\AiStatus;
use Sydor\AdvancedReports\Model\SnapshotStatus;

/**
 * Queues a fresh AI explanation; the request itself runs in cron to keep the admin responsive.
 */
class RegenerateInsight extends Action implements HttpPostActionInterface
{
    public const string ADMIN_RESOURCE = 'Sydor_AdvancedReports::ai_insights';

    public function __construct(
        Context $context,
        private readonly SnapshotRepositoryInterface $repository
    ) {
        parent::__construct($context);
    }

    #[\Override]
    public function execute(): Redirect
    {
        /** @var Redirect $redirect */
        $redirect = $this->resultRedirectFactory->create();
        $snapshotId = (int)$this->getRequest()->getParam('id');

        try {
            $snapshot = $this->repository->getById($snapshotId);
            if ($snapshot->getStatus() !== SnapshotStatus::Complete->value) {
                throw new LocalizedException(__('Only successfully generated reports can be explained.'));
            }
            // Clearing the hash forces a new request even when the figures did not change.
            $this->repository->save(
                $snapshot->setAiStatus(AiStatus::Pending->value)->setAiPayloadHash(null)->setAiError(null)
            );
            $this->messageManager->addSuccessMessage(
                __('The AI explanation is queued and will appear after the next cron run.')
            );
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $redirect->setPath('*/*/view', ['id' => $snapshotId]);
    }
}
