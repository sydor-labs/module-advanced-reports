<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Api;

use Sydor\AdvancedReports\Model\Report\ReportData;
use Sydor\AdvancedReports\Model\Report\ReportFilter;

/**
 * A kind of report built from aggregated data. Register implementations in the
 * Sydor\AdvancedReports\Model\ReportTypePool "reportTypes" argument.
 *
 * @api
 */
interface ReportTypeInterface
{
    public function getCode(): string;

    public function getLabel(): string;

    /**
     * Dimension filters this report honours, as ReportFilter::FILTER_* keys.
     *
     * @return string[]
     */
    public function getSupportedFilters(): array;

    public function build(ReportFilter $filter): ReportData;
}
