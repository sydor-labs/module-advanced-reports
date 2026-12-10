<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Unit\Model\Insight;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Model\Config;
use Sydor\AdvancedReports\Model\Insight\AnomalyDetector;
use Sydor\AdvancedReports\Model\Insight\Indicator;

class AnomalyDetectorTest extends TestCase
{
    private const array SETTINGS = [
        'revenue_change_percent' => 20.0,
        'orders_change_percent' => 20.0,
        'aov_change_percent' => 0.0,
        'rate_increase_points' => 5.0,
        'min_orders' => 10.0,
    ];

    /**
     * @param array<string, int|float> $current
     * @param array<string, int|float> $previous
     * @param array<string, string> $expected metric => severity
     */
    #[DataProvider('casesProvider')]
    public function testDetectsIndicators(array $current, array $previous, array $expected): void
    {
        $indicators = $this->detector(self::SETTINGS)->detect($current, $previous);

        $this->assertSame(
            $expected,
            array_column(array_map(static fn (Indicator $i): array => $i->toArray(), $indicators), 'severity', 'metric')
        );
    }

    /**
     * @return array<string, array<int, array<string, int|float|string>>>
     */
    public static function casesProvider(): array
    {
        return [
            'stable period' => [
                ['orders_count' => 100, 'revenue' => 1000],
                ['orders_count' => 100, 'revenue' => 1050],
                [],
            ],
            'revenue drop over threshold is a warning' => [
                ['orders_count' => 100, 'revenue' => 700],
                ['orders_count' => 100, 'revenue' => 1000],
                ['revenue' => 'warning'],
            ],
            'revenue drop over twice the threshold is critical' => [
                ['orders_count' => 100, 'revenue' => 500],
                ['orders_count' => 100, 'revenue' => 1000],
                ['revenue' => 'critical'],
            ],
            'growth is informational' => [
                ['orders_count' => 130, 'revenue' => 1000],
                ['orders_count' => 100, 'revenue' => 1000],
                ['orders_count' => 'info'],
            ],
            'rule with zero threshold is disabled' => [
                ['orders_count' => 100, 'avg_order_value' => 10],
                ['orders_count' => 100, 'avg_order_value' => 100],
                [],
            ],
            'cancel rate growth in percentage points' => [
                ['orders_count' => 100, 'cancel_rate' => 0.08, 'refund_rate' => 0.15],
                ['orders_count' => 100, 'cancel_rate' => 0.02, 'refund_rate' => 0.02],
                ['cancel_rate' => 'warning', 'refund_rate' => 'critical'],
            ],
            'falling cancel rate is not reported' => [
                ['orders_count' => 100, 'cancel_rate' => 0.01],
                ['orders_count' => 100, 'cancel_rate' => 0.2],
                [],
            ],
            'too few orders in both periods' => [
                ['orders_count' => 3, 'revenue' => 10],
                ['orders_count' => 9, 'revenue' => 1000],
                [],
            ],
            'first sales after an empty period' => [
                ['orders_count' => 20, 'revenue' => 500],
                ['orders_count' => 0, 'revenue' => 0],
                ['revenue' => 'info', 'orders_count' => 'info'],
            ],
        ];
    }

    public function testMessageExplainsTheChange(): void
    {
        $indicators = $this->detector(self::SETTINGS)->detect(
            ['orders_count' => 100, 'revenue' => 700],
            ['orders_count' => 100, 'revenue' => 1000]
        );

        $this->assertSame('Revenue dropped by 30% compared to the previous period.', $indicators[0]->message);
        $this->assertEqualsWithDelta(-30.0, $indicators[0]->change, 0.001);
    }

    /**
     * @param array<string, float> $settings
     */
    private function detector(array $settings): AnomalyDetector
    {
        $config = $this->createStub(Config::class);
        $config->method('getIndicatorSetting')->willReturnCallback(
            static fn (string $setting): float => $settings[$setting]
        );

        return new AnomalyDetector($config);
    }
}
