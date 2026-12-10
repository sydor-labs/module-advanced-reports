<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Aggregation;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\FlagManager;
use Magento\Framework\Lock\LockManagerInterface;
use Psr\Log\LoggerInterface;
use Sydor\AdvancedReports\Model\ResourceModel\Aggregate\AbstractAggregate;

/**
 * Single entry point for cron, CLI and admin to update all registered aggregates under one lock.
 */
class AggregateRefresher
{
    private const string LOCK_NAME = 'sydor_advreports_aggregation';
    private const string REBUILD_REQUEST_FLAG = 'sydor_advreports_rebuild_request';

    /**
     * @param AbstractAggregate[] $aggregates
     */
    public function __construct(
        private readonly LockManagerInterface $lockManager,
        private readonly LoggerInterface $logger,
        private readonly FlagManager $flagManager,
        private readonly array $aggregates = []
    ) {
    }

    /**
     * Incremental update of every aggregate; false when another run holds the lock.
     *
     * @throws LocalizedException when at least one aggregate failed
     */
    public function refresh(): bool
    {
        return $this->runLocked(static fn (AbstractAggregate $aggregate) => $aggregate->refresh());
    }

    /**
     * Full rebuild without days, otherwise only store-local days in [$from, $to]; false when locked.
     *
     * @throws LocalizedException when at least one aggregate failed
     */
    public function rebuild(?string $from = null, ?string $to = null): bool
    {
        return $this->runLocked(
            static fn (AbstractAggregate $aggregate) => $aggregate->rebuild($from, $to)
        );
    }

    /**
     * Cron entry point: a pending full rebuild request wins over the regular incremental refresh.
     *
     * @throws LocalizedException when at least one aggregate failed
     */
    public function runScheduled(): bool
    {
        if ($this->getRebuildRequestedAt() === null) {
            return $this->refresh();
        }

        $completed = $this->rebuild();
        if ($completed) {
            $this->flagManager->deleteFlag(self::REBUILD_REQUEST_FLAG);
        }

        return $completed;
    }

    /**
     * Ask the next cron run for a full rebuild; admin requests never rebuild synchronously.
     */
    public function requestFullRebuild(string $requestedAt): void
    {
        $this->flagManager->saveFlag(self::REBUILD_REQUEST_FLAG, $requestedAt);
    }

    public function getRebuildRequestedAt(): ?string
    {
        $value = $this->flagManager->getFlagData(self::REBUILD_REQUEST_FLAG);

        return $value ? (string)$value : null;
    }

    /**
     * @return AbstractAggregate[]
     */
    public function getAggregates(): array
    {
        return $this->aggregates;
    }

    private function runLocked(callable $operation): bool
    {
        if (!$this->lockManager->lock(self::LOCK_NAME, 0)) {
            return false;
        }

        $failed = [];
        try {
            foreach ($this->aggregates as $code => $aggregate) {
                try {
                    $operation($aggregate);
                } catch (\Throwable $e) {
                    // One broken aggregate must not stop the others from being refreshed.
                    $this->logger->error(
                        sprintf('Advanced Reports: aggregate "%s" failed: %s', $code, $e->getMessage()),
                        ['exception' => $e]
                    );
                    $failed[] = $code;
                }
            }
        } finally {
            $this->lockManager->unlock(self::LOCK_NAME);
        }

        if ($failed) {
            throw new LocalizedException(
                __('Aggregation failed for: %1. See the system log for details.', implode(', ', $failed))
            );
        }

        return true;
    }
}
