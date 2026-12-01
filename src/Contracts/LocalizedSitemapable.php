<?php

namespace Rozakkia\Seo\Contracts;

/**
 * A model with one public page per language, listed in the sitemap through
 * Sitemap::model() with hreflang alternates.
 */
interface LocalizedSitemapable
{
    /**
     * Absolute URL or path of the model's page, keyed by locale code.
     *
     * @return array<string, string>
     */
    public function sitemapUrls(): array;
}
