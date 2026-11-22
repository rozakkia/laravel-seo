<?php

namespace Rozakkia\Seo\Facades;

use Closure;
use DateTimeInterface;
use Generator;
use Illuminate\Support\Facades\Facade;
use Rozakkia\Seo\Sitemap\SitemapManager;

/**
 * @method static SitemapManager add(string $url, ?DateTimeInterface $lastmod = null, ?float $priority = null, ?string $changefreq = null)
 * @method static SitemapManager model(string $class, ?Closure $query = null)
 * @method static SitemapManager exclude(string ...$patterns)
 * @method static SitemapManager using(Closure $source)
 * @method static void forget()
 * @method static Generator entries()
 *
 * @see SitemapManager
 */
class Sitemap extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'sitemap';
    }
}
