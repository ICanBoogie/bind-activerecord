<?php

namespace ICanBoogie\Binding\ActiveRecord\Console;

use ICanBoogie\ActiveRecord\ModelInstaller;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

use function implode;

/**
 * Prints the SQL that creates the tables of the models, in install order. Nothing is executed.
 */
#[AsCommand('db:schema', "Print the SQL that creates the tables of the models")]
final class SchemaCommand extends Command
{
    public function __construct(
        private readonly ModelInstaller $installer,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('record', InputArgument::OPTIONAL, "Only print the SQL of this record class");
    }

    /**
     * @throws Throwable if a model cannot be instantiated.
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $statements = $this->installer->render_create_tables();
        /** @var string|null $record */
        $record = $input->getArgument('record');

        if ($record !== null) {
            if (!isset($statements[$record])) {
                // The error must not end up in the SQL when the output is redirected.
                new SymfonyStyle($input, $output)->getErrorStyle()->error("There is no model for `$record`.");

                return Command::FAILURE;
            }

            $statements = [ $statements[$record] ];
        }

        // Raw, so that SQL such as a default value of `<info>` is not interpreted as formatting.
        $output->writeln(implode("\n\n", $statements), OutputInterface::OUTPUT_RAW);

        return Command::SUCCESS;
    }
}
