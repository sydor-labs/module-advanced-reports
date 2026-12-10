<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Snapshot extends AbstractDb
{
    public const string TABLE = 'sydor_advreports_snapshot';

    #[\Override]
    protected function _construct(): void
    {
        $this->_init(self::TABLE, 'snapshot_id');
    }

    public function getIdByIdentity(string $reportType, string $periodFrom, string $periodTo, string $filterHash): ?int
    {
        $connection = $this->getConnection();
        $id = $connection->fetchOne(
            $connection->select()
                ->from($this->getMainTable(), ['snapshot_id'])
                ->where('report_type = ?', $reportType)
                ->where('period_from = ?', $periodFrom)
                ->where('period_to = ?', $periodTo)
                ->where('filter_hash = ?', $filterHash)
        );

        return $id ? (int)$id : null;
    }

    /**
     * Delete unpinned, not processing snapshots last updated before $updatedBefore; returns deleted rows count.
     *
     * @param string[] $sources empty means any source
     * @param array{0: int, 1: int|null}|null $spanDays inclusive range of DATEDIFF(period_to, period_from)
     */
    public function deleteExpired(
        string $updatedBefore,
        array $sources = [],
        ?array $spanDays = null,
        ?string $status = null,
        int $batchSize = 1000
    ): int {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['snapshot_id'])
            ->where('is_pinned = 0')
            ->where('status <> ?', 'processing')
            ->where('updated_at < ?', $updatedBefore)
            ->limit($batchSize);
        if ($sources) {
            $select->where('source IN (?)', $sources);
        }
        if ($status !== null) {
            $select->where('status = ?', $status);
        }
        if ($spanDays !== null) {
            $select->where('DATEDIFF(period_to, period_from) >= ?', $spanDays[0]);
            if ($spanDays[1] !== null) {
                $select->where('DATEDIFF(period_to, period_from) <= ?', $spanDays[1]);
            }
        }

        $deleted = 0;
        do {
            $ids = $connection->fetchCol($select);
            if ($ids) {
                $deleted += $connection->delete($this->getMainTable(), ['snapshot_id IN (?)' => $ids]);
            }
        } while (count($ids) === $batchSize);

        return $deleted;
    }

    /**
     * Mark snapshots stuck in "processing" (e.g. after a killed PHP process) as failed.
     */
    public function failStaleProcessing(string $updatedBefore, string $errorMessage): int
    {
        return $this->getConnection()->update(
            $this->getMainTable(),
            ['status' => 'failed', 'error_message' => $errorMessage],
            ['status = ?' => 'processing', 'updated_at < ?' => $updatedBefore]
        );
    }
}
