<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Controller\Adminhtml\Statistics;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Sydor\AdvancedReports\Model\Aggregation\AggregateRefresher;

/**
 * Requests a full rebuild of aggregated data; the rebuild itself runs in cron to keep the admin responsive.
 */
class Refresh extends Action implements HttpPostActionInterface
{
    public const string ADMIN_RESOURCE = 'Sydor_AdvancedReports::statistics_refresh';

    public function __construct(
        Context $context,
        private readonly AggregateRefresher $refresher,
        private readonly DateTime $dateTime
    ) {
        parent::__construct($context);
    }

    #[\Override]
    public function execute(): Redirect
    {
        $this->refresher->requestFullRebuild($this->dateTime->gmtDate());
        $this->messageManager->addSuccessMessage(
            __('A full rebuild of report statistics is scheduled and will run with the next cron execution.')
        );

        /** @var Redirect $redirect */
        $redirect = $this->resultRedirectFactory->create();
        return $redirect->setPath('sydor_advreports/snapshot/index');
    }
}
