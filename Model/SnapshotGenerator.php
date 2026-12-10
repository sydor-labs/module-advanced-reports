<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model;

use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Psr\Log\LoggerInterface;
use Sydor\AdvancedReports\Api\Data\SnapshotInterface;
use Sydor\AdvancedReports\Api\Data\SnapshotInterfaceFactory;
use Sydor\AdvancedReports\Api\ReportTypeInterface;
use Sydor\AdvancedReports\Api\SnapshotRepositoryInterface;
use Sydor\AdvancedReports\Model\Aggregation\AggregateRefresher;
use Sydor\AdvancedReports\Model\Insight\AiStatus;
use Sydor\AdvancedReports\Model\Insight\AnomalyDetector;
use Sydor\AdvancedReports\Model\Insight\Indicator;
use Sydor\AdvancedReports\Model\Insight\Severity;
use Sydor\AdvancedReports\Model\Report\ReportFilter;

/**
 * Builds a report and stores it as the snapshot for its type, period and filters.
 */
class SnapshotGenerator
{
    public function __construct(
        private readonly SnapshotRepositoryInterface $repository,
        private readonly SnapshotInterfaceFactory $snapshotFactory,
        private readonly ReportTypePool $reportTypes,
        private readonly Json $json,
        private readonly DateTime $dateTime,
        private readonly LoggerInterface $logger,
        private readonly AnomalyDetector $anomalyDetector,
        private readonly AggregateRefresher $aggregateRefresher,
        private readonly Config $config
    ) {
    }

    /**
     * Repeated calls with the same parameters update one snapshot. Build errors are stored on the
     * snapshot as status "failed" rather than thrown, so every caller can show them the same way.
     *
     * @throws NoSuchEntityException unknown report type
     * @throws InputException filters the report type does not support
     */
    public function generate(
        string $reportTypeCode,
        ReportFilter $filter,
        SnapshotSource $source,
        ?int $adminUserId = null
    ): SnapshotInterface {
        $reportType = $this->reportTypes->get($reportTypeCode);
        $unsupported = array_diff($filter->getUsedOptions(), $reportType->getSupportedFilters());
        if ($unsupported) {
            throw new InputException(
                __('Report "%1" cannot be filtered by: %2.', $reportType->getLabel(), implode(', ', $unsupported))
            );
        }

        $snapshot = $this->start($reportTypeCode, $filter, $source, $adminUserId);
        try {
            $this->complete($snapshot, $reportType, $filter);
        } catch (\Throwable $e) {
            $this->logger->error(
                sprintf('Advanced Reports: snapshot %d failed: %s', $snapshot->getSnapshotId(), $e->getMessage()),
                ['exception' => $e]
            );
            $snapshot->setStatus(SnapshotStatus::Failed->value)->setErrorMessage($e->getMessage());
        }

        return $this->repository->save($snapshot);
    }

    /**
     * Rebuild an existing snapshot from current aggregated data, keeping its source and author.
     */
    public function regenerate(SnapshotInterface $snapshot): SnapshotInterface
    {
        // Validated when the snapshot was created; a lower range limit set later must not lock it out.
        $filter = ReportFilter::fromArray($this->json->unserialize($snapshot->getFilters()), PHP_INT_MAX);

        return $this->generate(
            $snapshot->getReportType(),
            $filter,
            SnapshotSource::from($snapshot->getSource()),
            $snapshot->getCreatedBy()
        );
    }

    private function start(
        string $reportTypeCode,
        ReportFilter $filter,
        SnapshotSource $source,
        ?int $adminUserId
    ): SnapshotInterface {
        try {
            $snapshot = $this->repository->getByIdentity($reportTypeCode, $filter->from, $filter->to, $filter->hash());
        } catch (NoSuchEntityException) {
            $snapshot = $this->snapshotFactory->create()
                ->setReportType($reportTypeCode)
                ->setPeriodFrom($filter->from)
                ->setPeriodTo($filter->to)
                ->setGranularity($filter->granularity->value)
                ->setWebsiteId($filter->websiteId)
                ->setStoreId($filter->storeId)
                ->setFilters($this->json->serialize($filter->toArray()))
                ->setFilterHash($filter->hash())
                ->setSource($source->value)
                ->setCreatedBy($adminUserId);
        }

        $snapshot->setStatus(SnapshotStatus::Processing->value)->setErrorMessage(null);
        try {
            return $this->repository->save($snapshot);
        } catch (AlreadyExistsException) {
            // Another request created the same snapshot between the lookup and the insert.
            return $this->repository->getByIdentity($reportTypeCode, $filter->from, $filter->to, $filter->hash())
                ->setStatus(SnapshotStatus::Processing->value);
        }
    }

    private function complete(SnapshotInterface $snapshot, ReportTypeInterface $reportType, ReportFilter $filter): void
    {
        $dataAsOf = $this->getDataAsOf();
        $data = $reportType->build($filter);
        $previousFilter = $filter->previousPeriod();
        $previousTotals = $reportType->build($previousFilter)->totals;
        $indicators = $this->anomalyDetector->detect($data->totals, $previousTotals);

        $totals = $data->totals;
        $snapshot->setReportData($this->json->serialize($data->toArray()))
            ->setComparison($this->json->serialize([
                'previous_from' => $previousFilter->from,
                'previous_to' => $previousFilter->to,
                'metrics' => $this->compareTotals($totals, $previousTotals),
            ]))
            ->setIndicators($this->json->serialize(array_map(
                static fn (Indicator $indicator): array => $indicator->toArray(),
                $indicators
            )))
            ->setAlertLevel(Severity::highest(array_map(
                static fn (Indicator $indicator): Severity => $indicator->severity,
                $indicators
            ))?->value)
            ->setOrdersCount(isset($totals['orders_count']) ? (int)$totals['orders_count'] : null)
            ->setRevenue(isset($totals['revenue']) ? (float)$totals['revenue'] : null)
            ->setAvgOrderValue(isset($totals['avg_order_value']) ? (float)$totals['avg_order_value'] : null)
            ->setRefundedAmount(isset($totals['refunded']) ? (float)$totals['refunded'] : null)
            ->setCanceledCount(isset($totals['canceled_count']) ? (int)$totals['canceled_count'] : null)
            ->setStatus(SnapshotStatus::Complete->value)
            ->setErrorMessage(null)
            ->setDataAsOf($dataAsOf)
            ->setGeneratedAt($this->dateTime->gmtDate())
            // Cron explains the new figures later; an unchanged payload reuses the previous explanation.
            ->setAiStatus($this->config->isAiEnabled() ? AiStatus::Pending->value : null);
    }

    /**
     * @param array<string, int|float> $current
     * @param array<string, int|float> $previous
     * @return array<string, array{current: float, previous: float, change: float, change_percent: float|null}>
     */
    private function compareTotals(array $current, array $previous): array
    {
        $comparison = [];
        foreach ($current as $metric => $value) {
            $before = (float)($previous[$metric] ?? 0);
            $comparison[$metric] = [
                'current' => (float)$value,
                'previous' => $before,
                'change' => (float)$value - $before,
                'change_percent' => $before != 0.0 ? ((float)$value - $before) / abs($before) * 100 : null,
            ];
        }

        return $comparison;
    }

    /**
     * The oldest watermark among aggregates: data is complete only up to the most lagging one.
     */
    private function getDataAsOf(): ?string
    {
        $watermarks = [];
        foreach ($this->aggregateRefresher->getAggregates() as $aggregate) {
            $watermarks[] = $aggregate->getState()['watermark'] ?? null;
        }

        return in_array(null, $watermarks, true) || !$watermarks ? null : min($watermarks);
    }
}
