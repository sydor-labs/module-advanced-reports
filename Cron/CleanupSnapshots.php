<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Cron;

use Sydor\AdvancedReports\Model\DataRetention;

class CleanupSnapshots
{
    public function __construct(
        private readonly DataRetention $retention
    ) {
    }

    public function execute(): void
    {
        $this->retention->apply();
    }
}
