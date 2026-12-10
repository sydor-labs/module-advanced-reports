<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Controller\Adminhtml\Snapshot;

use Magento\TestFramework\TestCase\AbstractBackendController;

class NewActionTest extends AbstractBackendController
{
    protected $resource = 'Sydor_AdvancedReports::snapshot_generate';
    protected $uri = 'backend/sydor_advreports/snapshot/new';

    public function testRendersGenerateForm(): void
    {
        $this->dispatch($this->uri);

        $this->assertSame(200, $this->getResponse()->getHttpResponseCode());
        $this->assertStringContainsString('sydor_advreports_snapshot_form', (string)$this->getResponse()->getBody());
    }
}
