<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Insight;

/**
 * One notable change between the report period and the previous one.
 */
class Indicator
{
    public function __construct(
        public readonly string $metric,
        public readonly Severity $severity,
        public readonly float $change,
        public readonly string $message
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string)($data['metric'] ?? ''),
            Severity::tryFrom((string)($data['severity'] ?? '')) ?? Severity::Info,
            (float)($data['change'] ?? 0),
            (string)($data['message'] ?? '')
        );
    }

    /**
     * @return array{metric: string, severity: string, change: float, message: string}
     */
    public function toArray(): array
    {
        return [
            'metric' => $this->metric,
            'severity' => $this->severity->value,
            'change' => $this->change,
            'message' => $this->message,
        ];
    }
}
