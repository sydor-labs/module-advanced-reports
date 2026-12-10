<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Insight;

use Magento\Framework\Phrase;

enum Severity: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Critical = 'critical';

    public function label(): Phrase
    {
        return match ($this) {
            self::Info => __('Info'),
            self::Warning => __('Warning'),
            self::Critical => __('Critical'),
        };
    }

    public function weight(): int
    {
        return match ($this) {
            self::Info => 1,
            self::Warning => 2,
            self::Critical => 3,
        };
    }

    /**
     * @param Severity[] $severities
     */
    public static function highest(array $severities): ?self
    {
        $highest = null;
        foreach ($severities as $severity) {
            if ($highest === null || $severity->weight() > $highest->weight()) {
                $highest = $severity;
            }
        }

        return $highest;
    }
}
