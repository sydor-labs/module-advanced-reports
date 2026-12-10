<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Api\Data;

/**
 * Saved result of a report for one period, scope and filter set.
 *
 * Filters and report data are JSON strings so the contract stays flat for REST; their shape depends on the report type.
 *
 * @api
 */
interface SnapshotInterface
{
    public const string SNAPSHOT_ID = 'snapshot_id';
    public const string REPORT_TYPE = 'report_type';
    public const string PERIOD_FROM = 'period_from';
    public const string PERIOD_TO = 'period_to';
    public const string GRANULARITY = 'granularity';
    public const string WEBSITE_ID = 'website_id';
    public const string STORE_ID = 'store_id';
    public const string FILTERS = 'filters';
    public const string FILTER_HASH = 'filter_hash';
    public const string STATUS = 'status';
    public const string SOURCE = 'source';
    public const string ORDERS_COUNT = 'orders_count';
    public const string REVENUE = 'revenue';
    public const string AVG_ORDER_VALUE = 'avg_order_value';
    public const string REFUNDED_AMOUNT = 'refunded_amount';
    public const string CANCELED_COUNT = 'canceled_count';
    public const string REPORT_DATA = 'report_data';
    public const string COMPARISON = 'comparison';
    public const string INDICATORS = 'indicators';
    public const string ALERT_LEVEL = 'alert_level';
    public const string ERROR_MESSAGE = 'error_message';
    public const string AI_STATUS = 'ai_status';
    public const string AI_INSIGHT = 'ai_insight';
    public const string AI_PAYLOAD_HASH = 'ai_payload_hash';
    public const string AI_ERROR = 'ai_error';
    public const string AI_GENERATED_AT = 'ai_generated_at';
    public const string IS_PINNED = 'is_pinned';
    public const string CREATED_BY = 'created_by';
    public const string GENERATED_AT = 'generated_at';
    public const string DATA_AS_OF = 'data_as_of';
    public const string CREATED_AT = 'created_at';
    public const string UPDATED_AT = 'updated_at';

    /**
     * @return int|null
     */
    public function getSnapshotId(): ?int;

    /**
     * @param int $snapshotId
     * @return $this
     */
    public function setSnapshotId(int $snapshotId): self;

    /**
     * @return string
     */
    public function getReportType(): string;

    /**
     * @param string $reportType
     * @return $this
     */
    public function setReportType(string $reportType): self;

    /**
     * Store-local first day, YYYY-MM-DD.
     *
     * @return string
     */
    public function getPeriodFrom(): string;

    /**
     * @param string $periodFrom
     * @return $this
     */
    public function setPeriodFrom(string $periodFrom): self;

    /**
     * Store-local last day, YYYY-MM-DD.
     *
     * @return string
     */
    public function getPeriodTo(): string;

    /**
     * @param string $periodTo
     * @return $this
     */
    public function setPeriodTo(string $periodTo): self;

    /**
     * @return string
     */
    public function getGranularity(): string;

    /**
     * @param string $granularity
     * @return $this
     */
    public function setGranularity(string $granularity): self;

    /**
     * @return int|null
     */
    public function getWebsiteId(): ?int;

    /**
     * @param int|null $websiteId
     * @return $this
     */
    public function setWebsiteId(?int $websiteId): self;

    /**
     * @return int|null
     */
    public function getStoreId(): ?int;

    /**
     * @param int|null $storeId
     * @return $this
     */
    public function setStoreId(?int $storeId): self;

    /**
     * @return string
     */
    public function getFilters(): string;

    /**
     * @param string $filters
     * @return $this
     */
    public function setFilters(string $filters): self;

    /**
     * @return string
     */
    public function getFilterHash(): string;

    /**
     * @param string $filterHash
     * @return $this
     */
    public function setFilterHash(string $filterHash): self;

    /**
     * @return string
     */
    public function getStatus(): string;

    /**
     * @param string $status
     * @return $this
     */
    public function setStatus(string $status): self;

    /**
     * @return string
     */
    public function getSource(): string;

    /**
     * @param string $source
     * @return $this
     */
    public function setSource(string $source): self;

    /**
     * @return int|null
     */
    public function getOrdersCount(): ?int;

    /**
     * @param int|null $ordersCount
     * @return $this
     */
    public function setOrdersCount(?int $ordersCount): self;

    /**
     * Revenue of non-canceled orders in global currency.
     *
     * @return float|null
     */
    public function getRevenue(): ?float;

    /**
     * @param float|null $revenue
     * @return $this
     */
    public function setRevenue(?float $revenue): self;

    /**
     * @return float|null
     */
    public function getAvgOrderValue(): ?float;

    /**
     * @param float|null $avgOrderValue
     * @return $this
     */
    public function setAvgOrderValue(?float $avgOrderValue): self;

    /**
     * @return float|null
     */
    public function getRefundedAmount(): ?float;

    /**
     * @param float|null $refundedAmount
     * @return $this
     */
    public function setRefundedAmount(?float $refundedAmount): self;

    /**
     * @return int|null
     */
    public function getCanceledCount(): ?int;

    /**
     * @param int|null $canceledCount
     * @return $this
     */
    public function setCanceledCount(?int $canceledCount): self;

    /**
     * JSON with "columns", "rows" and "totals".
     *
     * @return string|null
     */
    public function getReportData(): ?string;

    /**
     * @param string|null $reportData
     * @return $this
     */
    public function setReportData(?string $reportData): self;

    /**
     * JSON with the previous period and per-metric current, previous and change values.
     *
     * @return string|null
     */
    public function getComparison(): ?string;

    /**
     * @param string|null $comparison
     * @return $this
     */
    public function setComparison(?string $comparison): self;

    /**
     * JSON list of anomaly indicators with metric, severity, change and message.
     *
     * @return string|null
     */
    public function getIndicators(): ?string;

    /**
     * @param string|null $indicators
     * @return $this
     */
    public function setIndicators(?string $indicators): self;

    /**
     * Highest indicator severity: info, warning, critical, or null when there are no indicators.
     *
     * @return string|null
     */
    public function getAlertLevel(): ?string;

    /**
     * @param string|null $alertLevel
     * @return $this
     */
    public function setAlertLevel(?string $alertLevel): self;

    /**
     * @return string|null
     */
    public function getErrorMessage(): ?string;

    /**
     * @param string|null $errorMessage
     * @return $this
     */
    public function setErrorMessage(?string $errorMessage): self;

    /**
     * Pinned snapshots are excluded from retention cleanup.
     *
     * @return bool
     */
    public function getIsPinned(): bool;

    /**
     * @param bool $isPinned
     * @return $this
     */
    public function setIsPinned(bool $isPinned): self;

    /**
     * pending, complete or failed; null when AI insights were not requested.
     *
     * @return string|null
     */
    public function getAiStatus(): ?string;

    /**
     * @param string|null $aiStatus
     * @return $this
     */
    public function setAiStatus(?string $aiStatus): self;

    /**
     * JSON with "summary", "highlights", "risks" and "checks".
     *
     * @return string|null
     */
    public function getAiInsight(): ?string;

    /**
     * @param string|null $aiInsight
     * @return $this
     */
    public function setAiInsight(?string $aiInsight): self;

    /**
     * @return string|null
     */
    public function getAiPayloadHash(): ?string;

    /**
     * @param string|null $aiPayloadHash
     * @return $this
     */
    public function setAiPayloadHash(?string $aiPayloadHash): self;

    /**
     * @return string|null
     */
    public function getAiError(): ?string;

    /**
     * @param string|null $aiError
     * @return $this
     */
    public function setAiError(?string $aiError): self;

    /**
     * @return string|null
     */
    public function getAiGeneratedAt(): ?string;

    /**
     * @param string|null $aiGeneratedAt
     * @return $this
     */
    public function setAiGeneratedAt(?string $aiGeneratedAt): self;

    /**
     * @return int|null
     */
    public function getCreatedBy(): ?int;

    /**
     * @param int|null $adminUserId
     * @return $this
     */
    public function setCreatedBy(?int $adminUserId): self;

    /**
     * @return string|null
     */
    public function getGeneratedAt(): ?string;

    /**
     * @param string|null $generatedAt
     * @return $this
     */
    public function setGeneratedAt(?string $generatedAt): self;

    /**
     * Aggregated data included order changes up to this moment (UTC) when the snapshot was generated.
     *
     * @return string|null
     */
    public function getDataAsOf(): ?string;

    /**
     * @param string|null $dataAsOf
     * @return $this
     */
    public function setDataAsOf(?string $dataAsOf): self;

    /**
     * @return string|null
     */
    public function getCreatedAt(): ?string;

    /**
     * @return string|null
     */
    public function getUpdatedAt(): ?string;
}
