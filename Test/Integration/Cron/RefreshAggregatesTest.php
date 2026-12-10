<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Cron;

use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Cron\RefreshAggregates;
use Sydor\AdvancedReports\Model\Aggregation\AggregateRefresher;

#[DbIsolation(true)]
class RefreshAggregatesTest extends TestCase
{
    public function testRunsRequestedFullRebuildAndClearsRequest(): void
    {
        $refresher = Bootstrap::getObjectManager()->get(AggregateRefresher::class);
        $refresher->requestFullRebuild('2026-10-08 10:00:00');

        Bootstrap::getObjectManager()->create(RefreshAggregates::class)->execute();

        $this->assertNull($refresher->getRebuildRequestedAt());
        foreach ($refresher->getAggregates() as $aggregate) {
            $this->assertSame('ok', $aggregate->getState()['status'] ?? null);
        }
    }
}
