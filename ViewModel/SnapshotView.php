<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\ViewModel;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;
use Sydor\AdvancedReports\Api\Data\SnapshotInterface;
use Sydor\AdvancedReports\Api\SnapshotRepositoryInterface;
use Sydor\AdvancedReports\Model\Aggregation\AggregateRefresher;
use Sydor\AdvancedReports\Model\Config;
use Sydor\AdvancedReports\Model\Insight\AiStatus;
use Sydor\AdvancedReports\Model\Insight\Indicator;
use Sydor\AdvancedReports\Model\Report\Granularity;
use Sydor\AdvancedReports\Model\Report\ReportData;
use Sydor\AdvancedReports\Model\Report\ValueFormatter;
use Sydor\AdvancedReports\Model\ReportTypePool;
use Sydor\AdvancedReports\Model\SnapshotSource;
use Sydor\AdvancedReports\Model\SnapshotStatus;

/**
 * Presentation of one snapshot: labels, formatted values and filter summary.
 */
class SnapshotView implements ArgumentInterface
{
    private ?SnapshotInterface $snapshot = null;

    public function __construct(
        private readonly RequestInterface $request,
        private readonly SnapshotRepositoryInterface $repository,
        private readonly ReportTypePool $reportTypes,
        private readonly StoreManagerInterface $storeManager,
        private readonly ValueFormatter $formatter,
        private readonly Json $json,
        private readonly AggregateRefresher $aggregateRefresher,
        private readonly AuthorizationInterface $authorization,
        private readonly Config $config
    ) {
    }

    public function getSnapshot(): SnapshotInterface
    {
        return $this->snapshot ??= $this->repository->getById((int)$this->request->getParam('id'));
    }

    public function getReportData(): ReportData
    {
        $reportData = $this->getSnapshot()->getReportData();

        return ReportData::fromArray($reportData ? (array)$this->json->unserialize($reportData) : []);
    }

    /**
     * @return Indicator[] most severe first
     */
    public function getIndicators(): array
    {
        $indicators = array_map(
            Indicator::fromArray(...),
            (array)$this->json->unserialize($this->getSnapshot()->getIndicators() ?: '[]')
        );
        usort($indicators, static fn (Indicator $a, Indicator $b): int => $b->severity->weight() <=> $a->severity->weight());

        return $indicators;
    }

    /**
     * @return array{previous_from?: string, previous_to?: string,
     *     metrics?: array<string, array{current: float, previous: float, change: float, change_percent: float|null}>}
     */
    public function getComparison(): array
    {
        return (array)$this->json->unserialize($this->getSnapshot()->getComparison() ?: '{}');
    }

    /**
     * True when aggregated data of the report period changed after the snapshot was generated.
     */
    public function isStale(): bool
    {
        $snapshot = $this->getSnapshot();
        $generatedAt = $snapshot->getGeneratedAt();
        if ($generatedAt === null) {
            return false;
        }
        foreach ($this->aggregateRefresher->getAggregates() as $aggregate) {
            $lastUpdate = $aggregate->getLastUpdatedAt($snapshot->getPeriodFrom(), $snapshot->getPeriodTo());
            if ($lastUpdate !== null && $lastUpdate > $generatedAt) {
                return true;
            }
        }

        return false;
    }

    public function formatChangePercent(?float $changePercent): string
    {
        return $changePercent === null ? '—' : sprintf('%+.1f%%', $changePercent);
    }

    /**
     * The AI section is shown when the admin may see it and AI is enabled or an explanation already exists.
     */
    public function canShowAiInsight(): bool
    {
        return $this->authorization->isAllowed('Sydor_AdvancedReports::ai_insights')
            && ($this->config->isAiEnabled() || $this->getSnapshot()->getAiInsight() !== null);
    }

    /**
     * @return array{summary?: string, highlights?: string[], risks?: string[], checks?: string[]}
     */
    public function getAiInsight(): array
    {
        $insight = $this->getSnapshot()->getAiInsight();

        return $insight ? (array)$this->json->unserialize($insight) : [];
    }

    public function getAiStatusLabel(): string
    {
        $status = AiStatus::tryFrom((string)$this->getSnapshot()->getAiStatus());

        return $status ? (string)$status->label() : (string)__('Not requested');
    }

    public function isComplete(): bool
    {
        return $this->getSnapshot()->getStatus() === SnapshotStatus::Complete->value;
    }

    public function getReportTypeLabel(): string
    {
        $code = $this->getSnapshot()->getReportType();

        return isset($this->reportTypes->getAll()[$code]) ? $this->reportTypes->get($code)->getLabel() : $code;
    }

    public function getStatusLabel(): string
    {
        $status = SnapshotStatus::tryFrom($this->getSnapshot()->getStatus());

        return $status ? (string)$status->label() : $this->getSnapshot()->getStatus();
    }

    public function getSourceLabel(): string
    {
        $source = SnapshotSource::tryFrom($this->getSnapshot()->getSource());

        return $source ? (string)$source->label() : $this->getSnapshot()->getSource();
    }

    public function getGranularityLabel(): string
    {
        $granularity = Granularity::tryFrom($this->getSnapshot()->getGranularity());

        return $granularity ? (string)$granularity->label() : $this->getSnapshot()->getGranularity();
    }

    public function getScopeLabel(): string
    {
        $snapshot = $this->getSnapshot();
        try {
            if ($snapshot->getStoreId() !== null) {
                return (string)$this->storeManager->getStore($snapshot->getStoreId())->getName();
            }
            if ($snapshot->getWebsiteId() !== null) {
                return (string)$this->storeManager->getWebsite($snapshot->getWebsiteId())->getName();
            }
        } catch (\Magento\Framework\Exception\LocalizedException) {
            return (string)__('Deleted scope');
        }

        return (string)__('All Store Views');
    }

    /**
     * Human-readable dimension filters, e.g. ["Order Status" => "complete, pending"].
     *
     * @return array<string, string>
     */
    public function getFilterSummary(): array
    {
        $filters = (array)$this->json->unserialize($this->getSnapshot()->getFilters());
        $labels = [
            'order_status' => __('Order Status'),
            'customer_group_id' => __('Customer Group IDs'),
            'payment_method' => __('Payment Methods'),
            'shipping_method' => __('Shipping Methods'),
        ];

        $summary = [];
        foreach ($labels as $key => $label) {
            if (!empty($filters[$key])) {
                $summary[(string)$label] = implode(', ', (array)$filters[$key]);
            }
        }

        return $summary;
    }

    public function formatValue(mixed $value, string $type): string
    {
        return $this->formatter->format($value, $type);
    }
}
