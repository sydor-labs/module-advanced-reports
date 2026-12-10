<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Insight;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json;
use Sydor\AdvancedReports\Api\InsightClientInterface;
use Sydor\AdvancedReports\Model\Config;
use Sydor\AiConnector\Model\Client\ClientPool;
use Sydor\AiConnector\Model\Client\RequestTrace;
use Sydor\AiConnector\Model\Config as ProviderConfig;

class ConnectorInsightClient implements InsightClientInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly ClientPool $clients,
        private readonly ProviderConfig $providerConfig,
        private readonly Json $json
    ) {
    }

    public function requestInsight(string $instructions, array $payload, array $responseSchema): array
    {
        $provider = $this->config->getAiProvider();
        $client = $this->clients->get($provider);
        if (!$this->providerConfig->isConfigured($provider)) {
            throw new LocalizedException(__('The AI provider API key is not configured.'));
        }

        $model = $this->config->getAiModel();
        if ($model === '') {
            throw new LocalizedException(__('Select a model in Advanced Reports > AI Insights.'));
        }

        return $client->ask(
            $instructions,
            $this->json->serialize($payload),
            $responseSchema,
            new RequestTrace(),
            $model,
            $this->config->getAiTimeoutSeconds()
        )->getPayload();
    }
}
