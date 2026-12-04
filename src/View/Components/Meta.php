<?php

namespace Rozakkia\Seo\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use Rozakkia\Seo\Support\Alternates;

/**
 * Renders title, description, canonical, robots, Open Graph, Twitter tags and
 * JSON-LD. Each value comes from its prop, then the Seo state, then config('seo.*').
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
        $default = $this->localized(config('seo.title')) ?: config('app.name');
        $page = $this->valueFor('title', null);
        $image = $this->valueFor('image', $this->localized(config('seo.image')));
        $query = $this->keptQuery();

        if (config('seo.noindex_non_production') && ! app()->isProduction()) {
            $robots = 'noindex, nofollow';
        } else {
            $robots = $this->valueFor('robots', config('seo.robots'));

            // A missing translation always wins over a robots prop or Seo::robots().
            if (app('seo')->isUntranslated()) {
                $robots = $this->withNoindex($robots);
            }
        }

        $route = request()->route();
        $urls = app('seo')->getAlternates();
        $alternates = $urls !== null
            ? Alternates::fromUrls(array_map(fn (string $url): string => $this->absolute($url), $urls))
            : ($route instanceof Route ? Alternates::forRoute($route, $route->parameters()) : []);
        $alternates = array_map(fn (string $url): string => $this->withQuery($url, $query), $alternates);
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
            'metaDescription' => $this->valueFor('description', $this->localized(config('seo.description'))),
            'metaImage' => $image ? $this->absolute($image) : null,
            'canonicalUrl' => $this->absolute($this->valueFor('canonical', null) ?: $this->withQuery(url()->current(), $query)),
            'metaRobots' => $robots,
            'ogType' => $this->valueFor('type', 'website'),
            'siteName' => config('app.name'),
            'ogLocale' => $ogLocale,
            'twitterSite' => config('seo.twitter_site'),
            'jsonLd' => $this->jsonLd(),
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

    /**
     * A config value given per locale (['en' => ..., 'id' => ...]) resolves to the
     * active locale's text, or null when it has none: no text in another language.
     */
    protected function localized(mixed $value): mixed
    {
        return is_array($value) ? ($value[app()->getLocale()] ?? null) : $value;
    }

    /**
     * Query parameters of the current request listed in seo.canonical_query, in
     * config order; a parameter equal to its listed value (page 1) is left out.
     *
     * @return array<string, string>
     */
    protected function keptQuery(): array
    {
        $query = [];

        foreach ((array) config('seo.canonical_query', []) as $name => $omitted) {
            $value = request()->query((string) $name);

            if (is_string($value) && $value !== '' && $value !== (string) $omitted) {
                $query[$name] = $value;
            }
        }

        return $query;
    }

    /**
     * @param  array<string, string>  $query
     */
    protected function withQuery(string $url, array $query): string
    {
        return $query === [] ? $url : $url.(str_contains($url, '?') ? '&' : '?').http_build_query($query);
    }

    /**
     * Turn robots into noindex, keeping the other directives (follow by default).
     */
    protected function withNoindex(?string $robots): string
    {
        $directives = collect(explode(',', (string) $robots))
            ->map(fn (string $directive): string => strtolower(trim($directive)) === 'none' ? 'nofollow' : trim($directive))
            ->reject(fn (string $directive): bool => in_array(strtolower($directive), ['', 'index', 'noindex', 'all'], true));

        if (! $directives->contains(fn (string $directive): bool => in_array(strtolower($directive), ['follow', 'nofollow'], true))) {
            $directives->prepend('follow');
        }

        return $directives->prepend('noindex')->implode(', ');
    }

    /**
     * The Seo schema nodes as one JSON-LD document, safe inside <script>.
     */
    protected function jsonLd(): ?string
    {
        $nodes = app('seo')->getSchema();

        if ($nodes === []) {
            return null;
        }

        return json_encode(
            ['@context' => 'https://schema.org', '@graph' => $nodes],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
        );
    }

    protected function absolute(string $url): string
    {
        return Str::startsWith($url, ['http://', 'https://']) ? $url : url($url);
    }
}
