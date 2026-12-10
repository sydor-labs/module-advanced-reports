<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model;

use Magento\Framework\Api\SearchResults;
use Sydor\AdvancedReports\Api\Data\SnapshotSearchResultsInterface;

/**
 * Typed search results: the generic SearchResults preference cannot satisfy the repository's return type.
 */
class SnapshotSearchResults extends SearchResults implements SnapshotSearchResultsInterface
{
}
