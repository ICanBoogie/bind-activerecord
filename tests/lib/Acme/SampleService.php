<?php

namespace Test\ICanBoogie\Binding\ActiveRecord\Acme;

use ICanBoogie\ActiveRecord\Connection;
use ICanBoogie\ActiveRecord\Model;
use ICanBoogie\Binding\ActiveRecord\AutowireConnection;
use ICanBoogie\Binding\ActiveRecord\Record;

final class SampleService
{
    /**
     * @param Model<Article> $model
     */
    public function __construct(
        #[Record(Article::class)] public readonly Model $model,
        public readonly Connection $connection,
        #[AutowireConnection('cache')] public readonly Connection $cache_connection,
    ) {
    }
}
