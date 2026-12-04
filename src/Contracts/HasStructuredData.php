<?php

namespace Rozakkia\Seo\Contracts;

/**
 * A model that adds schema.org nodes (Product, Article, ...) to the page's
 * JSON-LD through Seo::for().
 */
interface HasStructuredData
{
    /**
     * One node, or a list of nodes, without "@context".
     *
     * @return array<string, mixed>|array<int, array<string, mixed>>
     */
    public function structuredData(): array;
}
