<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Controller\Adminhtml\Snapshot;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Sydor\AdvancedReports\Api\SnapshotRepositoryInterface;
use Sydor\AdvancedReports\Model\Report\ReportFilter;
use Sydor\AdvancedReports\Model\SnapshotGenerator;
use Sydor\AdvancedReports\Model\SnapshotSource;

/**
 * View, regenerate and delete of a single snapshot, including their ACL resources.
 */
#[DbIsolation(true)]
class SnapshotActionsTest extends AbstractBackendController
{
    public function testViewShowsReport(): void
    {
        $snapshotId = $this->createSnapshot();

        $this->dispatch('backend/sydor_advreports/snapshot/view/id/' . $snapshotId);

        $body = (string)$this->getResponse()->getBody();
        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $this->assertStringContainsString('Sales Overview', $body);
        $this->assertStringContainsString('2025-03-01', $body);
    }

    public function testViewOfMissingSnapshotRedirectsToListing(): void
    {
        $this->dispatch('backend/sydor_advreports/snapshot/view/id/999999999');

        $this->assertRedirect($this->stringContains('sydor_advreports/snapshot/index'));
    }

    public function testViewIsDeniedWithoutAcl(): void
    {
        $this->denyAccessTo('Sydor_AdvancedReports::snapshot_view');

        $this->dispatch('backend/sydor_advreports/snapshot/view/id/' . $this->createSnapshot());

        $this->assertSame(403, $this->getResponse()->getHttpResponseCode());
    }

    public function testRegenerateKeepsSnapshot(): void
    {
        $snapshotId = $this->createSnapshot();

        $this->post('backend/sydor_advreports/snapshot/regenerate/id/' . $snapshotId);

        $this->assertRedirect($this->stringContains('sydor_advreports/snapshot/view/id/' . $snapshotId));
        $this->assertSame('complete', $this->repository()->getById($snapshotId)->getStatus());
    }

    public function testRegenerateIsDeniedWithoutAcl(): void
    {
        $this->denyAccessTo('Sydor_AdvancedReports::snapshot_generate');

        $this->post('backend/sydor_advreports/snapshot/regenerate/id/' . $this->createSnapshot());

        $this->assertSame(403, $this->getResponse()->getHttpResponseCode());
    }

    public function testDeleteRemovesSnapshot(): void
    {
        $snapshotId = $this->createSnapshot();

        $this->post('backend/sydor_advreports/snapshot/delete/id/' . $snapshotId);

        $this->expectException(NoSuchEntityException::class);
        $this->repository()->getById($snapshotId);
    }

    public function testDeleteIsDeniedWithoutAcl(): void
    {
        $snapshotId = $this->createSnapshot();
        $this->denyAccessTo('Sydor_AdvancedReports::snapshot_delete');

        $this->post('backend/sydor_advreports/snapshot/delete/id/' . $snapshotId);

        $this->assertSame(403, $this->getResponse()->getHttpResponseCode());
        $this->assertSame($snapshotId, $this->repository()->getById($snapshotId)->getSnapshotId());
    }

    private function createSnapshot(): int
    {
        return (int)$this->_objectManager->get(SnapshotGenerator::class)->generate(
            'sales_overview',
            ReportFilter::fromArray(['from' => '2025-03-01', 'to' => '2025-03-07'], 31),
            SnapshotSource::Manual
        )->getSnapshotId();
    }

    private function post(string $uri): void
    {
        $this->getRequest()->setMethod(HttpRequest::METHOD_POST)
            ->setPostValue(['form_key' => $this->_objectManager->get(FormKey::class)->getFormKey()]);
        $this->dispatch($uri);
    }

    private function denyAccessTo(string $resource): void
    {
        $this->_objectManager->get(\Magento\Framework\Acl\Builder::class)->getAcl()
            ->deny($this->_auth->getUser()->getRoles(), $resource);
    }

    private function repository(): SnapshotRepositoryInterface
    {
        return $this->_objectManager->get(SnapshotRepositoryInterface::class);
    }
}
