<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Insight;

use Sydor\AdvancedReports\Model\Config;

/**
 * Rule-based indicators from totals of two periods; works without any AI provider.
 *
 * Amount and count metrics are compared in percent, rate metrics in percentage points.
 * Periods with too few orders are skipped to avoid alerts on noise.
 */
class AnomalyDetector
{
    private const array RELATIVE_METRICS = [
        'revenue' => 'revenue_change_percent',
        'orders_count' => 'orders_change_percent',
        'avg_order_value' => 'aov_change_percent',
    ];
    private const array RATE_METRICS = ['cancel_rate', 'refund_rate'];

    public function __construct(
        private readonly Config $config
    ) {
    }

    /**
     * @param array<string, int|float> $current totals of the report period
     * @param array<string, int|float> $previous totals of the previous period of the same length
     * @return Indicator[]
     */
    public function detect(array $current, array $previous): array
    {
        $minOrders = $this->config->getIndicatorSetting('min_orders');
        if (max((int)($current['orders_count'] ?? 0), (int)($previous['orders_count'] ?? 0)) < $minOrders) {
            return [];
        }

        $indicators = [];
        foreach (self::RELATIVE_METRICS as $metric => $thresholdSetting) {
            if (!isset($current[$metric], $previous[$metric])) {
                continue;
            }
            $indicator = $this->relativeChange(
                $metric,
                (float)$current[$metric],
                (float)$previous[$metric],
                $this->config->getIndicatorSetting($thresholdSetting)
            );
            if ($indicator !== null) {
                $indicators[] = $indicator;
            }
        }

        $rateThreshold = $this->config->getIndicatorSetting('rate_increase_points') / 100;
        foreach (self::RATE_METRICS as $metric) {
            if (!isset($current[$metric], $previous[$metric])) {
                continue;
            }
            $increase = (float)$current[$metric] - (float)$previous[$metric];
            // Only growth of cancellations or refunds needs attention; a drop is good news.
            if ($rateThreshold > 0 && $increase >= $rateThreshold) {
                $indicators[] = new Indicator(
                    $metric,
                    $increase >= 2 * $rateThreshold ? Severity::Critical : Severity::Warning,
                    $increase * 100,
                    (string)__(
                        '%1 grew by %2 percentage points (from %3% to %4%).',
                        $this->label($metric),
                        round($increase * 100, 1),
                        round((float)$previous[$metric] * 100, 1),
                        round((float)$current[$metric] * 100, 1)
                    )
                );
            }
        }

        return $indicators;
    }

    private function relativeChange(
        string $metric,
        float $current,
        float $previous,
        float $thresholdPercent
    ): ?Indicator {
        if ($thresholdPercent <= 0) {
            return null;
        }
        if ($previous <= 0.0) {
            if ($current <= 0) {
                return null;
            }
            $message = __('%1 appeared after a period with none.', $this->label($metric));

            return new Indicator($metric, Severity::Info, 100.0, (string)$message);
        }

        $changePercent = ($current - $previous) / $previous * 100;
        if (abs($changePercent) < $thresholdPercent) {
            return null;
        }

        $severity = match (true) {
            $changePercent > 0 => Severity::Info,
            -$changePercent >= 2 * $thresholdPercent => Severity::Critical,
            default => Severity::Warning,
        };
        $message = $changePercent > 0
            ? __('%1 grew by %2% compared to the previous period.', $this->label($metric), round($changePercent, 1))
            : __('%1 dropped by %2% compared to the previous period.', $this->label($metric), round(-$changePercent, 1));

        return new Indicator($metric, $severity, $changePercent, (string)$message);
    }

    private function label(string $metric): \Magento\Framework\Phrase
    {
        return match ($metric) {
            'revenue' => __('Revenue'),
            'orders_count' => __('Orders'),
            'avg_order_value' => __('Average order value'),
            'cancel_rate' => __('Cancel rate'),
            'refund_rate' => __('Refund rate'),
            default => __($metric),
        };
    }
}
