<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Api;

use Magento\Framework\Webapi\ServiceOutputProcessor;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\Webapi\Model\Config;
use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Api\SnapshotRepositoryInterface;
use Sydor\AdvancedReports\Model\Report\ReportFilter;
use Sydor\AdvancedReports\Model\SnapshotGenerator;
use Sydor\AdvancedReports\Model\SnapshotSource;

/**
 * REST routes are declared on the repository, and its docblock types are what Magento uses to serialize them.
 */
#[DbIsolation(true)]
class SnapshotWebApiTest extends TestCase
{
    public function testRoutesAreRegisteredWithAcl(): void
    {
        $services = Bootstrap::getObjectManager()->get(Config::class)->getServices();
        $routes = $services['routes']['/V1/advreports/snapshots/:snapshotId'] ?? [];

        $this->assertSame(SnapshotRepositoryInterface::class, $routes['GET']['service']['class'] ?? null);
        $this->assertArrayHasKey('Sydor_AdvancedReports::snapshot_view', $routes['GET']['resources'] ?? []);
        $this->assertArrayHasKey('Sydor_AdvancedReports::snapshot_delete', $routes['DELETE']['resources'] ?? []);
    }

    public function testSnapshotSerializesForRest(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $snapshot = $objectManager->get(SnapshotGenerator::class)->generate(
            'sales_overview',
            ReportFilter::fromArray(['from' => '2025-09-01', 'to' => '2025-09-02'], 31),
            SnapshotSource::Api
        );

        $output = $objectManager->get(ServiceOutputProcessor::class)->process(
            $objectManager->get(SnapshotRepositoryInterface::class)->getById((int)$snapshot->getSnapshotId()),
            SnapshotRepositoryInterface::class,
            'getById'
        );

        $this->assertSame((int)$snapshot->getSnapshotId(), $output['snapshot_id']);
        $this->assertSame('sales_overview', $output['report_type']);
        $this->assertSame('complete', $output['status']);
        $this->assertIsString($output['report_data']);
        $this->assertFalse($output['is_pinned']);
    }
}
