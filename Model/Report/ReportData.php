<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Report;

/**
 * Result of a report type: column definitions, rows and totals, serializable to JSON for snapshots.
 */
class ReportData
{
    /**
     * @param array<string, array{label: string, type: string}> $columns keyed by row key; type is
     *        one of "text", "number", "amount", "percent"
     * @param array<int, array<string, int|float|string|null>> $rows
     * @param array<string, int|float> $totals
     */
    public function __construct(
        public readonly array $columns,
        public readonly array $rows,
        public readonly array $totals
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data['columns'] ?? [], $data['rows'] ?? [], $data['totals'] ?? []);
    }

    /**
     * @return array{columns: array<string, array{label: string, type: string}>,
     *     rows: array<int, array<string, int|float|string|null>>, totals: array<string, int|float>}
     */
    public function toArray(): array
    {
        return ['columns' => $this->columns, 'rows' => $this->rows, 'totals' => $this->totals];
    }
}
