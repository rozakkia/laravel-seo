<?php

namespace Rozakkia\Seo\Contracts;

/**
 * A model listed in the sitemap through Sitemap::model().
 */
interface Sitemapable
{
    /**
     * Absolute URL or path of the model's public page.
     */
    public function sitemapUrl(): string;
}
