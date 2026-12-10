<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Cron;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Api\SnapshotRepositoryInterface;
use Sydor\AdvancedReports\Cron\GenerateScheduledSnapshots;

#[DbIsolation(true)]
class GenerateScheduledSnapshotsTest extends TestCase
{
    #[Config('sydor_advreports/schedule/enabled', 1)]
    #[Config('sydor_advreports/schedule/periods', 'yesterday,last_month')]
    #[Config('sydor_advreports/schedule/per_website', 1)]
    public function testGeneratesConfiguredPeriodsForAllStoresAndEachWebsiteOnce(): void
    {
        $cron = Bootstrap::getObjectManager()->create(GenerateScheduledSnapshots::class);

        $cron->execute();
        $cron->execute();

        // Two periods x (all stores + the default website); the second run updates the same snapshots.
        $this->assertSame(4, $this->countCronSnapshots());
    }

    #[Config('sydor_advreports/schedule/enabled', 0)]
    public function testDoesNothingWhenDisabled(): void
    {
        Bootstrap::getObjectManager()->create(GenerateScheduledSnapshots::class)->execute();

        $this->assertSame(0, $this->countCronSnapshots());
    }

    private function countCronSnapshots(): int
    {
        $criteria = Bootstrap::getObjectManager()->create(SearchCriteriaBuilder::class)
            ->addFilter('source', 'cron')
            ->create();

        return Bootstrap::getObjectManager()->get(SnapshotRepositoryInterface::class)
            ->getList($criteria)
            ->getTotalCount();
    }
}
