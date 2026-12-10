<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Unit\Model\Insight;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Model\Insight\ModelCatalog;
use Sydor\AiConnector\Api\AiClientInterface;
use Sydor\AiConnector\Exception\AiException;
use Sydor\AiConnector\Model\Client\ClientPool;
use Sydor\AiConnector\Model\Config;

class ModelCatalogTest extends TestCase
{
    public function testReadsCacheWithoutCallingProviderAndWarnsWhenItAges(): void
    {
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('load')->willReturn((new Json())->serialize([
            'updated_at' => time() - 43201,
            'models' => ['claude-test' => 'Claude Test'],
        ]));
        $client = $this->createMock(AiClientInterface::class);
        $client->expects(self::never())->method('listModels');
        $config = $this->createStub(Config::class);
        $config->method('getStoredApiKey')->willReturn('saved-key');
        $catalog = new ModelCatalog($cache, new Json(), $config, new ClientPool(['claude' => $client]));

        self::assertSame([
            'configured' => true,
            'loaded' => true,
            'stale' => true,
            'options' => [['value' => 'claude-test', 'label' => 'Claude Test']],
        ], $catalog->getCached('claude'));
    }

    public function testRefreshCachesByCredentialAndLeavesPreviousListOnProviderFailure(): void
    {
        $entries = [];
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('load')->willReturnCallback(
            static function (string $id) use (&$entries): string|false {
                return $entries[$id] ?? false;
            }
        );
        $cache->method('save')->willReturnCallback(
            static function (string $data, string $id) use (&$entries): bool {
                $entries[$id] = $data;
                return true;
            }
        );
        $client = $this->createMock(AiClientInterface::class);
        $client->expects(self::exactly(2))->method('listModels')->willReturnOnConsecutiveCalls(
            ['claude-test' => 'Claude Test'],
            $this->throwException(new AiException(__('Unavailable')))
        );
        $config = $this->createStub(Config::class);
        $key = 'first-key';
        $config->method('getStoredApiKey')->willReturnCallback(
            static function () use (&$key): string {
                return $key;
            }
        );
        $catalog = new ModelCatalog($cache, new Json(), $config, new ClientPool(['claude' => $client]));

        self::assertFalse($catalog->getCached('claude')['loaded']);
        $fresh = $catalog->refresh('claude');
        self::assertSame($fresh, $catalog->getCached('claude'));

        try {
            $catalog->refresh('claude');
            self::fail('Expected the provider error.');
        } catch (AiException) {
            self::assertSame($fresh, $catalog->getCached('claude'));
        }

        $key = 'changed-key';
        self::assertFalse($catalog->getCached('claude')['loaded']);
    }
}
