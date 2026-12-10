<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Api\Data;

use Magento\Framework\Api\SearchResultsInterface;

/**
 * @api
 */
interface SnapshotSearchResultsInterface extends SearchResultsInterface
{
    /**
     * @return \Sydor\AdvancedReports\Api\Data\SnapshotInterface[]
     */
    public function getItems();

    /**
     * @param \Sydor\AdvancedReports\Api\Data\SnapshotInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}
