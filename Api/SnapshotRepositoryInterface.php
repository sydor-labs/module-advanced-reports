<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Api;

use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use Sydor\AdvancedReports\Api\Data\SnapshotInterface;
use Sydor\AdvancedReports\Api\Data\SnapshotSearchResultsInterface;

/**
 * Single access point to report snapshots for admin, cron, CLI and REST.
 *
 * @api
 */
interface SnapshotRepositoryInterface
{
    /**
     * @param \Sydor\AdvancedReports\Api\Data\SnapshotInterface $snapshot
     * @return \Sydor\AdvancedReports\Api\Data\SnapshotInterface
     * @throws AlreadyExistsException when another snapshot has the same type, period and filters
     * @throws CouldNotSaveException
     */
    public function save(SnapshotInterface $snapshot): SnapshotInterface;

    /**
     * @param int $snapshotId
     * @return \Sydor\AdvancedReports\Api\Data\SnapshotInterface
     * @throws NoSuchEntityException
     */
    public function getById(int $snapshotId): SnapshotInterface;

    /**
     * Snapshot for the given report type, period and filter hash.
     *
     * @param string $reportType
     * @param string $periodFrom
     * @param string $periodTo
     * @param string $filterHash
     * @return \Sydor\AdvancedReports\Api\Data\SnapshotInterface
     * @throws NoSuchEntityException
     */
    public function getByIdentity(
        string $reportType,
        string $periodFrom,
        string $periodTo,
        string $filterHash
    ): SnapshotInterface;

    /**
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \Sydor\AdvancedReports\Api\Data\SnapshotSearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $searchCriteria): SnapshotSearchResultsInterface;

    /**
     * @param \Sydor\AdvancedReports\Api\Data\SnapshotInterface $snapshot
     * @return bool
     * @throws CouldNotDeleteException
     */
    public function delete(SnapshotInterface $snapshot): bool;

    /**
     * @param int $snapshotId
     * @return bool
     * @throws NoSuchEntityException
     * @throws CouldNotDeleteException
     */
    public function deleteById(int $snapshotId): bool;
}
