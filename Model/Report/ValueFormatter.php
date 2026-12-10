<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Report;

use Magento\Directory\Model\Currency;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Locale\CurrencyInterface;

/**
 * Display formatting of report values; amounts are in the global base currency because aggregated
 * data is converted with base_to_global_rate.
 */
class ValueFormatter
{
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly CurrencyInterface $localeCurrency
    ) {
    }

    public function format(mixed $value, string $type): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return match ($type) {
            'amount' => $this->localeCurrency->getCurrency($this->getGlobalCurrencyCode())->toCurrency((float)$value),
            'percent' => number_format((float)$value * 100, 1) . '%',
            'number' => number_format((float)$value, fmod((float)$value, 1.0) === 0.0 ? 0 : 2),
            default => (string)$value,
        };
    }

    private function getGlobalCurrencyCode(): string
    {
        return (string)$this->scopeConfig->getValue(Currency::XML_PATH_CURRENCY_BASE);
    }
}
