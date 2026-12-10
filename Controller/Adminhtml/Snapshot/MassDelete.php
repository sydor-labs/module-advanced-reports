<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Controller\Adminhtml\Snapshot;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;
use Sydor\AdvancedReports\Api\SnapshotRepositoryInterface;
use Sydor\AdvancedReports\Model\ResourceModel\Snapshot\CollectionFactory;

class MassDelete extends Action implements HttpPostActionInterface
{
    public const string ADMIN_RESOURCE = 'Sydor_AdvancedReports::snapshot_delete';

    public function __construct(
        Context $context,
        private readonly Filter $filter,
        private readonly CollectionFactory $collectionFactory,
        private readonly SnapshotRepositoryInterface $repository
    ) {
        parent::__construct($context);
    }

    #[\Override]
    public function execute(): Redirect
    {
        /** @var Redirect $redirect */
        $redirect = $this->resultRedirectFactory->create();

        try {
            $collection = $this->filter->getCollection($this->collectionFactory->create());
            $deleted = 0;
            /** @var \Sydor\AdvancedReports\Api\Data\SnapshotInterface $snapshot */
            foreach ($collection->getItems() as $snapshot) {
                $this->repository->delete($snapshot);
                $deleted++;
            }
            $this->messageManager->addSuccessMessage(__('%1 report(s) have been deleted.', $deleted));
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $redirect->setPath('*/*/');
    }
}
