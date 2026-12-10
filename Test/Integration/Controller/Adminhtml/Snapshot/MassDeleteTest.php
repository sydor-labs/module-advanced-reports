<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Controller\Adminhtml\Snapshot;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\TestCase\AbstractBackendController;

class MassDeleteTest extends AbstractBackendController
{
    protected $resource = 'Sydor_AdvancedReports::snapshot_delete';
    protected $uri = 'backend/sydor_advreports/snapshot/massDelete';
    protected $httpMethod = HttpRequest::METHOD_POST;
}
