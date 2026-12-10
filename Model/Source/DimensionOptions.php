<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Sydor\AdvancedReports\Model\Report\Dimension;

class DimensionOptions implements OptionSourceInterface
{
    /**
     * @return array<int, array{value: string, label: \Magento\Framework\Phrase}>
     */
    #[\Override]
    public function toOptionArray(): array
    {
        return array_map(
            static fn (Dimension $case): array => ['value' => $case->value, 'label' => $case->label()],
            Dimension::cases()
        );
    }
}
