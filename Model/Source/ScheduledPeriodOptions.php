<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Sydor\AdvancedReports\Model\ScheduledPeriod;

class ScheduledPeriodOptions implements OptionSourceInterface
{
    /**
     * @return array<int, array{value: string, label: \Magento\Framework\Phrase}>
     */
    #[\Override]
    public function toOptionArray(): array
    {
        return array_map(
            static fn (ScheduledPeriod $case): array => ['value' => $case->value, 'label' => $case->label()],
            ScheduledPeriod::cases()
        );
    }
}
