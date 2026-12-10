<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Unit\Model\Insight;

use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Api\Data\SnapshotInterface;
use Sydor\AdvancedReports\Model\Insight\InsightPayloadBuilder;

class InsightPayloadBuilderTest extends TestCase
{
    public function testSendsOnlyAllowlistedFields(): void
    {
        $payload = (new InsightPayloadBuilder(new Json()))->build($this->snapshot());

        $this->assertSame(
            ['report', 'period', 'previous_period', 'granularity', 'currency_note', 'totals', 'change_vs_previous',
                'indicators', 'rows'],
            array_keys($payload)
        );
        $this->assertSame(['orders_count' => 12.0, 'revenue' => 340.5], $payload['totals']);
        $this->assertSame(['period' => '2026-03-02', 'orders_count' => 5.0], $payload['rows'][0]);
        $this->assertSame([['metric' => 'revenue', 'severity' => 'warning', 'change' => -25.5]], $payload['indicators']);
    }

    public function testNeverLeaksPersonalDataEvenIfReportDataContainsIt(): void
    {
        $encoded = (string)json_encode((new InsightPayloadBuilder(new Json()))->build($this->snapshot()));

        $this->assertStringNotContainsString('jane@example.com', $encoded);
        $this->assertStringNotContainsString('Jane Doe', $encoded);
        $this->assertStringNotContainsString('10.0.0.1', $encoded);
        $this->assertStringNotContainsString('payment_token', $encoded);
    }

    private function snapshot(): SnapshotInterface
    {
        $snapshot = $this->createStub(SnapshotInterface::class);
        $snapshot->method('getReportType')->willReturn('sales_overview');
        $snapshot->method('getPeriodFrom')->willReturn('2026-03-01');
        $snapshot->method('getPeriodTo')->willReturn('2026-03-31');
        $snapshot->method('getGranularity')->willReturn('week');
        $snapshot->method('getComparison')->willReturn((string)json_encode([
            'previous_from' => '2026-01-29',
            'previous_to' => '2026-02-28',
            'metrics' => ['revenue' => ['previous' => 456.9, 'change_percent' => -25.47], 'customer_email' => []],
        ]));
        $snapshot->method('getIndicators')->willReturn((string)json_encode([
            ['metric' => 'revenue', 'severity' => 'warning', 'change' => -25.5, 'message' => 'Revenue dropped'],
        ]));
        $snapshot->method('getReportData')->willReturn((string)json_encode([
            'columns' => [],
            'rows' => [
                ['period' => '2026-03-02', 'orders_count' => 5, 'customer_email' => 'jane@example.com'],
            ],
            'totals' => [
                'orders_count' => 12,
                'revenue' => 340.5,
                'customer_name' => 'Jane Doe',
                'remote_ip' => '10.0.0.1',
                'payment_token' => 'tok_123',
            ],
        ]));

        return $snapshot;
    }
}
