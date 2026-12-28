<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        if ($app->configurationIsCached()
            || $app['config']->get('database.default') !== 'mysql'
            || $app['config']->get('database.connections.mysql.database') !== 'goosedale_event_testing') {
            throw new \RuntimeException('Tests require uncached config and the dedicated goosedale_event_testing MySQL database.');
        }

        return $app;
    }
}
