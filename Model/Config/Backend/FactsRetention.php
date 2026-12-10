<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Config\Backend;

use Magento\Framework\App\Config\Value;
use Magento\Framework\Exception\LocalizedException;
use Sydor\AdvancedReports\Model\Config;

/**
 * Aggregated data must outlive two report periods, otherwise snapshots cannot be regenerated or compared.
 */
class FactsRetention extends Value
{
    #[\Override]
    public function beforeSave(): self
    {
        $days = (int)$this->getValue();
        if ($days < 0) {
            throw new LocalizedException(__('Retention of aggregated data cannot be negative.'));
        }

        $maxRangeDays = (int)($this->getData('groups/report/fields/max_range_days/value')
            ?? $this->_config->getValue(Config::XML_PATH_MAX_RANGE_DAYS));
        if ($days > 0 && $days < 2 * $maxRangeDays) {
            throw new LocalizedException(__(
                'Keep aggregated data for at least %1 days (twice the maximum report period), or 0 to keep it forever.',
                2 * $maxRangeDays
            ));
        }

        return parent::beforeSave();
    }
}
