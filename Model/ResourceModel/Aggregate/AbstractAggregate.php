<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\ResourceModel\Aggregate;

use DateTimeImmutable;
use DateTimeZone;
use Magento\Framework\DB\Select;
use Magento\Framework\Model\ResourceModel\Db\Context;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Stdlib\DateTime\Timezone\Validator;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Reports\Model\FlagFactory;
use Magento\Reports\Model\ResourceModel\Report\AbstractReport;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Sydor\AdvancedReports\Model\Report\ReportFilter;
use Psr\Log\LoggerInterface;

/**
 * Daily aggregate of sales orders, always rebuilt in whole store-local days.
 * Subclasses only describe how one store's orders from a UTC window are grouped into rows.
 */
abstract class AbstractAggregate extends AbstractReport
{
    public const string STATUS_OK = 'ok';
    public const string STATUS_FAILED = 'failed';

    private const int CHUNK_DAYS = 7;
    private const int INSERT_BATCH_SIZE = 1000;
    // Orders saved by transactions that were still open during the previous run carry an older updated_at.
    private const int WATERMARK_OVERLAP_SECONDS = 300;

    public function __construct(
        Context $context,
        LoggerInterface $logger,
        TimezoneInterface $localeDate,
        FlagFactory $reportsFlagFactory,
        Validator $timezoneValidator,
        DateTime $dateTime,
        private readonly StoreManagerInterface $storeManager,
        ?string $connectionName = null
    ) {
        parent::__construct(
            $context,
            $logger,
            $localeDate,
            $reportsFlagFactory,
            $timezoneValidator,
            $dateTime,
            $connectionName
        );
    }

    /**
     * Grouped rows of one store for orders created in [$utcFrom, $utcTo).
     *
     * Column aliases must match the main table; $periodExpr converts created_at to the store-local day.
     */
    abstract protected function buildAggregationSelect(
        int $storeId,
        \Zend_Db_Expr $periodExpr,
        string $utcFrom,
        string $utcTo
    ): Select;

    /**
     * Recompute days touched by orders updated since the previous run; the first run rebuilds everything.
     */
    public function refresh(): void
    {
        $watermark = $this->getState()['watermark'] ?? null;
        if ($watermark === null) {
            $this->rebuild();
            return;
        }

        $startedAt = $this->dateTime->gmtDate();
        $this->track(function () use ($watermark): void {
            $since = gmdate('Y-m-d H:i:s', strtotime($watermark . ' UTC') - self::WATERMARK_OVERLAP_SECONDS);
            foreach ($this->getStoreIds() as $storeId) {
                foreach ($this->groupConsecutiveDays($this->findChangedDays($storeId, $since)) as [$from, $to]) {
                    $this->rebuildStoreDays($storeId, $from, $to);
                }
            }
        }, $startedAt);
    }

    /**
     * Rebuild all history when no days are given, otherwise only store-local days in [$from, $to] (Y-m-d).
     */
    public function rebuild(?string $from = null, ?string $to = null): void
    {
        $isFull = $from === null && $to === null;
        // A partial rebuild does not cover changes outside its range, so it must not move the watermark.
        $newWatermark = $isFull ? $this->dateTime->gmtDate() : null;

        $this->track(function () use ($from, $to, $isFull): void {
            if ($isFull) {
                $this->_truncateTable($this->getMainTable());
            }
            foreach ($this->getStoreIds() as $storeId) {
                $storeFrom = $from ?? $this->getFirstOrderDay($storeId);
                if ($storeFrom === null) {
                    continue;
                }
                $storeTo = $to ?? $this->getStoreToday($storeId);
                $this->rebuildStoreDays($storeId, $storeFrom, $storeTo);
            }
        }, $newWatermark);
    }

    /**
     * Remove aggregated days before $beforeDay (Y-m-d); returns deleted rows count.
     */
    public function deleteBefore(string $beforeDay, int $batchSize = 1000): int
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), [$this->getIdFieldName()])
            ->where('period < ?', $beforeDay)
            ->limit($batchSize);

        $deleted = 0;
        do {
            $ids = $connection->fetchCol($select);
            if ($ids) {
                $deleted += $connection->delete($this->getMainTable(), [$this->getIdFieldName() . ' IN (?)' => $ids]);
            }
        } while (count($ids) === $batchSize);

        return $deleted;
    }

    public function countRows(): int
    {
        $connection = $this->getConnection();

        return (int)$connection->fetchOne($connection->select()->from($this->getMainTable(), ['COUNT(*)']));
    }

    /**
     * Latest moment any aggregated row of the store-local day range was written.
     */
    public function getLastUpdatedAt(string $from, string $to): ?string
    {
        $connection = $this->getConnection();
        $value = $connection->fetchOne(
            $connection->select()
                ->from($this->getMainTable(), ['MAX(updated_at)'])
                ->where('period >= ?', $from)
                ->where('period <= ?', $to)
        );

        return $value ? (string)$value : null;
    }

    /**
     * @return array{watermark?: string|null, status?: string, error?: string|null, last_run_at?: string}
     */
    public function getState(): array
    {
        $data = $this->_getFlagData($this->getFlagCode());

        return is_array($data) ? $data : [];
    }

    protected function getFlagCode(): string
    {
        return $this->getMainTable();
    }

    /**
     * Rows of the report period and scope, with the dimension filters that are set ("d" is the table alias).
     */
    protected function createReportSelect(ReportFilter $filter): Select
    {
        $select = $this->getConnection()->select()
            ->from(['d' => $this->getMainTable()], [])
            ->where('d.period >= ?', $filter->from)
            ->where('d.period <= ?', $filter->to);

        $storeIds = $this->getScopeStoreIds($filter->websiteId, $filter->storeId);
        if ($storeIds === []) {
            $select->where('1 = 0');
        } elseif ($storeIds !== null) {
            $select->where('d.store_id IN (?)', $storeIds);
        }
        // Keys are fixed ReportFilter constants equal to column names, never request input; the report type
        // has already rejected filters its aggregate does not have.
        foreach ($filter->getDimensionFilters() as $column => $values) {
            $select->where("d.$column IN (?)", $values);
        }

        return $select;
    }

    /**
     * Store IDs covered by a report scope; null means all stores.
     *
     * @return int[]|null
     */
    protected function getScopeStoreIds(?int $websiteId, ?int $storeId): ?array
    {
        if ($websiteId === null) {
            return $storeId === null ? null : [$storeId];
        }

        $websiteStoreIds = [];
        foreach ($this->storeManager->getStores() as $store) {
            if ((int)$store->getWebsiteId() === $websiteId) {
                $websiteStoreIds[] = (int)$store->getId();
            }
        }

        return $storeId === null ? $websiteStoreIds : array_values(array_intersect($websiteStoreIds, [$storeId]));
    }

    private function track(callable $work, ?string $newWatermark): void
    {
        $state = $this->getState();
        try {
            $work();
        } catch (\Throwable $e) {
            $this->_setFlagData($this->getFlagCode(), array_merge($state, [
                'status' => self::STATUS_FAILED,
                'error' => $e->getMessage(),
                'last_run_at' => $this->dateTime->gmtDate(),
            ]));
            throw $e;
        }

        $this->_setFlagData($this->getFlagCode(), array_merge($state, [
            'watermark' => $newWatermark ?? ($state['watermark'] ?? null),
            'status' => self::STATUS_OK,
            'error' => null,
            'last_run_at' => $this->dateTime->gmtDate(),
        ]));
    }

    private function rebuildStoreDays(int $storeId, string $from, string $to): void
    {
        $timezone = new DateTimeZone($this->getStoreTimezone($storeId));
        $utc = new DateTimeZone('UTC');
        $cursor = new DateTimeImmutable($from, $timezone);
        $end = new DateTimeImmutable($to, $timezone);
        $connection = $this->getConnection();

        while ($cursor <= $end) {
            $chunkEnd = min($cursor->modify(sprintf('+%d days', self::CHUNK_DAYS - 1)), $end);
            $utcFrom = $cursor->setTimezone($utc)->format('Y-m-d H:i:s');
            $utcTo = $chunkEnd->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');

            $periodExpr = $connection->getDatePartSql(
                $this->getStoreTZOffsetQuery(
                    ['o' => $this->getTable('sales_order')],
                    'o.created_at',
                    $utcFrom,
                    $utcTo,
                    $storeId
                )
            );
            // Grouped rows are few, so reading them first avoids INSERT ... SELECT locking sales_order rows.
            $rows = $connection->fetchAll($this->buildAggregationSelect($storeId, $periodExpr, $utcFrom, $utcTo));

            $connection->beginTransaction();
            try {
                $connection->delete($this->getMainTable(), [
                    'store_id = ?' => $storeId,
                    'period >= ?' => $cursor->format('Y-m-d'),
                    'period <= ?' => $chunkEnd->format('Y-m-d'),
                ]);
                foreach (array_chunk($rows, self::INSERT_BATCH_SIZE) as $batch) {
                    $connection->insertMultiple($this->getMainTable(), $batch);
                }
                $connection->commit();
            } catch (\Throwable $e) {
                $connection->rollBack();
                throw $e;
            }

            $cursor = $chunkEnd->modify('+1 day');
        }
    }

    /**
     * @return string[] store-local days (Y-m-d), ascending
     */
    private function findChangedDays(int $storeId, string $since): array
    {
        $connection = $this->getConnection();
        $periodExpr = $connection->getDatePartSql(
            $this->getStoreTZOffsetQuery(['o' => $this->getTable('sales_order')], 'o.created_at', null, null, $storeId)
        );
        $days = $connection->fetchCol(
            $connection->select()
                ->distinct()
                ->from(['o' => $this->getTable('sales_order')], ['period' => $periodExpr])
                ->where('o.store_id = ?', $storeId)
                ->where('o.updated_at >= ?', $since)
        );
        sort($days);

        return $days;
    }

    /**
     * @param string[] $days ascending Y-m-d
     * @return array<int, array{0: string, 1: string}>
     */
    private function groupConsecutiveDays(array $days): array
    {
        $ranges = [];
        foreach ($days as $day) {
            $last = array_key_last($ranges);
            if ($last !== null && $ranges[$last][1] === (new DateTimeImmutable($day . ' -1 day', new DateTimeZone('UTC')))->format('Y-m-d')) {
                $ranges[$last][1] = $day;
                continue;
            }
            $ranges[] = [$day, $day];
        }

        return $ranges;
    }

    private function getFirstOrderDay(int $storeId): ?string
    {
        $connection = $this->getConnection();
        $first = $connection->fetchOne(
            $connection->select()
                ->from($this->getTable('sales_order'), ['MIN(created_at)'])
                ->where('store_id = ?', $storeId)
        );
        if (!$first) {
            return null;
        }

        return (new DateTimeImmutable($first, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone($this->getStoreTimezone($storeId)))
            ->format('Y-m-d');
    }

    private function getStoreToday(int $storeId): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone($this->getStoreTimezone($storeId))))->format('Y-m-d');
    }

    private function getStoreTimezone(int $storeId): string
    {
        return (string)$this->_localeDate->getConfigTimezone(ScopeInterface::SCOPE_STORE, (string)$storeId);
    }

    /**
     * @return int[]
     */
    private function getStoreIds(): array
    {
        return array_map('intval', array_keys($this->storeManager->getStores()));
    }
}
