<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Ui\DataProvider;

use Magento\Framework\Api\Filter;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Ui\DataProvider\AbstractDataProvider;
use Sydor\AdvancedReports\Model\Report\Granularity;
use Sydor\AdvancedReports\Model\ReportType\SalesOverview;

/**
 * Defaults for the "generate report" form; the form always creates a new snapshot, so there is no entity to load.
 */
class SnapshotFormDataProvider extends AbstractDataProvider
{
    /**
     * @param array<string, mixed> $meta
     * @param array<string, mixed> $data
     */
    public function __construct(
        string $name,
        string $primaryFieldName,
        string $requestFieldName,
        private readonly TimezoneInterface $timezone,
        array $meta = [],
        array $data = []
    ) {
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
    }

    /**
     * The form component filters by the request ID even for new entities; there is nothing to filter.
     */
    #[\Override]
    public function addFilter(Filter $filter): void
    {
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    #[\Override]
    public function getData(): array
    {
        $today = \DateTimeImmutable::createFromInterface($this->timezone->date());

        return [
            '' => [
                'report_type' => SalesOverview::CODE,
                'from' => $today->modify('-29 days')->format('Y-m-d'),
                'to' => $today->format('Y-m-d'),
                'granularity' => Granularity::Day->value,
            ],
        ];
    }
}
