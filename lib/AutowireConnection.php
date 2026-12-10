<?php

namespace ICanBoogie\Binding\ActiveRecord;

use Attribute;
use ICanBoogie\ActiveRecord\Config;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Autowires a connection by its identifier.
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
class AutowireConnection extends Autowire
{
    public const string SERVICE_PREFIX = 'active_record.connection.';

    /**
     * @param non-empty-string $id
     */
    public static function format_service_id(string $id): string
    {
        return self::SERVICE_PREFIX . $id;
    }

    /**
     * @param non-empty-string $id
     */
    public function __construct(
        public readonly string $id = Config::DEFAULT_CONNECTION_ID,
    ) {
        parent::__construct(
            service: self::format_service_id($id)
        );
    }
}
