<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Model\Insight;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Api\Data\SnapshotInterface;
use Sydor\AdvancedReports\Api\InsightClientInterface;
use Sydor\AdvancedReports\Cron\GenerateInsights;
use Sydor\AdvancedReports\Model\Insight\InsightGenerator;
use Sydor\AdvancedReports\Model\Report\ReportFilter;
use Sydor\AdvancedReports\Model\SnapshotGenerator;
use Sydor\AdvancedReports\Model\SnapshotSource;

#[DbIsolation(true)]
class InsightGeneratorTest extends TestCase
{
    #[Config('sydor_advreports/ai/enabled', 1)]
    public function testStoresStructuredInsightAndSkipsUnchangedFigures(): void
    {
        $client = $this->client(['summary' => 'Sales were stable.', 'highlights' => ['Orders up'], 'risks' => [], 'checks' => [' ']]);
        $snapshot = $this->createSnapshot();
        $this->assertSame('pending', $snapshot->getAiStatus(), 'New snapshots wait for cron when AI is enabled.');

        $snapshot = $this->generator($client)->generateFor($snapshot);
        $this->generator($client)->generateFor($snapshot->setAiStatus('pending'));

        $insight = Bootstrap::getObjectManager()->get(Json::class)->unserialize((string)$snapshot->getAiInsight());
        $this->assertSame('complete', $snapshot->getAiStatus());
        $this->assertSame('Sales were stable.', $insight['summary']);
        $this->assertSame([], $insight['checks'], 'Blank items are dropped.');
        $this->assertSame(1, $client->calls, 'The same figures are not sent twice.');
    }

    #[Config('sydor_advreports/ai/enabled', 1)]
    public function testProviderFailureIsStoredAndReportStaysComplete(): void
    {
        $snapshot = $this->generator($this->client(null))->generateFor($this->createSnapshot());

        $this->assertSame('failed', $snapshot->getAiStatus());
        $this->assertSame('Provider is down', $snapshot->getAiError());
        $this->assertSame('complete', $snapshot->getStatus());
    }

    #[Config('sydor_advreports/ai/enabled', 1)]
    public function testAnswerWithoutSummaryIsRejected(): void
    {
        $snapshot = $this->generator($this->client(['highlights' => ['x']]))->generateFor($this->createSnapshot());

        $this->assertSame('failed', $snapshot->getAiStatus());
    }

    #[Config('sydor_advreports/ai/enabled', 0)]
    public function testSnapshotsAreNotQueuedWhenAiIsDisabled(): void
    {
        $this->assertNull($this->createSnapshot()->getAiStatus());
    }

    #[Config('sydor_advreports/ai/enabled', 1)]
    #[Config('sydor_advreports/ai/batch_size', 5)]
    public function testCronExplainsPendingSnapshots(): void
    {
        $snapshotId = (int)$this->createSnapshot()->getSnapshotId();
        $client = $this->client(['summary' => 'Done.', 'highlights' => [], 'risks' => [], 'checks' => []]);
        $objectManager = Bootstrap::getObjectManager();

        $objectManager->create(GenerateInsights::class, ['insightGenerator' => $this->generator($client)])->execute();

        $snapshot = $objectManager->get(\Sydor\AdvancedReports\Api\SnapshotRepositoryInterface::class)
            ->getById($snapshotId);
        $this->assertSame('complete', $snapshot->getAiStatus());
    }

    private function createSnapshot(): SnapshotInterface
    {
        return Bootstrap::getObjectManager()->create(SnapshotGenerator::class)->generate(
            'sales_overview',
            ReportFilter::fromArray(['from' => '2025-07-01', 'to' => '2025-07-07'], 31),
            SnapshotSource::Manual
        );
    }

    private function generator(InsightClientInterface $client): InsightGenerator
    {
        return Bootstrap::getObjectManager()->create(InsightGenerator::class, ['client' => $client]);
    }

    /**
     * @param array<string, mixed>|null $answer null makes the client fail
     */
    private function client(?array $answer): InsightClientInterface
    {
        return new class ($answer) implements InsightClientInterface {
            public int $calls = 0;

            /**
             * @param array<string, mixed>|null $answer
             */
            public function __construct(private readonly ?array $answer)
            {
            }

            public function requestInsight(string $instructions, array $payload, array $responseSchema): array
            {
                $this->calls++;
                if ($this->answer === null) {
                    throw new LocalizedException(__('Provider is down'));
                }

                return $this->answer;
            }
        };
    }
}
