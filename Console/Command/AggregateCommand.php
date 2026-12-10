<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Console\Command;

use DateTimeImmutable;
use Magento\Framework\Exception\LocalizedException;
use Sydor\AdvancedReports\Model\Aggregation\AggregateRefresher;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class AggregateCommand extends Command
{
    private const string OPTION_FULL = 'full';
    private const string OPTION_FROM = 'from';
    private const string OPTION_TO = 'to';

    public function __construct(
        private readonly AggregateRefresher $refresher
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this->setName('advreports:aggregate')
            ->setDescription('Update Advanced Reports aggregated sales data (incremental by default)')
            ->addOption(self::OPTION_FULL, null, InputOption::VALUE_NONE, 'Rebuild the whole history')
            ->addOption(
                self::OPTION_FROM,
                null,
                InputOption::VALUE_REQUIRED,
                'First day to rebuild, YYYY-MM-DD in store timezone'
            )
            ->addOption(
                self::OPTION_TO,
                null,
                InputOption::VALUE_REQUIRED,
                'Last day to rebuild, YYYY-MM-DD in store timezone'
            );
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $from = $this->parseDay($input->getOption(self::OPTION_FROM));
            $to = $this->parseDay($input->getOption(self::OPTION_TO));
        } catch (\InvalidArgumentException $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return Command::INVALID;
        }

        $isFull = (bool)$input->getOption(self::OPTION_FULL);
        if ($isFull && ($from !== null || $to !== null)) {
            $output->writeln('<error>--full cannot be combined with --from/--to.</error>');
            return Command::INVALID;
        }
        if ($from !== null && $to !== null && $from > $to) {
            $output->writeln('<error>--from must not be later than --to.</error>');
            return Command::INVALID;
        }

        $isRange = $from !== null || $to !== null;
        $startedAt = microtime(true);
        try {
            $completed = $isFull || $isRange ? $this->refresher->rebuild($from, $to) : $this->refresher->refresh();
        } catch (LocalizedException $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }

        if (!$completed) {
            $output->writeln('<comment>Another aggregation run is in progress, nothing was done.</comment>');
            return Command::FAILURE;
        }

        $output->writeln(sprintf(
            '<info>%s in %.1f s.</info>',
            match (true) {
                $isFull => 'Full rebuild completed',
                $isRange => sprintf('Rebuild of days %s – %s completed', $from ?? 'first order', $to ?? 'today'),
                default => 'Incremental update completed',
            },
            microtime(true) - $startedAt
        ));
        $this->renderState($output);

        return Command::SUCCESS;
    }

    private function renderState(OutputInterface $output): void
    {
        $table = new Table($output);
        $table->setHeaders(['Aggregate', 'Rows', 'Includes order changes up to (UTC)']);
        foreach ($this->refresher->getAggregates() as $code => $aggregate) {
            $table->addRow([$code, $aggregate->countRows(), $aggregate->getState()['watermark'] ?? '-']);
        }
        $table->render();
    }

    private function parseDay(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', (string)$value);
        if ($day === false || $day->format('Y-m-d') !== $value) {
            throw new \InvalidArgumentException(sprintf('Invalid day "%s", expected YYYY-MM-DD.', $value));
        }

        return $value;
    }
}
