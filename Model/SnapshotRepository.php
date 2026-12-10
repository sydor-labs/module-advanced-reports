<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model;

use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use Sydor\AdvancedReports\Api\Data\SnapshotInterface;
use Sydor\AdvancedReports\Api\Data\SnapshotSearchResultsInterface;
use Sydor\AdvancedReports\Api\Data\SnapshotSearchResultsInterfaceFactory;
use Sydor\AdvancedReports\Api\SnapshotRepositoryInterface;
use Sydor\AdvancedReports\Model\ResourceModel\Snapshot as SnapshotResource;
use Sydor\AdvancedReports\Model\ResourceModel\Snapshot\CollectionFactory;

class SnapshotRepository implements SnapshotRepositoryInterface
{
    public function __construct(
        private readonly SnapshotResource $resource,
        private readonly SnapshotFactory $snapshotFactory,
        private readonly CollectionFactory $collectionFactory,
        private readonly SnapshotSearchResultsInterfaceFactory $searchResultsFactory,
        private readonly CollectionProcessorInterface $collectionProcessor
    ) {
    }

    public function save(SnapshotInterface $snapshot): SnapshotInterface
    {
        try {
            $this->resource->save($this->asModel($snapshot));
        } catch (AlreadyExistsException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new CouldNotSaveException(__('Could not save the report snapshot: %1', $e->getMessage()), $e);
        }

        return $snapshot;
    }

    public function getById(int $snapshotId): SnapshotInterface
    {
        $snapshot = $this->snapshotFactory->create();
        $this->resource->load($snapshot, $snapshotId);
        if (!$snapshot->getId()) {
            throw new NoSuchEntityException(__('Report snapshot with ID "%1" does not exist.', $snapshotId));
        }

        return $snapshot;
    }

    public function getByIdentity(
        string $reportType,
        string $periodFrom,
        string $periodTo,
        string $filterHash
    ): SnapshotInterface {
        $snapshotId = $this->resource->getIdByIdentity($reportType, $periodFrom, $periodTo, $filterHash);
        if ($snapshotId === null) {
            throw new NoSuchEntityException(__('No report snapshot for these parameters.'));
        }

        return $this->getById($snapshotId);
    }

    public function getList(SearchCriteriaInterface $searchCriteria): SnapshotSearchResultsInterface
    {
        $collection = $this->collectionFactory->create();
        $this->collectionProcessor->process($searchCriteria, $collection);

        $searchResults = $this->searchResultsFactory->create();
        $searchResults->setSearchCriteria($searchCriteria);
        $searchResults->setItems($collection->getItems());
        $searchResults->setTotalCount($collection->getSize());

        return $searchResults;
    }

    public function delete(SnapshotInterface $snapshot): bool
    {
        try {
            $this->resource->delete($this->asModel($snapshot));
        } catch (\Exception $e) {
            throw new CouldNotDeleteException(__('Could not delete the report snapshot: %1', $e->getMessage()), $e);
        }

        return true;
    }

    public function deleteById(int $snapshotId): bool
    {
        return $this->delete($this->getById($snapshotId));
    }

    private function asModel(SnapshotInterface $snapshot): Snapshot
    {
        if (!$snapshot instanceof Snapshot) {
            throw new \InvalidArgumentException('Only ' . Snapshot::class . ' instances can be persisted.');
        }

        return $snapshot;
    }
}
