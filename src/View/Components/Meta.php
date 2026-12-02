<?php

namespace Rozakkia\Seo\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use Rozakkia\Seo\Support\Alternates;

/**
 * Renders title, description, canonical, robots, Open Graph and Twitter tags.
 * Each value comes from its prop, then the Seo state, then config('seo.*').
 */
class Meta extends Component
{
    public function __construct(
        public ?string $title = null,
        public ?string $description = null,
        public ?string $image = null,
        public ?string $canonical = null,
        public ?string $robots = null,
        public ?string $type = null,
    ) {}

    public function render(): View
    {
        $default = config('seo.title') ?: config('app.name');
        $page = $this->valueFor('title', null);
        $image = $this->valueFor('image', config('seo.image'));

        $robots = config('seo.noindex_non_production') && ! app()->isProduction()
            ? 'noindex, nofollow'
            : $this->valueFor('robots', config('seo.robots'));

        $route = request()->route();
        $urls = app('seo')->getAlternates();
        $alternates = $urls !== null
            ? Alternates::fromUrls($urls)
            : ($route instanceof Route ? Alternates::forRoute($route, $route->parameters()) : []);
        $ogLocale = str_replace('-', '_', app()->getLocale());

        return view('seo::meta', [
            'alternates' => $alternates,
            'ogLocaleAlternates' => collect(array_keys($alternates))
                ->reject(fn (string $code): bool => $code === 'x-default')
                ->map(fn (string $code): string => str_replace('-', '_', $code))
                ->reject(fn (string $code): bool => $code === $ogLocale)
                ->values()
                ->all(),
            'documentTitle' => $page && $page !== $default ? $page.config('seo.title_separator').$default : $default,
            'ogTitle' => $page ?: $default,
            'metaDescription' => $this->valueFor('description', config('seo.description')),
            'metaImage' => $image ? $this->absolute($image) : null,
            'canonicalUrl' => $this->absolute($this->valueFor('canonical', null) ?: url()->current()),
            'metaRobots' => $robots,
            'ogType' => $this->valueFor('type', 'website'),
            'siteName' => config('app.name'),
            'ogLocale' => $ogLocale,
            'twitterSite' => config('seo.twitter_site'),
        ]);
    }

    /**
     * Prop first, then the per-request Seo state, then the given fallback.
     */
    protected function valueFor(string $key, mixed $fallback): ?string
    {
        $value = $this->{$key} ?? app('seo')->get($key) ?? $fallback;

        return blank($value) ? null : (string) $value;
    }

    protected function absolute(string $url): string
    {
        return Str::startsWith($url, ['http://', 'https://']) ? $url : url($url);
    }
}
