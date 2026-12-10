<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Test\Integration\Console\Command;

use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Sydor\AdvancedReports\Console\Command\AggregateCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

#[DbIsolation(true)]
class AggregateCommandTest extends TestCase
{
    private CommandTester $tester;

    protected function setUp(): void
    {
        $this->tester = new CommandTester(Bootstrap::getObjectManager()->create(AggregateCommand::class));
    }

    public function testRejectsInvalidDay(): void
    {
        $this->assertSame(Command::INVALID, $this->tester->execute(['--from' => '2026-13-01']));
    }

    public function testRejectsFullRebuildCombinedWithRange(): void
    {
        $this->assertSame(Command::INVALID, $this->tester->execute(['--full' => true, '--from' => '2026-01-01']));
    }

    public function testRunsIncrementalRefresh(): void
    {
        $this->assertSame(Command::SUCCESS, $this->tester->execute([]));
        $this->assertStringContainsString('completed', $this->tester->getDisplay());
        $this->assertStringContainsString('sales_daily', $this->tester->getDisplay());
    }

    public function testReportsFullRebuild(): void
    {
        $this->assertSame(Command::SUCCESS, $this->tester->execute(['--full' => true]));
        $this->assertStringContainsString('Full rebuild completed', $this->tester->getDisplay());
        $this->assertStringContainsString('product_daily', $this->tester->getDisplay());
    }
}
