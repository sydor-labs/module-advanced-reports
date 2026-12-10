<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Controller\Adminhtml\Snapshot;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Backend\Model\Auth\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\DateTime\Filter\Date as DateFilter;
use Sydor\AdvancedReports\Model\Config;
use Sydor\AdvancedReports\Model\Report\ReportFilter;
use Sydor\AdvancedReports\Model\SnapshotGenerator;
use Sydor\AdvancedReports\Model\SnapshotSource;
use Sydor\AdvancedReports\Model\SnapshotStatus;

class Generate extends Action implements HttpPostActionInterface
{
    public const string ADMIN_RESOURCE = 'Sydor_AdvancedReports::snapshot_generate';

    public function __construct(
        Context $context,
        private readonly SnapshotGenerator $generator,
        private readonly Config $config,
        private readonly Session $authSession,
        private readonly DateFilter $dateFilter
    ) {
        parent::__construct($context);
    }

    #[\Override]
    public function execute(): Redirect
    {
        /** @var Redirect $redirect */
        $redirect = $this->resultRedirectFactory->create();
        /** @var Http $request */
        $request = $this->getRequest();

        try {
            $filter = ReportFilter::fromArray(
                $this->normalizeDates((array)$request->getPostValue()),
                $this->config->getMaxRangeDays()
            );
            $snapshot = $this->generator->generate(
                (string)$request->getPost('report_type'),
                $filter,
                SnapshotSource::Manual,
                (int)$this->authSession->getUser()?->getId()
            );
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            return $redirect->setPath('*/*/new');
        }

        if ($snapshot->getStatus() === SnapshotStatus::Complete->value) {
            $this->messageManager->addSuccessMessage(__('The report has been generated.'));
        } else {
            $this->messageManager->addErrorMessage(
                __('The report could not be generated: %1', (string)$snapshot->getErrorMessage())
            );
        }

        return $redirect->setPath('*/*/view', ['id' => $snapshot->getSnapshotId()]);
    }

    /**
     * The admin date picker posts dates in the admin locale format (e.g. 9/14/2026); ReportFilter takes ISO days.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     * @throws LocalizedException
     */
    private function normalizeDates(array $data): array
    {
        foreach (['from', 'to'] as $field) {
            $value = trim((string)($data[$field] ?? ''));
            if ($value === '') {
                continue;
            }
            $isoDay = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if ($isoDay === false) {
                $data[$field] = $this->dateFilter->filter($value);
            } elseif (\DateTimeImmutable::getLastErrors() === false) {
                $data[$field] = $isoDay->format('Y-m-d');
            }
            // An ISO-shaped but impossible day such as 2026-02-30 is passed on unchanged for ReportFilter to
            // reject: createFromFormat would roll it over and the locale filter would turn it into a far date.
        }

        return $data;
    }
}
