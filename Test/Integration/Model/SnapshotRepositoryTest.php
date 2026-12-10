<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Model;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Api\Data\SnapshotInterface;
use Sydor\AdvancedReports\Api\Data\SnapshotInterfaceFactory;
use Sydor\AdvancedReports\Api\SnapshotRepositoryInterface;

#[DbIsolation(true)]
class SnapshotRepositoryTest extends TestCase
{
    private SnapshotRepositoryInterface $repository;

    protected function setUp(): void
    {
        $this->repository = Bootstrap::getObjectManager()->get(SnapshotRepositoryInterface::class);
    }

    public function testSavesAndLoadsSnapshot(): void
    {
        $saved = $this->repository->save($this->newSnapshot('hash-a'));

        $loaded = $this->repository->getById((int)$saved->getSnapshotId());

        $this->assertSame('sales_overview', $loaded->getReportType());
        $this->assertSame('2026-03-01', $loaded->getPeriodFrom());
        $this->assertNull($loaded->getStoreId());
        $this->assertSame(
            $saved->getSnapshotId(),
            $this->repository->getByIdentity('sales_overview', '2026-03-01', '2026-03-31', 'hash-a')->getSnapshotId()
        );
    }

    public function testRejectsDuplicateIdentity(): void
    {
        $this->repository->save($this->newSnapshot('hash-b'));

        $this->expectException(AlreadyExistsException::class);
        $this->repository->save($this->newSnapshot('hash-b'));
    }

    public function testUnknownSnapshotThrowsNoSuchEntity(): void
    {
        $this->expectException(NoSuchEntityException::class);

        $this->repository->getById(999999999);
    }

    public function testListsAndDeletesSnapshots(): void
    {
        $saved = $this->repository->save($this->newSnapshot('hash-c'));
        $criteria = Bootstrap::getObjectManager()->create(SearchCriteriaBuilder::class)
            ->addFilter(SnapshotInterface::FILTER_HASH, 'hash-c')
            ->create();

        $this->assertSame(1, $this->repository->getList($criteria)->getTotalCount());

        $this->repository->deleteById((int)$saved->getSnapshotId());
        $this->assertSame(0, $this->repository->getList($criteria)->getTotalCount());
    }

    private function newSnapshot(string $filterHash): SnapshotInterface
    {
        return Bootstrap::getObjectManager()->get(SnapshotInterfaceFactory::class)->create()
            ->setReportType('sales_overview')
            ->setPeriodFrom('2026-03-01')
            ->setPeriodTo('2026-03-31')
            ->setGranularity('day')
            ->setFilters('{}')
            ->setFilterHash($filterHash)
            ->setStatus('complete')
            ->setSource('manual');
    }
}
