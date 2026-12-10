<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Export;

use Magento\Framework\Convert\ExcelFactory;
use Magento\Framework\Serialize\Serializer\Json;
use Sydor\AdvancedReports\Api\Data\SnapshotInterface;
use Sydor\AdvancedReports\Model\Report\ReportData;

/**
 * Serializes a snapshot exactly as it was generated, so the file matches what the admin saw.
 * Values are exported raw (amounts in global currency, rates as fractions) to keep them usable in spreadsheets.
 */
class ReportExporter
{
    private const array FORMULA_PREFIXES = ['=', '+', '-', '@', "\t", "\r"];

    public function __construct(
        private readonly Json $json,
        private readonly ExcelFactory $excelFactory
    ) {
    }

    public function export(SnapshotInterface $snapshot, ExportFormat $format): string
    {
        $data = ReportData::fromArray((array)$this->json->unserialize((string)$snapshot->getReportData()));

        return match ($format) {
            ExportFormat::Csv => $this->toCsv($snapshot, $data),
            ExportFormat::Json => $this->toJson($snapshot, $data),
            ExportFormat::ExcelXml => $this->toExcelXml($data),
        };
    }

    public function getFileName(SnapshotInterface $snapshot, ExportFormat $format): string
    {
        return sprintf(
            '%s_%s_%s_%d.%s',
            $snapshot->getReportType(),
            $snapshot->getPeriodFrom(),
            $snapshot->getPeriodTo(),
            (int)$snapshot->getSnapshotId(),
            $format->value
        );
    }

    /**
     * Report parameters go first as "#" comment lines, the convention of analytics CSV exports.
     */
    private function toCsv(SnapshotInterface $snapshot, ReportData $data): string
    {
        $lines = [];
        foreach ($this->getMetadata($snapshot) as $key => $value) {
            $lines[] = $this->csvLine(['# ' . $key, is_scalar($value) ? (string)$value : $this->json->serialize($value)]);
        }
        $lines[] = '';
        $lines[] = $this->csvLine(array_column($data->columns, 'label'));
        foreach ($data->rows as $row) {
            $lines[] = $this->csvLine($this->orderedValues($data, $row));
        }

        // The BOM makes Excel open UTF-8 store and method names correctly.
        return "\xEF\xBB\xBF" . implode("\r\n", $lines) . "\r\n";
    }

    private function toJson(SnapshotInterface $snapshot, ReportData $data): string
    {
        return (string)json_encode(
            $this->getMetadata($snapshot) + [
                'comparison' => $this->json->unserialize($snapshot->getComparison() ?: '{}'),
                'indicators' => $this->json->unserialize($snapshot->getIndicators() ?: '[]'),
            ] + $data->toArray(),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );
    }

    private function toExcelXml(ReportData $data): string
    {
        $rows = array_map(
            fn (array $row): array => array_map('strval', $this->orderedValues($data, $row)),
            $data->rows
        );
        $excel = $this->excelFactory->create(['iterator' => new \ArrayIterator($rows)]);
        $excel->setDataHeader(array_column($data->columns, 'label'));

        // Magento's converter already neutralizes formula-like cells for spreadsheet applications.
        return $excel->convert('Report');
    }

    /**
     * @return array<string, mixed>
     */
    private function getMetadata(SnapshotInterface $snapshot): array
    {
        return [
            'report' => $snapshot->getReportType(),
            'period_from' => $snapshot->getPeriodFrom(),
            'period_to' => $snapshot->getPeriodTo(),
            'filters' => $this->json->unserialize($snapshot->getFilters()),
            'generated_at_utc' => $snapshot->getGeneratedAt(),
            'data_as_of_utc' => $snapshot->getDataAsOf(),
        ];
    }

    /**
     * @param array<string, int|float|string|null> $row
     * @return array<int, int|float|string|null>
     */
    private function orderedValues(ReportData $data, array $row): array
    {
        return array_map(static fn (string $key): int|float|string|null => $row[$key] ?? null, array_keys($data->columns));
    }

    /**
     * RFC 4180 line; text that a spreadsheet would run as a formula is prefixed with a quote (OWASP CSV injection).
     *
     * @param array<int, int|float|string|null> $values
     */
    private function csvLine(array $values): string
    {
        return implode(',', array_map(function (int|float|string|null $value): string {
            if (is_int($value) || is_float($value)) {
                return (string)$value;
            }
            $value = (string)$value;
            if ($value !== '' && in_array($value[0], self::FORMULA_PREFIXES, true)) {
                $value = "'" . $value;
            }

            return '"' . str_replace('"', '""', $value) . '"';
        }, $values));
    }
}
