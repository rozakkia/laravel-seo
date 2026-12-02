<?php

namespace Rozakkia\Seo;

use Rozakkia\Seo\Contracts\HasSeo;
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
     * skipped), and hreflang alternates from a LocalizedSitemapable one. A page
     * missing in the active locale is marked "noindex, follow".
     */
    public function for(HasSeo|LocalizedSitemapable $model): static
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

            if (! in_array(str_replace('_', '-', app()->getLocale()), $codes, true)) {
                $this->robots('noindex, follow');
            }
        }

        return $this;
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
