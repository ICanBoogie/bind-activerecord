<?php

namespace ICanBoogie\Binding\ActiveRecord;

use ICanBoogie\ActiveRecord\Config;
use ICanBoogie\ActiveRecord\Connection;
use ICanBoogie\ActiveRecord\ConnectionProvider;
use ICanBoogie\ActiveRecord\ModelProvider;
use ICanBoogie\Application;
use ICanBoogie\Binding\SymfonyDependencyInjection\ExtensionWithFactory;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\DependencyInjection\Reference;

/**
 * @codeCoverageIgnore
 */
final class ContainerExtension extends Extension implements ExtensionWithFactory
{
    public static function from(Application $app): ExtensionInterface
    {
        return new self(
            $app->configs->config_for_class(Config::class)
        );
    }

    private function __construct(
        private readonly Config $config
    ) {
    }

    /**
     * @param array<string, mixed> $configs
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $this->register_connections($container);
        $this->register_models($container);
    }

    /**
     * Creates an `active_record.connection.$id` definition for each configured connection,
     * and aliases {@see Connection} to the default connection when configured.
     */
    private function register_connections(ContainerBuilder $container): void
    {
        foreach ($this->config->connections as $id => $connection) {
            $definition = new Definition(Connection::class)
                ->setFactory([ new Reference(ConnectionProvider::class), 'connection_for_id' ])
                ->setArguments([ $id ])
                ->setPublic(true);

            $container->setDefinition(AutowireConnection::format_service_id($id), $definition);
        }

        if (isset($this->config->connections[Config::DEFAULT_CONNECTION_ID])) {
            $container->setAlias(
                Connection::class,
                AutowireConnection::format_service_id(Config::DEFAULT_CONNECTION_ID),
            );
        }
    }

    /**
     * Creates an `active_record.model.$id` definition for each configured model.
     */
    private function register_models(ContainerBuilder $container): void
    {
        foreach ($this->config->models as $definition) {
            $activerecord_class = $definition->activerecord_class;

            $d = new Definition($definition->model_class)
                ->setFactory([ new Reference(ModelProvider::class), 'model_for_record' ])
                ->setArguments([ $activerecord_class ])
                ->setPublic(true);

            $container->setDefinition(AutowireModel::format_service_id($activerecord_class), $d);
        }
    }
}
