<?php

namespace Rozakkia\Seo\Sitemap;

use DateTimeInterface;

/**
 * One <url> of the sitemap.
 */
final readonly class Entry
{
    public function __construct(
        public string $url,
        public ?DateTimeInterface $lastmod = null,
        public ?float $priority = null,
        public ?string $changefreq = null,
        /** @var array<string, string> hreflang code => URL of each language version */
        public array $alternates = [],
    ) {}
}
