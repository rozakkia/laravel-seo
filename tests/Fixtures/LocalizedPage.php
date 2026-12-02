<?php

namespace Rozakkia\Seo\Tests\Fixtures;

use Rozakkia\Seo\Contracts\LocalizedSitemapable;

class LocalizedPage implements LocalizedSitemapable
{
    /**
     * @param  array<string, string>  $urls
     */
    public function __construct(public array $urls = []) {}

    public function sitemapUrls(): array
    {
        return $this->urls;
    }
}
