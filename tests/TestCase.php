<?php

namespace Rozakkia\Seo\Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use Rozakkia\Seo\SeoServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            SeoServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('cache.default', 'array');
        $app['config']->set('seo.noindex_non_production', false);
    }
}
