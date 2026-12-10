<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Controller\Adminhtml\Snapshot;

use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Sydor\AdvancedReports\Model\Report\ReportFilter;
use Sydor\AdvancedReports\Model\SnapshotGenerator;
use Sydor\AdvancedReports\Model\SnapshotSource;

#[DbIsolation(true)]
class ExportTest extends AbstractBackendController
{
    public function testExportsCsvAsAttachment(): void
    {
        $this->dispatch('backend/sydor_advreports/snapshot/export/id/' . $this->createSnapshot() . '/format/csv');

        $response = $this->getResponse();
        $this->assertSame(200, $response->getHttpResponseCode());
        $this->assertStringContainsString('text/csv', (string)$response->getHeader('Content-Type')->getFieldValue());
        $this->assertStringContainsString(
            'attachment; filename="sales_overview_2025-05-01_2025-05-03_',
            (string)$response->getHeader('Content-Disposition')->getFieldValue()
        );
        $this->assertStringContainsString('"Period","Orders"', (string)$response->getBody());
    }

    public function testExportsExcelXml(): void
    {
        $this->dispatch('backend/sydor_advreports/snapshot/export/id/' . $this->createSnapshot() . '/format/xml');

        $body = (string)$this->getResponse()->getBody();
        $this->assertStringContainsString('<Workbook', $body);
        $this->assertStringContainsString('2025-05-02', $body);
    }

    public function testExportIsDeniedWithoutAcl(): void
    {
        $snapshotId = $this->createSnapshot();
        $this->_objectManager->get(\Magento\Framework\Acl\Builder::class)->getAcl()
            ->deny($this->_auth->getUser()->getRoles(), 'Sydor_AdvancedReports::export');

        $this->dispatch('backend/sydor_advreports/snapshot/export/id/' . $snapshotId . '/format/csv');

        $this->assertSame(403, $this->getResponse()->getHttpResponseCode());
    }

    private function createSnapshot(): int
    {
        return (int)$this->_objectManager->get(SnapshotGenerator::class)->generate(
            'sales_overview',
            ReportFilter::fromArray(['from' => '2025-05-01', 'to' => '2025-05-03'], 31),
            SnapshotSource::Manual
        )->getSnapshotId();
    }
}
