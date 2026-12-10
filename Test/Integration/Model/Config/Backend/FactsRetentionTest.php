<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Model\Config\Backend;

use Magento\Framework\Exception\LocalizedException;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Model\Config\Backend\FactsRetention;

class FactsRetentionTest extends TestCase
{
    #[Config('sydor_advreports/report/max_range_days', 100)]
    #[DataProvider('validValueProvider')]
    public function testAcceptsForeverOrAtLeastTwoReportPeriods(string $value): void
    {
        $this->backend($value)->beforeSave();

        $this->addToAssertionCount(1);
    }

    /**
     * @return array<string, string[]>
     */
    public static function validValueProvider(): array
    {
        return ['forever' => ['0'], 'exactly two periods' => ['200'], 'longer' => ['1000']];
    }

    #[Config('sydor_advreports/report/max_range_days', 100)]
    public function testRejectsShorterThanTwoReportPeriods(): void
    {
        $this->expectException(LocalizedException::class);

        $this->backend('150')->beforeSave();
    }

    private function backend(string $value): FactsRetention
    {
        return Bootstrap::getObjectManager()->create(FactsRetention::class)
            ->setPath('sydor_advreports/retention/facts_days')
            ->setValue($value);
    }
}
