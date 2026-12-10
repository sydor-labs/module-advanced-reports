<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Controller\Adminhtml\Snapshot;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Page;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\View\Result\PageFactory;

class NewAction extends Action implements HttpGetActionInterface
{
    public const string ADMIN_RESOURCE = 'Sydor_AdvancedReports::snapshot_generate';

    public function __construct(
        Context $context,
        private readonly PageFactory $pageFactory
    ) {
        parent::__construct($context);
    }

    #[\Override]
    public function execute(): Page
    {
        /** @var Page $page */
        $page = $this->pageFactory->create();
        $page->setActiveMenu('Sydor_AdvancedReports::snapshots');
        $page->getConfig()->getTitle()->prepend((string)__('Generate Report'));

        return $page;
    }
}
