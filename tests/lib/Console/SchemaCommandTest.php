<?php

namespace Test\ICanBoogie\Binding\ActiveRecord\Console;

use ICanBoogie\ActiveRecord\Config;
use ICanBoogie\ActiveRecord\ConfigBuilder;
use ICanBoogie\ActiveRecord\ConnectionRegistry;
use ICanBoogie\ActiveRecord\ModelInstaller;
use ICanBoogie\ActiveRecord\ModelRegistry;
use ICanBoogie\ActiveRecord\SchemaBuilder;
use ICanBoogie\Binding\ActiveRecord\Console\SchemaCommand;
use ICanBoogie\Console\Test\CommandTestCase;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Test\ICanBoogie\Binding\ActiveRecord\Acme\Article;
use Test\ICanBoogie\Binding\ActiveRecord\Acme\Node;
use Test\ICanBoogie\Binding\ActiveRecord\Acme\SampleRecord;

final class SchemaCommandTest extends TestCase
{
    private ModelInstaller $installer;
    private CommandTester $tester;

    protected function setUp(): void
    {
        $config = new ConfigBuilder()
            ->add_connection(Config::DEFAULT_CONNECTION_ID, 'sqlite::memory:')
            ->add_record(Article::class)
            ->add_record(Node::class)
            ->add_record(
                record_class: SampleRecord::class,
                schema_builder: fn(SchemaBuilder $schema) => $schema
                    ->add_serial('id')
                    ->add_character('email', default: '<info>nobody</info>'),
            )
            ->build();

        $models = new ModelRegistry(new ConnectionRegistry($config->connections), $config->models);
        $this->installer = new ModelInstaller($models);
        $this->tester = new CommandTester(new SchemaCommand($this->installer));

        parent::setUp();
    }

    /**
     * The command is registered, and the container provides its dependencies.
     */
    public function test_the_container_provides_the_command(): void
    {
        $tester = CommandTestCase::getTester('db:schema', SchemaCommand::class);

        $actual = $tester->execute([]);

        $this->assertSame(Command::SUCCESS, $actual);
        $this->assertStringContainsString('CREATE TABLE', $tester->getDisplay());
    }

    public function test_prints_the_statements_in_install_order_without_executing_them(): void
    {
        $expected = $this->installer->render_create_tables();

        $actual = $this->tester->execute([]);

        $this->assertSame(Command::SUCCESS, $actual);
        // The parent comes before the model extending it, although it was added after.
        $this->assertSame(
            $expected[Node::class] . "\n\n" . $expected[Article::class] . "\n\n" . $expected[SampleRecord::class]
                . "\n",
            $this->tester->getDisplay(true),
        );
        $this->assertNotContains(true, $this->installer->is_installed());
    }

    public function test_prints_the_statements_of_a_record(): void
    {
        $expected = $this->installer->render_create_tables()[Article::class] . "\n";

        $this->tester->execute([ 'record' => Article::class ]);
        $actual = $this->tester->getDisplay(true);

        $this->assertSame($expected, $actual);
    }

    public function test_does_not_format_the_statements(): void
    {
        $this->tester->execute([ 'record' => SampleRecord::class ]);
        $actual = $this->tester->getDisplay();

        $this->assertStringContainsString("DEFAULT '<info>nobody</info>'", $actual);
    }

    public function test_fails_with_an_unknown_record(): void
    {
        $actual = $this->tester->execute([ 'record' => 'Acme\Unknown' ], [ 'capture_stderr_separately' => true ]);

        $this->assertSame(Command::FAILURE, $actual);
        $this->assertSame('', $this->tester->getDisplay());
        $this->assertStringContainsString('Acme\Unknown', $this->tester->getErrorOutput());
    }
}
