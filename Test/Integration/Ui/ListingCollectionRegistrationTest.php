<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Ui;

use Magento\Framework\View\Element\UiComponent\DataProvider\CollectionFactory;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Model\ResourceModel\Snapshot\Grid\Collection;

/**
 * Registering the grid collection in an area-specific di.xml replaces the global list and breaks core listings.
 */
#[AppArea('adminhtml')]
class ListingCollectionRegistrationTest extends TestCase
{
    public function testSnapshotListingAndCoreListingsAreBothRegistered(): void
    {
        $factory = Bootstrap::getObjectManager()->create(CollectionFactory::class);

        $this->assertInstanceOf(
            Collection::class,
            $factory->getReport('sydor_advreports_snapshot_listing_data_source')
        );
        $this->assertNotNull($factory->getReport('cms_block_listing_data_source'));
    }

    public function testListingCollectionSkipsJsonPayloadColumns(): void
    {
        $collection = Bootstrap::getObjectManager()->create(CollectionFactory::class)
            ->getReport('sydor_advreports_snapshot_listing_data_source');

        $columns = (string)$collection->getSelect();
        $this->assertStringNotContainsString('report_data', $columns);
        $this->assertStringContainsString('revenue', $columns);
    }
}
