<?php

namespace Rozakkia\Seo\Tests;

/**
 * Boots the package with the sitemap route turned off.
 */
abstract class DisabledSitemapTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('seo.sitemap.enabled', false);
    }
}
