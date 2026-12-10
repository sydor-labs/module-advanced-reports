<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\ResourceModel\Snapshot;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Sydor\AdvancedReports\Model\ResourceModel\Snapshot as SnapshotResource;
use Sydor\AdvancedReports\Model\Snapshot;

class Collection extends AbstractCollection
{
    #[\Override]
    protected function _construct(): void
    {
        $this->_init(Snapshot::class, SnapshotResource::class);
    }
}
