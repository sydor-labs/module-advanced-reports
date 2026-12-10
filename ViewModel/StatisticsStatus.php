<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\ViewModel;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Sydor\AdvancedReports\Model\Aggregation\AggregateRefresher;
use Sydor\AdvancedReports\Model\ResourceModel\Aggregate\AbstractAggregate;

/**
 * Freshness and health of aggregated data for the banner above the snapshots listing.
 */
class StatisticsStatus implements ArgumentInterface
{
    public function __construct(
        private readonly AggregateRefresher $refresher,
        private readonly AuthorizationInterface $authorization,
        private readonly UrlInterface $urlBuilder
    ) {
    }

    /**
     * @return array<string, array{status: string, last_run_at: string|null, data_as_of: string|null,
     *     error: string|null}>
     */
    public function getAggregatesState(): array
    {
        $states = [];
        foreach ($this->refresher->getAggregates() as $code => $aggregate) {
            $state = $aggregate->getState();
            $states[$code] = [
                'status' => (string)($state['status'] ?? ''),
                'last_run_at' => $state['last_run_at'] ?? null,
                'data_as_of' => $state['watermark'] ?? null,
                'error' => $state['error'] ?? null,
            ];
        }

        return $states;
    }

    public function isFailed(string $status): bool
    {
        return $status === AbstractAggregate::STATUS_FAILED;
    }

    public function getRebuildRequestedAt(): ?string
    {
        return $this->refresher->getRebuildRequestedAt();
    }

    public function canRequestRebuild(): bool
    {
        return $this->authorization->isAllowed('Sydor_AdvancedReports::statistics_refresh');
    }

    public function getRebuildUrl(): string
    {
        return $this->urlBuilder->getUrl('sydor_advreports/statistics/refresh');
    }
}
