<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Controller\Adminhtml\Snapshot;

use Magento\TestFramework\TestCase\AbstractBackendController;

class IndexTest extends AbstractBackendController
{
    protected $resource = 'Sydor_AdvancedReports::snapshot_view';
    protected $uri = 'backend/sydor_advreports/snapshot/index';

    public function testRendersSnapshotsListing(): void
    {
        $this->dispatch($this->uri);

        $body = (string)$this->getResponse()->getBody();
        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $this->assertStringContainsString('Report Snapshots', $body);
        $this->assertStringContainsString('sydor_advreports_snapshot_listing', $body);
    }
}
