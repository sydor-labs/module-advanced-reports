<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Cron;

use Psr\Log\LoggerInterface;
use Sydor\AdvancedReports\Model\Aggregation\AggregateRefresher;

class RefreshAggregates
{
    public function __construct(
        private readonly AggregateRefresher $refresher,
        private readonly LoggerInterface $logger
    ) {
    }

    public function execute(): void
    {
        if (!$this->refresher->runScheduled()) {
            $this->logger->info('Advanced Reports: aggregation skipped, another run holds the lock.');
        }
    }
}
