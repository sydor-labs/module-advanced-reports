<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Export;

use Magento\Framework\Phrase;

enum ExportFormat: string
{
    case Csv = 'csv';
    case Json = 'json';
    case ExcelXml = 'xml';

    public function label(): Phrase
    {
        return match ($this) {
            self::Csv => __('CSV'),
            self::Json => __('JSON'),
            self::ExcelXml => __('Excel XML'),
        };
    }

    public function contentType(): string
    {
        return match ($this) {
            self::Csv => 'text/csv; charset=UTF-8',
            self::Json => 'application/json; charset=UTF-8',
            self::ExcelXml => 'application/vnd.ms-excel; charset=UTF-8',
        };
    }
}
