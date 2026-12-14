<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $config = $app->make('config');

        if ($config->get('database.default') !== 'sqlite'
            || $config->get('database.connections.sqlite.database') !== ':memory:'
            || ! in_array($config->get('database.connections.sqlite.url'), [null, ''], true)) {
            throw new RuntimeException('Tests require an isolated in-memory SQLite database. Clear cached configuration.');
        }

        return $app;
    }
}
