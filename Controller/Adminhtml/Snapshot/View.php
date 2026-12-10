<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Controller\Adminhtml\Snapshot;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Page;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Result\PageFactory;
use Sydor\AdvancedReports\Api\SnapshotRepositoryInterface;

class View extends Action implements HttpGetActionInterface
{
    public const string ADMIN_RESOURCE = 'Sydor_AdvancedReports::snapshot_view';

    public function __construct(
        Context $context,
        private readonly PageFactory $pageFactory,
        private readonly SnapshotRepositoryInterface $repository
    ) {
        parent::__construct($context);
    }

    #[\Override]
    public function execute(): Page|Redirect
    {
        try {
            $snapshot = $this->repository->getById((int)$this->getRequest()->getParam('id'));
        } catch (NoSuchEntityException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            /** @var Redirect $redirect */
            $redirect = $this->resultRedirectFactory->create();
            return $redirect->setPath('*/*/');
        }

        /** @var Page $page */
        $page = $this->pageFactory->create();
        $page->setActiveMenu('Sydor_AdvancedReports::snapshots');
        $page->getConfig()->getTitle()->prepend(
            (string)__('Report #%1: %2 – %3', $snapshot->getSnapshotId(), $snapshot->getPeriodFrom(), $snapshot->getPeriodTo())
        );

        return $page;
    }
}
