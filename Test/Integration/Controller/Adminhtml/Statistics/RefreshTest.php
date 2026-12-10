<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Controller\Adminhtml\Statistics;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Data\Form\FormKey;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Sydor\AdvancedReports\Model\Aggregation\AggregateRefresher;

#[DbIsolation(true)]
class RefreshTest extends AbstractBackendController
{
    protected $resource = 'Sydor_AdvancedReports::statistics_refresh';
    protected $uri = 'backend/sydor_advreports/statistics/refresh';
    protected $httpMethod = HttpRequest::METHOD_POST;

    public function testSchedulesRebuildInsteadOfRunningIt(): void
    {
        $this->getRequest()->setMethod(HttpRequest::METHOD_POST)
            ->setPostValue(['form_key' => $this->_objectManager->get(FormKey::class)->getFormKey()]);

        $this->dispatch($this->uri);

        $this->assertRedirect($this->stringContains('sydor_advreports/snapshot/index'));
        $this->assertNotNull($this->_objectManager->get(AggregateRefresher::class)->getRebuildRequestedAt());
    }
}
