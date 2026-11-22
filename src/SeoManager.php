<?php

namespace Rozakkia\Seo;

use Rozakkia\Seo\Contracts\HasSeo;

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
     * Fill title, description and image from a model, skipping its null values.
     */
    public function for(HasSeo $model): static
    {
        foreach (['title' => $model->seoTitle(), 'description' => $model->seoDescription(), 'image' => $model->seoImage()] as $key => $value) {
            if ($value !== null) {
                $this->put($key, $value);
            }
        }

        return $this;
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
