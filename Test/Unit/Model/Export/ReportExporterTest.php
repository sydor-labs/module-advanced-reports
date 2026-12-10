<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Unit\Model\Export;

use Magento\Framework\Convert\ExcelFactory;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Api\Data\SnapshotInterface;
use Sydor\AdvancedReports\Model\Export\ExportFormat;
use Sydor\AdvancedReports\Model\Export\ReportExporter;

class ReportExporterTest extends TestCase
{
    public function testCsvContainsParametersHeaderAndRows(): void
    {
        $csv = $this->exporter()->export($this->snapshot(), ExportFormat::Csv);

        $lines = explode("\r\n", trim(substr($csv, 3)));
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertSame('"# report","sales_breakdown"', $lines[0]);
        $this->assertContains('"# filters","{""payment_method"":[""checkmo""]}"', $lines);
        $this->assertContains('"Payment Method","Revenue"', $lines);
        $this->assertContains('"Check / Money order",1250.5', $lines);
    }

    public function testCsvNeutralizesFormulaLikeText(): void
    {
        $csv = $this->exporter()->export($this->snapshot(), ExportFormat::Csv);

        $this->assertStringContainsString('"\'=HYPERLINK(""http://evil"")",-10', $csv);
        $this->assertStringNotContainsString('"=HYPERLINK', $csv);
    }

    public function testJsonContainsComparisonIndicatorsAndData(): void
    {
        $json = json_decode($this->exporter()->export($this->snapshot(), ExportFormat::Json), true);

        $this->assertSame('2026-03-01', $json['period_from']);
        $this->assertSame(['payment_method' => ['checkmo']], $json['filters']);
        $this->assertSame('critical', $json['indicators'][0]['severity']);
        $this->assertSame(1250.5, $json['rows'][0]['revenue']);
    }

    public function testFileNameIdentifiesReport(): void
    {
        $this->assertSame(
            'sales_breakdown_2026-03-01_2026-03-31_7.csv',
            $this->exporter()->getFileName($this->snapshot(), ExportFormat::Csv)
        );
    }

    private function exporter(): ReportExporter
    {
        return new ReportExporter(new Json(), $this->createStub(ExcelFactory::class));
    }

    private function snapshot(): SnapshotInterface
    {
        $snapshot = $this->createStub(SnapshotInterface::class);
        $snapshot->method('getSnapshotId')->willReturn(7);
        $snapshot->method('getReportType')->willReturn('sales_breakdown');
        $snapshot->method('getPeriodFrom')->willReturn('2026-03-01');
        $snapshot->method('getPeriodTo')->willReturn('2026-03-31');
        $snapshot->method('getFilters')->willReturn('{"payment_method":["checkmo"]}');
        $snapshot->method('getGeneratedAt')->willReturn('2026-04-01 00:00:00');
        $snapshot->method('getComparison')->willReturn('{"previous_from":"2026-01-29"}');
        $snapshot->method('getIndicators')->willReturn('[{"metric":"revenue","severity":"critical"}]');
        $snapshot->method('getReportData')->willReturn((string)json_encode([
            'columns' => [
                'value' => ['label' => 'Payment Method', 'type' => 'text'],
                'revenue' => ['label' => 'Revenue', 'type' => 'amount'],
            ],
            'rows' => [
                ['value' => 'Check / Money order', 'revenue' => 1250.5],
                ['value' => '=HYPERLINK("http://evil")', 'revenue' => -10],
            ],
            'totals' => ['revenue' => 1240.5],
        ]));

        return $snapshot;
    }
}
