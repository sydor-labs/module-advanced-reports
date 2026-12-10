<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Insight;

use Magento\Framework\Serialize\Serializer\Json;
use Sydor\AdvancedReports\Api\Data\SnapshotInterface;
use Sydor\AdvancedReports\Model\Report\ReportData;

/**
 * Builds the only data that leaves Magento for the AI provider.
 *
 * Allowlist by design: a new snapshot field or report column is not sent unless it is added here.
 * Snapshots hold aggregates only, but the allowlist also guards against future report types.
 */
class InsightPayloadBuilder
{
    private const array METRICS = [
        'orders_count',
        'items_qty',
        'revenue',
        'net_revenue',
        'discount',
        'refunded',
        'canceled_count',
        'avg_order_value',
        'cancel_rate',
        'refund_rate',
        'discount_rate',
        'items_per_order',
        'revenue_share',
    ];
    // Row labels: the bucket start of a time series or a dimension value such as a payment method title.
    private const array ROW_LABELS = ['period', 'value'];
    private const int MAX_ROWS = 62;

    public function __construct(
        private readonly Json $json
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function build(SnapshotInterface $snapshot): array
    {
        $data = ReportData::fromArray((array)$this->json->unserialize((string)$snapshot->getReportData()));
        $comparison = (array)$this->json->unserialize($snapshot->getComparison() ?: '{}');
        $indicators = (array)$this->json->unserialize($snapshot->getIndicators() ?: '[]');

        return [
            'report' => $snapshot->getReportType(),
            'period' => ['from' => $snapshot->getPeriodFrom(), 'to' => $snapshot->getPeriodTo()],
            'previous_period' => [
                'from' => $comparison['previous_from'] ?? null,
                'to' => $comparison['previous_to'] ?? null,
            ],
            'granularity' => $snapshot->getGranularity(),
            'currency_note' => 'Amounts are in the store global base currency; rates are fractions.',
            'totals' => $this->onlyMetrics($data->totals),
            'change_vs_previous' => $this->comparison($comparison['metrics'] ?? []),
            'indicators' => array_map(
                static fn (array $indicator): array => [
                    'metric' => (string)($indicator['metric'] ?? ''),
                    'severity' => (string)($indicator['severity'] ?? ''),
                    'change' => round((float)($indicator['change'] ?? 0), 2),
                ],
                array_filter($indicators, 'is_array')
            ),
            'rows' => array_map(
                fn (array $row): array => $this->onlyRowFields($row),
                array_slice($data->rows, 0, self::MAX_ROWS)
            ),
        ];
    }

    /**
     * @param array<string, mixed> $values
     * @return array<string, float>
     */
    private function onlyMetrics(array $values): array
    {
        $metrics = [];
        foreach (self::METRICS as $metric) {
            if (isset($values[$metric]) && is_numeric($values[$metric])) {
                $metrics[$metric] = round((float)$values[$metric], 4);
            }
        }

        return $metrics;
    }

    /**
     * @param array<string, mixed> $metrics
     * @return array<string, array{previous: float, change_percent: float|null}>
     */
    private function comparison(array $metrics): array
    {
        $result = [];
        foreach (self::METRICS as $metric) {
            if (isset($metrics[$metric]) && is_array($metrics[$metric])) {
                $changePercent = $metrics[$metric]['change_percent'] ?? null;
                $result[$metric] = [
                    'previous' => round((float)($metrics[$metric]['previous'] ?? 0), 4),
                    'change_percent' => $changePercent === null ? null : round((float)$changePercent, 2),
                ];
            }
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, float|string>
     */
    private function onlyRowFields(array $row): array
    {
        $fields = [];
        foreach (self::ROW_LABELS as $label) {
            if (isset($row[$label]) && is_scalar($row[$label])) {
                $fields[$label] = (string)$row[$label];
            }
        }

        return $fields + $this->onlyMetrics($row);
    }
}
