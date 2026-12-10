<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Controller\Adminhtml\Snapshot;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Data\Form\FormKey;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Sydor\AdvancedReports\Api\SnapshotRepositoryInterface;
use Sydor\AdvancedReports\Model\Report\ReportFilter;
use Sydor\AdvancedReports\Model\SnapshotGenerator;
use Sydor\AdvancedReports\Model\SnapshotSource;

#[DbIsolation(true)]
class PinTest extends AbstractBackendController
{
    protected $resource = 'Sydor_AdvancedReports::snapshot_generate';
    protected $uri = 'backend/sydor_advreports/snapshot/pin';
    protected $httpMethod = HttpRequest::METHOD_POST;

    public function testTogglesPin(): void
    {
        $snapshotId = (int)$this->_objectManager->get(SnapshotGenerator::class)->generate(
            'sales_overview',
            ReportFilter::fromArray(['from' => '2025-04-01', 'to' => '2025-04-02'], 31),
            SnapshotSource::Manual
        )->getSnapshotId();

        $this->getRequest()->setMethod(HttpRequest::METHOD_POST)
            ->setPostValue(['form_key' => $this->_objectManager->get(FormKey::class)->getFormKey()]);
        $this->dispatch($this->uri . '/id/' . $snapshotId);

        $this->assertTrue(
            $this->_objectManager->get(SnapshotRepositoryInterface::class)->getById($snapshotId)->getIsPinned()
        );
    }
}
