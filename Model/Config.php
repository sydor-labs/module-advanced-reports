<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;

class Config
{
    public const string XML_PATH_MAX_RANGE_DAYS = 'sydor_advreports/report/max_range_days';
    public const string XML_PATH_SCHEDULE_ENABLED = 'sydor_advreports/schedule/enabled';
    public const string XML_PATH_SCHEDULE_PERIODS = 'sydor_advreports/schedule/periods';
    public const string XML_PATH_SCHEDULE_PER_WEBSITE = 'sydor_advreports/schedule/per_website';
    public const string XML_PATH_RETENTION_PREFIX = 'sydor_advreports/retention/';
    public const string XML_PATH_INDICATORS_PREFIX = 'sydor_advreports/indicators/';
    public const string XML_PATH_AI_ENABLED = 'sydor_advreports/ai/enabled';
    public const string XML_PATH_AI_PROVIDER = 'sydor_advreports/ai/provider';
    public const string XML_PATH_AI_MODEL = 'sydor_advreports/ai/model';
    public const string XML_PATH_AI_TIMEOUT = 'sydor_advreports/ai/timeout';
    public const string XML_PATH_AI_BATCH_SIZE = 'sydor_advreports/ai/batch_size';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * Longest period a report may cover; protects admin requests from oversized queries.
     */
    public function getMaxRangeDays(): int
    {
        return max(1, (int)$this->scopeConfig->getValue(self::XML_PATH_MAX_RANGE_DAYS));
    }

    public function isScheduleEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_SCHEDULE_ENABLED);
    }

    /**
     * @return ScheduledPeriod[]
     */
    public function getScheduledPeriods(): array
    {
        $codes = array_filter(explode(',', (string)$this->scopeConfig->getValue(self::XML_PATH_SCHEDULE_PERIODS)));

        return array_values(array_filter(array_map(ScheduledPeriod::tryFrom(...), $codes)));
    }

    /**
     * Whether scheduled snapshots are also generated for every website, not only for all stores together.
     */
    public function isScheduledPerWebsite(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_SCHEDULE_PER_WEBSITE);
    }

    /**
     * Days to keep data of the given retention rule; 0 means forever.
     */
    public function getRetentionDays(string $rule): int
    {
        return max(0, (int)$this->scopeConfig->getValue(self::XML_PATH_RETENTION_PREFIX . $rule));
    }

    /**
     * Indicator thresholds: *_change_percent, rate_increase_points and min_orders; 0 disables a rule.
     */
    public function getIndicatorSetting(string $setting): float
    {
        return max(0.0, (float)$this->scopeConfig->getValue(self::XML_PATH_INDICATORS_PREFIX . $setting));
    }

    public function isAiEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_AI_ENABLED);
    }

    public function getAiProvider(): string
    {
        return trim((string)$this->scopeConfig->getValue(self::XML_PATH_AI_PROVIDER));
    }

    public function getAiModel(): string
    {
        return trim((string)$this->scopeConfig->getValue(self::XML_PATH_AI_MODEL));
    }

    public function getAiTimeoutSeconds(): int
    {
        return max(5, (int)$this->scopeConfig->getValue(self::XML_PATH_AI_TIMEOUT));
    }

    /**
     * How many snapshots one cron run sends to the AI provider; keeps runs short and costs predictable.
     */
    public function getAiBatchSize(): int
    {
        return max(1, (int)$this->scopeConfig->getValue(self::XML_PATH_AI_BATCH_SIZE));
    }

    /**
     * English name of the default locale's language, e.g. "Ukrainian", for the AI answer.
     */
    public function getAiLanguage(): string
    {
        $locale = (string)$this->scopeConfig->getValue('general/locale/code') ?: 'en_US';

        return \Locale::getDisplayLanguage($locale, 'en') ?: 'English';
    }
}
