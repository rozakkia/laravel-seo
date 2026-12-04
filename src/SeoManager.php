<?php

namespace Rozakkia\Seo;

use Rozakkia\Seo\Contracts\HasSeo;
use Rozakkia\Seo\Contracts\HasStructuredData;
use Rozakkia\Seo\Contracts\LocalizedSitemapable;

/**
 * Meta values set during the current request; read by the meta component
 * after its props and before config('seo.*').
 */
class SeoManager
{
    /**
     * @var array<string, string|null>
     */
    protected array $values = [];

    /**
     * @var array<string, string>|null
     */
    protected ?array $alternates = null;

    /**
     * Whether the page has no version in the active locale (set by for()).
     */
    protected bool $untranslated = false;

    /**
     * schema.org nodes rendered as one JSON-LD @graph.
     *
     * @var array<int, array<string, mixed>>
     */
    protected array $schema = [];

    public function title(?string $title): static
    {
        return $this->put('title', $title);
    }

    public function description(?string $description): static
    {
        return $this->put('description', $description);
    }

    public function image(?string $image): static
    {
        return $this->put('image', $image);
    }

    public function canonical(?string $canonical): static
    {
        return $this->put('canonical', $canonical);
    }

    public function robots(?string $robots): static
    {
        return $this->put('robots', $robots);
    }

    public function type(string $type): static
    {
        return $this->put('type', $type);
    }

    /**
     * Fill title, description and image from a HasSeo model (null values are
     * skipped), hreflang alternates from a LocalizedSitemapable one, and JSON-LD
     * nodes from a HasStructuredData one. A page missing in the active locale is
     * marked noindex, whatever robots value is set.
     */
    public function for(HasSeo|LocalizedSitemapable|HasStructuredData $model): static
    {
        if ($model instanceof HasSeo) {
            foreach (['title' => $model->seoTitle(), 'description' => $model->seoDescription(), 'image' => $model->seoImage()] as $key => $value) {
                if ($value !== null) {
                    $this->put($key, $value);
                }
            }
        }

        if ($model instanceof LocalizedSitemapable) {
            $urls = $model->sitemapUrls();
            $this->alternates($urls);

            $codes = array_map(fn (string $code): string => str_replace('_', '-', $code), array_keys($urls));

            $this->untranslated = ! in_array(str_replace('_', '-', app()->getLocale()), $codes, true);
        }

        if ($model instanceof HasStructuredData) {
            $data = $model->structuredData();

            foreach (array_is_list($data) ? $data : [$data] as $node) {
                $this->schema($node);
            }
        }

        return $this;
    }

    public function isUntranslated(): bool
    {
        return $this->untranslated;
    }

    /**
     * Add a schema.org node (without "@context"); null values are dropped.
     *
     * @param  array<string, mixed>  $node
     */
    public function schema(array $node): static
    {
        $this->schema[] = array_filter($node, fn (mixed $value): bool => $value !== null);

        return $this;
    }

    /**
     * Add a BreadcrumbList node. Items are in order, the current page last;
     * an item without a URL (usually the current page) is listed without one.
     *
     * @param  array<int, array{name: string, url?: string|null}>  $items
     */
    public function breadcrumbs(array $items): static
    {
        $elements = [];

        foreach (array_values($items) as $index => $item) {
            $url = $item['url'] ?? null;

            $elements[] = array_filter([
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => blank($url) ? null : url($url),
            ], fn (mixed $value): bool => $value !== null);
        }

        return $elements === [] ? $this : $this->schema(['@type' => 'BreadcrumbList', 'itemListElement' => $elements]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getSchema(): array
    {
        return $this->schema;
    }

    /**
     * Language versions of the current page, locale => URL, rendered as hreflang.
     *
     * @param  array<string, string>  $urls
     */
    public function alternates(array $urls): static
    {
        $this->alternates = $urls;

        return $this;
    }

    /**
     * @return array<string, string>|null
     */
    public function getAlternates(): ?array
    {
        return $this->alternates;
    }

    public function get(string $key): mixed
    {
        return $this->values[$key] ?? null;
    }

    protected function put(string $key, ?string $value): static
    {
        $this->values[$key] = $value;

        return $this;
    }
}
