<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Cron;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SortOrder;
use Sydor\AdvancedReports\Api\Data\SnapshotInterface;
use Sydor\AdvancedReports\Api\SnapshotRepositoryInterface;
use Sydor\AdvancedReports\Model\Config;
use Sydor\AdvancedReports\Model\Insight\AiStatus;
use Sydor\AdvancedReports\Model\Insight\InsightGenerator;

/**
 * AI calls are slow and paid, so they run in cron in small batches instead of the admin request.
 */
class GenerateInsights
{
    public function __construct(
        private readonly Config $config,
        private readonly SnapshotRepositoryInterface $repository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly InsightGenerator $insightGenerator
    ) {
    }

    public function execute(): void
    {
        if (!$this->config->isAiEnabled()) {
            return;
        }

        $criteria = $this->searchCriteriaBuilder
            ->addFilter(SnapshotInterface::AI_STATUS, AiStatus::Pending->value)
            ->addSortOrder(new SortOrder([
                SortOrder::FIELD => SnapshotInterface::UPDATED_AT,
                SortOrder::DIRECTION => SortOrder::SORT_ASC,
            ]))
            ->setPageSize($this->config->getAiBatchSize())
            ->setCurrentPage(1)
            ->create();

        foreach ($this->repository->getList($criteria)->getItems() as $snapshot) {
            $this->insightGenerator->generateFor($snapshot);
        }
    }
}
