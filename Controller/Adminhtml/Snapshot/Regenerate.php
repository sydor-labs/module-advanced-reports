<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Controller\Adminhtml\Snapshot;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use Sydor\AdvancedReports\Api\SnapshotRepositoryInterface;
use Sydor\AdvancedReports\Model\SnapshotGenerator;
use Sydor\AdvancedReports\Model\SnapshotStatus;

class Regenerate extends Action implements HttpPostActionInterface
{
    public const string ADMIN_RESOURCE = 'Sydor_AdvancedReports::snapshot_generate';

    public function __construct(
        Context $context,
        private readonly SnapshotRepositoryInterface $repository,
        private readonly SnapshotGenerator $generator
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
            $snapshot = $this->generator->regenerate($this->repository->getById($snapshotId));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            return $redirect->setPath('*/*/');
        }

        if ($snapshot->getStatus() === SnapshotStatus::Complete->value) {
            $this->messageManager->addSuccessMessage(__('The report has been regenerated from current data.'));
        } else {
            $this->messageManager->addErrorMessage(
                __('The report could not be regenerated: %1', (string)$snapshot->getErrorMessage())
            );
        }

        return $redirect->setPath('*/*/view', ['id' => $snapshotId]);
    }
}
