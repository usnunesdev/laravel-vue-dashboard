<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        $database = getenv('DB_DATABASE') ?: '';
        $host = getenv('DB_HOST') ?: '';

        if (getenv('APP_ENV') !== 'testing'
            || getenv('DB_CONNECTION') !== 'pgsql'
            || ! str_ends_with($database, '_test')
            || ! in_array($host, ['127.0.0.1', 'localhost'], true)
            || getenv('DB_URL')
            || file_exists(dirname(__DIR__).'/bootstrap/cache/config.php')) {
            throw new \RuntimeException('Tests require a local PostgreSQL database ending in _test and uncached configuration.');
        }

        parent::setUp();
    }
}
