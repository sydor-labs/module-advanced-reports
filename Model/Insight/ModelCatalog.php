<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Insight;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json;
use Sydor\AiConnector\Model\Client\ClientPool;
use Sydor\AiConnector\Model\Config as ProviderConfig;

class ModelCatalog
{
    private const string CACHE_PREFIX = 'sydor_advreports_ai_models_';
    private const int REFRESH_AFTER = 43200;
    private const int CACHE_LIFETIME = 2592000;

    public function __construct(
        private readonly CacheInterface $cache,
        private readonly Json $json,
        private readonly ProviderConfig $providerConfig,
        private readonly ClientPool $clients
    ) {
    }

    /**
     * @return array{configured: bool, loaded: bool, stale: bool, options: list<array{value: string, label: string}>}
     */
    public function getCached(string $provider): array
    {
        $key = $this->providerConfig->getStoredApiKey($provider);
        $catalog = null;
        if ($key !== '') {
            $raw = $this->cache->load($this->cacheId($provider, $key));
            if (is_string($raw) && $raw !== '') {
                try {
                    $catalog = $this->json->unserialize($raw);
                } catch (\InvalidArgumentException) {
                    // An unreadable cache entry has to be refreshed.
                }
            }
        }

        $loaded = is_int($catalog['updated_at'] ?? null) && is_array($catalog['models'] ?? null);
        $models = $loaded ? $catalog['models'] : [];

        return [
            'configured' => $key !== '',
            'loaded' => $loaded,
            'stale' => $loaded && time() - $catalog['updated_at'] >= self::REFRESH_AFTER,
            'options' => $this->options($models),
        ];
    }

    /**
     * @return array{configured: bool, loaded: bool, stale: bool, options: list<array{value: string, label: string}>}
     */
    public function refresh(string $provider): array
    {
        $client = $this->clients->get($provider);
        $key = $this->providerConfig->getStoredApiKey($provider);
        if ($key === '') {
            throw new LocalizedException(__('Save an API key for this provider in Sydor > AI Providers first.'));
        }

        $models = $client->listModels();
        $data = $this->json->serialize(['updated_at' => time(), 'models' => $models]);
        if (!$this->cache->save($data, $this->cacheId($provider, $key), [], self::CACHE_LIFETIME)) {
            throw new LocalizedException(__('The model list could not be cached. Try refreshing it again.'));
        }

        return [
            'configured' => true,
            'loaded' => true,
            'stale' => false,
            'options' => $this->options($models),
        ];
    }

    private function cacheId(string $provider, string $storedKey): string
    {
        return self::CACHE_PREFIX . $provider . '_' . hash('sha256', $storedKey);
    }

    /**
     * @param array<string, string> $models
     * @return list<array{value: string, label: string}>
     */
    private function options(array $models): array
    {
        $options = [];
        foreach ($models as $id => $label) {
            $options[] = ['value' => (string)$id, 'label' => $label];
        }

        return $options;
    }
}
