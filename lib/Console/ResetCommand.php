<?php

namespace ICanBoogie\Binding\ActiveRecord\Console;

use ICanBoogie\ActiveRecord\ConnectionIterator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

/**
 * Drops all tables on the configured connections (respecting each connection's table name prefix),
 * then installs the models again.
 */
#[AsCommand('db:reset', "Drop all tables then install the models, which deletes their data")]
final class ResetCommand extends Command
{
    public function __construct(
        private readonly ConnectionIterator $connections,
        private readonly InstallCommand $install,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('force', 'f', InputOption::VALUE_NONE, "Do not ask for confirmation");
    }

    /**
     * @throws Throwable if dropping tables or installing a model fails.
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // Not interactive, `confirm()` answers with its default: refusing, unless forced.
        $confirmed = $input->getOption('force')
            || $io->confirm("This deletes the data of all the models, continue?", false);

        if (!$confirmed) {
            $io->error("Aborted, use --force to reset without confirmation.");

            return Command::FAILURE;
        }

        foreach ($this->connections->connection_iterator() as $accessor) {
            $accessor->get()->drop_all_tables();
        }

        return $this->install->run(new ArrayInput([]), $output);
    }
}
