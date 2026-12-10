<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Sydor\AdvancedReports\Model\ReportTypePool;

class ReportTypeOptions implements OptionSourceInterface
{
    public function __construct(
        private readonly ReportTypePool $reportTypes
    ) {
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    #[\Override]
    public function toOptionArray(): array
    {
        $options = [];
        foreach ($this->reportTypes->getAll() as $code => $reportType) {
            $options[] = ['value' => $code, 'label' => $reportType->getLabel()];
        }

        return $options;
    }
}
