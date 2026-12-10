<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Api;

use Magento\Framework\Exception\LocalizedException;

/**
 * AI provider that turns aggregated report data into a structured explanation.
 * Replace the implementation through a di.xml preference to use another provider.
 *
 * @api
 */
interface InsightClientInterface
{
    /**
     * @param string $instructions system instructions for the model
     * @param array<string, mixed> $payload aggregated, PII-free report data
     * @param array<string, mixed> $responseSchema JSON schema the answer must follow
     * @return array<string, mixed> decoded answer
     * @throws LocalizedException when the provider is unavailable or the answer is unusable
     */
    public function requestInsight(string $instructions, array $payload, array $responseSchema): array;
}
