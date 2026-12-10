<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Controller\Adminhtml\Snapshot;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Message\MessageInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;
use Sydor\AdvancedReports\Api\SnapshotRepositoryInterface;

#[DbIsolation(true)]
class GenerateTest extends AbstractBackendController
{
    protected $resource = 'Sydor_AdvancedReports::snapshot_generate';
    protected $uri = 'backend/sydor_advreports/snapshot/generate';
    protected $httpMethod = HttpRequest::METHOD_POST;

    public function testGeneratesSnapshotAndRedirectsToIt(): void
    {
        $this->post([
            'report_type' => 'sales_overview',
            'from' => '2025-01-01',
            'to' => '2025-01-31',
            'granularity' => 'week',
            'order_status' => ['complete'],
        ]);

        $this->assertRedirect($this->stringContains('sydor_advreports/snapshot/view/id/'));
        $this->assertSessionMessages(
            $this->equalTo([(string)__('The report has been generated.')]),
            MessageInterface::TYPE_SUCCESS
        );
    }

    #[Config('general/locale/code', 'en_US')]
    public function testAcceptsDatesInAdminLocaleFormat(): void
    {
        $this->post(['report_type' => 'sales_overview', 'from' => '9/1/2026', 'to' => '9/14/2026']);

        $this->assertRedirect($this->stringContains('sydor_advreports/snapshot/view/id/'));
        $snapshot = $this->_objectManager->get(SnapshotRepositoryInterface::class)->getList(
            $this->_objectManager->create(SearchCriteriaBuilder::class)
                ->addFilter('period_from', '2026-09-01')
                ->addFilter('period_to', '2026-09-14')
                ->create()
        );
        $this->assertSame(1, $snapshot->getTotalCount());
    }

    public function testRejectsImpossibleIsoDayInsteadOfShiftingIt(): void
    {
        $this->post(['report_type' => 'sales_overview', 'from' => '2026-02-30', 'to' => '2026-03-31']);

        $this->assertRedirect($this->stringContains('sydor_advreports/snapshot/new'));
        $this->assertSessionMessages(
            $this->callback(static fn (array $messages): bool => str_contains(
                implode(' ', $messages),
                'must be a date in YYYY-MM-DD format'
            )),
            MessageInterface::TYPE_ERROR
        );
    }

    public function testNormalizesIsoDayWithoutLeadingZeros(): void
    {
        $this->post(['report_type' => 'sales_overview', 'from' => '2026-9-1', 'to' => '2026-09-14']);

        $this->assertRedirect($this->stringContains('sydor_advreports/snapshot/view/id/'));
    }

    public function testInvalidPeriodReturnsToForm(): void
    {
        $this->post(['report_type' => 'sales_overview', 'from' => '2025-02-01', 'to' => '2025-01-01']);

        $this->assertRedirect($this->stringContains('sydor_advreports/snapshot/new'));
        $this->assertSessionMessages(
            $this->equalTo([(string)__('The period start must not be later than its end.')]),
            MessageInterface::TYPE_ERROR
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private function post(array $data): void
    {
        $this->getRequest()->setMethod(HttpRequest::METHOD_POST)->setPostValue(
            $data + ['form_key' => $this->_objectManager->get(FormKey::class)->getFormKey()]
        );
        $this->dispatch($this->uri);
    }
}
