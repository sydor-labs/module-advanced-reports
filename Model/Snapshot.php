<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model;

use Magento\Framework\Model\AbstractModel;
use Sydor\AdvancedReports\Api\Data\SnapshotInterface;
use Sydor\AdvancedReports\Model\ResourceModel\Snapshot as SnapshotResource;

class Snapshot extends AbstractModel implements SnapshotInterface
{
    protected $_eventPrefix = 'sydor_advreports_snapshot';

    #[\Override]
    protected function _construct(): void
    {
        $this->_init(SnapshotResource::class);
    }

    public function getSnapshotId(): ?int
    {
        $id = $this->getId();

        return $id === null ? null : (int)$id;
    }

    public function setSnapshotId(int $snapshotId): self
    {
        return $this->setId($snapshotId);
    }

    public function getReportType(): string
    {
        return (string)$this->getData(self::REPORT_TYPE);
    }

    public function setReportType(string $reportType): self
    {
        return $this->setData(self::REPORT_TYPE, $reportType);
    }

    public function getPeriodFrom(): string
    {
        return (string)$this->getData(self::PERIOD_FROM);
    }

    public function setPeriodFrom(string $periodFrom): self
    {
        return $this->setData(self::PERIOD_FROM, $periodFrom);
    }

    public function getPeriodTo(): string
    {
        return (string)$this->getData(self::PERIOD_TO);
    }

    public function setPeriodTo(string $periodTo): self
    {
        return $this->setData(self::PERIOD_TO, $periodTo);
    }

    public function getGranularity(): string
    {
        return (string)$this->getData(self::GRANULARITY);
    }

    public function setGranularity(string $granularity): self
    {
        return $this->setData(self::GRANULARITY, $granularity);
    }

    public function getWebsiteId(): ?int
    {
        $value = $this->getData(self::WEBSITE_ID);

        return $value === null || $value === '' ? null : (int)$value;
    }

    public function setWebsiteId(?int $websiteId): self
    {
        return $this->setData(self::WEBSITE_ID, $websiteId);
    }

    public function getStoreId(): ?int
    {
        $value = $this->getData(self::STORE_ID);

        return $value === null || $value === '' ? null : (int)$value;
    }

    public function setStoreId(?int $storeId): self
    {
        return $this->setData(self::STORE_ID, $storeId);
    }

    public function getFilters(): string
    {
        return (string)$this->getData(self::FILTERS);
    }

    public function setFilters(string $filters): self
    {
        return $this->setData(self::FILTERS, $filters);
    }

    public function getFilterHash(): string
    {
        return (string)$this->getData(self::FILTER_HASH);
    }

    public function setFilterHash(string $filterHash): self
    {
        return $this->setData(self::FILTER_HASH, $filterHash);
    }

    public function getStatus(): string
    {
        return (string)$this->getData(self::STATUS);
    }

    public function setStatus(string $status): self
    {
        return $this->setData(self::STATUS, $status);
    }

    public function getSource(): string
    {
        return (string)$this->getData(self::SOURCE);
    }

    public function setSource(string $source): self
    {
        return $this->setData(self::SOURCE, $source);
    }

    public function getOrdersCount(): ?int
    {
        $value = $this->getData(self::ORDERS_COUNT);

        return $value === null || $value === '' ? null : (int)$value;
    }

    public function setOrdersCount(?int $ordersCount): self
    {
        return $this->setData(self::ORDERS_COUNT, $ordersCount);
    }

    public function getRevenue(): ?float
    {
        $value = $this->getData(self::REVENUE);

        return $value === null || $value === '' ? null : (float)$value;
    }

    public function setRevenue(?float $revenue): self
    {
        return $this->setData(self::REVENUE, $revenue);
    }

    public function getAvgOrderValue(): ?float
    {
        $value = $this->getData(self::AVG_ORDER_VALUE);

        return $value === null || $value === '' ? null : (float)$value;
    }

    public function setAvgOrderValue(?float $avgOrderValue): self
    {
        return $this->setData(self::AVG_ORDER_VALUE, $avgOrderValue);
    }

    public function getRefundedAmount(): ?float
    {
        $value = $this->getData(self::REFUNDED_AMOUNT);

        return $value === null || $value === '' ? null : (float)$value;
    }

    public function setRefundedAmount(?float $refundedAmount): self
    {
        return $this->setData(self::REFUNDED_AMOUNT, $refundedAmount);
    }

    public function getCanceledCount(): ?int
    {
        $value = $this->getData(self::CANCELED_COUNT);

        return $value === null || $value === '' ? null : (int)$value;
    }

    public function setCanceledCount(?int $canceledCount): self
    {
        return $this->setData(self::CANCELED_COUNT, $canceledCount);
    }

    public function getReportData(): ?string
    {
        $value = $this->getData(self::REPORT_DATA);

        return $value === null || $value === '' ? null : (string)$value;
    }

    public function setReportData(?string $reportData): self
    {
        return $this->setData(self::REPORT_DATA, $reportData);
    }

    public function getErrorMessage(): ?string
    {
        $value = $this->getData(self::ERROR_MESSAGE);

        return $value === null || $value === '' ? null : (string)$value;
    }

    public function setErrorMessage(?string $errorMessage): self
    {
        return $this->setData(self::ERROR_MESSAGE, $errorMessage);
    }

    public function getComparison(): ?string
    {
        $value = $this->getData(self::COMPARISON);

        return $value === null || $value === '' ? null : (string)$value;
    }

    public function setComparison(?string $comparison): self
    {
        return $this->setData(self::COMPARISON, $comparison);
    }

    public function getIndicators(): ?string
    {
        $value = $this->getData(self::INDICATORS);

        return $value === null || $value === '' ? null : (string)$value;
    }

    public function setIndicators(?string $indicators): self
    {
        return $this->setData(self::INDICATORS, $indicators);
    }

    public function getAlertLevel(): ?string
    {
        $value = $this->getData(self::ALERT_LEVEL);

        return $value === null || $value === '' ? null : (string)$value;
    }

    public function setAlertLevel(?string $alertLevel): self
    {
        return $this->setData(self::ALERT_LEVEL, $alertLevel);
    }

    public function getDataAsOf(): ?string
    {
        $value = $this->getData(self::DATA_AS_OF);

        return $value === null || $value === '' ? null : (string)$value;
    }

    public function setDataAsOf(?string $dataAsOf): self
    {
        return $this->setData(self::DATA_AS_OF, $dataAsOf);
    }

    public function getAiStatus(): ?string
    {
        $value = $this->getData(self::AI_STATUS);

        return $value === null || $value === '' ? null : (string)$value;
    }

    public function setAiStatus(?string $aiStatus): self
    {
        return $this->setData(self::AI_STATUS, $aiStatus);
    }

    public function getAiInsight(): ?string
    {
        $value = $this->getData(self::AI_INSIGHT);

        return $value === null || $value === '' ? null : (string)$value;
    }

    public function setAiInsight(?string $aiInsight): self
    {
        return $this->setData(self::AI_INSIGHT, $aiInsight);
    }

    public function getAiPayloadHash(): ?string
    {
        $value = $this->getData(self::AI_PAYLOAD_HASH);

        return $value === null || $value === '' ? null : (string)$value;
    }

    public function setAiPayloadHash(?string $aiPayloadHash): self
    {
        return $this->setData(self::AI_PAYLOAD_HASH, $aiPayloadHash);
    }

    public function getAiError(): ?string
    {
        $value = $this->getData(self::AI_ERROR);

        return $value === null || $value === '' ? null : (string)$value;
    }

    public function setAiError(?string $aiError): self
    {
        return $this->setData(self::AI_ERROR, $aiError);
    }

    public function getAiGeneratedAt(): ?string
    {
        $value = $this->getData(self::AI_GENERATED_AT);

        return $value === null || $value === '' ? null : (string)$value;
    }

    public function setAiGeneratedAt(?string $aiGeneratedAt): self
    {
        return $this->setData(self::AI_GENERATED_AT, $aiGeneratedAt);
    }

    public function getIsPinned(): bool
    {
        return (bool)$this->getData(self::IS_PINNED);
    }

    public function setIsPinned(bool $isPinned): self
    {
        return $this->setData(self::IS_PINNED, $isPinned);
    }

    public function getCreatedBy(): ?int
    {
        $value = $this->getData(self::CREATED_BY);

        return $value === null || $value === '' ? null : (int)$value;
    }

    public function setCreatedBy(?int $adminUserId): self
    {
        return $this->setData(self::CREATED_BY, $adminUserId);
    }

    public function getGeneratedAt(): ?string
    {
        $value = $this->getData(self::GENERATED_AT);

        return $value === null || $value === '' ? null : (string)$value;
    }

    public function setGeneratedAt(?string $generatedAt): self
    {
        return $this->setData(self::GENERATED_AT, $generatedAt);
    }

    public function getCreatedAt(): ?string
    {
        return $this->getData(self::CREATED_AT);
    }

    public function getUpdatedAt(): ?string
    {
        return $this->getData(self::UPDATED_AT);
    }
}
