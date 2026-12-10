<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Controller\Adminhtml\Snapshot;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Sydor\AdvancedReports\Api\SnapshotRepositoryInterface;
use Sydor\AdvancedReports\Model\Export\ExportFormat;
use Sydor\AdvancedReports\Model\Export\ReportExporter;
use Sydor\AdvancedReports\Model\SnapshotStatus;

/**
 * Streams the export from memory; snapshot size is bounded by the report period limit, so no temp files.
 */
class Export extends Action implements HttpGetActionInterface
{
    public const string ADMIN_RESOURCE = 'Sydor_AdvancedReports::export';

    public function __construct(
        Context $context,
        private readonly SnapshotRepositoryInterface $repository,
        private readonly ReportExporter $exporter
    ) {
        parent::__construct($context);
    }

    #[\Override]
    public function execute(): Raw|Redirect
    {
        $snapshotId = (int)$this->getRequest()->getParam('id');
        $format = ExportFormat::tryFrom((string)$this->getRequest()->getParam('format')) ?? ExportFormat::Csv;

        try {
            $snapshot = $this->repository->getById($snapshotId);
            if ($snapshot->getStatus() !== SnapshotStatus::Complete->value) {
                throw new LocalizedException(__('Only successfully generated reports can be exported.'));
            }
            $content = $this->exporter->export($snapshot, $format);
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            /** @var Redirect $redirect */
            $redirect = $this->resultRedirectFactory->create();
            return $redirect->setPath('*/*/');
        }

        /** @var Raw $result */
        $result = $this->resultFactory->create(ResultFactory::TYPE_RAW);
        $result->setHeader('Content-Type', $format->contentType(), true)
            ->setHeader(
                'Content-Disposition',
                'attachment; filename="' . $this->exporter->getFileName($snapshot, $format) . '"',
                true
            )
            ->setHeader('X-Content-Type-Options', 'nosniff', true)
            ->setContents($content);

        return $result;
    }
}
