<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Insight;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Psr\Log\LoggerInterface;
use Sydor\AdvancedReports\Api\Data\SnapshotInterface;
use Sydor\AdvancedReports\Api\InsightClientInterface;
use Sydor\AdvancedReports\Api\SnapshotRepositoryInterface;
use Sydor\AdvancedReports\Model\Config;

/**
 * Adds an AI explanation to a generated snapshot. Never throws: any failure is stored on the snapshot,
 * so reports keep working without AI.
 */
class InsightGenerator
{
    private const array RESPONSE_SCHEMA = [
        'type' => 'object',
        'properties' => [
            'summary' => ['type' => 'string', 'description' => 'Two to four sentences about what happened'],
            'highlights' => ['type' => 'array', 'items' => ['type' => 'string']],
            'risks' => ['type' => 'array', 'items' => ['type' => 'string']],
            'checks' => [
                'type' => 'array',
                'items' => ['type' => 'string'],
                'description' => 'Concrete things the manager should verify next',
            ],
        ],
        'required' => ['summary', 'highlights', 'risks', 'checks'],
        'additionalProperties' => false,
    ];

    public function __construct(
        private readonly Config $config,
        private readonly InsightPayloadBuilder $payloadBuilder,
        private readonly InsightClientInterface $client,
        private readonly SnapshotRepositoryInterface $repository,
        private readonly Json $json,
        private readonly DateTime $dateTime,
        private readonly LoggerInterface $logger
    ) {
    }

    public function generateFor(SnapshotInterface $snapshot): SnapshotInterface
    {
        $payload = $this->payloadBuilder->build($snapshot);
        $payloadHash = hash('sha256', $this->json->serialize($payload));
        // The same figures produce the same explanation; do not pay for it twice.
        if ($snapshot->getAiPayloadHash() === $payloadHash && $snapshot->getAiInsight() !== null) {
            return $this->repository->save($snapshot->setAiStatus(AiStatus::Complete->value)->setAiError(null));
        }

        try {
            if (!$this->config->isAiEnabled()) {
                throw new LocalizedException(__('AI insights are disabled.'));
            }
            $answer = $this->normalize(
                $this->client->requestInsight($this->getInstructions(), $payload, self::RESPONSE_SCHEMA)
            );
            $snapshot->setAiInsight($this->json->serialize($answer))
                ->setAiPayloadHash($payloadHash)
                ->setAiStatus(AiStatus::Complete->value)
                ->setAiError(null)
                ->setAiGeneratedAt($this->dateTime->gmtDate());
        } catch (\Throwable $e) {
            // Only the message is logged: the payload stays out of logs.
            $this->logger->warning(sprintf(
                'Advanced Reports: AI insight for snapshot %d failed: %s',
                (int)$snapshot->getSnapshotId(),
                $e->getMessage()
            ));
            $snapshot->setAiStatus(AiStatus::Failed->value)->setAiError($e->getMessage());
        }

        return $this->repository->save($snapshot);
    }

    private function getInstructions(): string
    {
        return implode("\n", [
            'You are a retail analyst explaining an e-commerce sales report to a store manager.',
            'The data is aggregated per period and contains no customer information.',
            'Base every statement only on the provided numbers and do not estimate missing figures.',
            'Mention the most important changes against the previous period, likely risks, and what to check next.',
            'Rates are fractions (0.05 means 5%). Keep the summary short and plain.',
            sprintf('Write the answer in %s.', $this->config->getAiLanguage()),
        ]);
    }

    /**
     * @param array<string, mixed> $answer
     * @return array{summary: string, highlights: string[], risks: string[], checks: string[]}
     */
    private function normalize(array $answer): array
    {
        $list = static fn (mixed $items): array => array_values(array_filter(
            array_map(static fn ($item): string => is_scalar($item) ? trim((string)$item) : '', (array)$items)
        ));
        $summary = is_scalar($answer['summary'] ?? null) ? trim((string)$answer['summary']) : '';
        if ($summary === '') {
            throw new LocalizedException(__('The AI answer has no summary.'));
        }

        return [
            'summary' => $summary,
            'highlights' => $list($answer['highlights'] ?? []),
            'risks' => $list($answer['risks'] ?? []),
            'checks' => $list($answer['checks'] ?? []),
        ];
    }
}
