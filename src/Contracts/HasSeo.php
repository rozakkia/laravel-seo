<?php

namespace Rozakkia\Seo\Contracts;

/**
 * A model that can fill the page meta tags through Seo::for().
 */
interface HasSeo
{
    public function seoTitle(): ?string;

    public function seoDescription(): ?string;

    public function seoImage(): ?string;
}
