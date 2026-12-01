<?php

namespace Rozakkia\Seo\Sitemap;

use Closure;
use DateTimeInterface;
use Generator;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\RedirectController;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Rozakkia\Seo\Contracts\LocalizedSitemapable;
use Rozakkia\Seo\Contracts\Sitemapable;
use Rozakkia\Seo\Support\Alternates;
use Throwable;

/**
 * Collects sitemap URLs from manual entries, registered models and the
 * application's public routes.
 */
class SitemapManager
{
    /**
     * @var array<int, Entry>
     */
    protected array $manual = [];

    /**
     * @var array<class-string, Closure|null>
     */
    protected array $models = [];

    /**
     * @var array<int, string>
     */
    protected array $excluded = [];

    protected ?Closure $source = null;

    public function add(string $url, ?DateTimeInterface $lastmod = null, ?float $priority = null, ?string $changefreq = null): static
    {
        $this->manual[] = new Entry($url, $lastmod, $priority, $changefreq);

        return $this;
    }

    /**
     * List every row of a Sitemapable model; the cache is dropped when one is saved or deleted.
     *
     * @param  class-string  $class
     */
    public function model(string $class, ?Closure $query = null): static
    {
        if (! is_subclass_of($class, Model::class) || (! is_subclass_of($class, Sitemapable::class) && ! is_subclass_of($class, LocalizedSitemapable::class))) {
            throw new InvalidArgumentException("[{$class}] must be an Eloquent model implementing ".Sitemapable::class.' or '.LocalizedSitemapable::class.'.');
        }

        if (! array_key_exists($class, $this->models)) {
            $class::saved(fn () => $this->forget());
            $class::deleted(fn () => $this->forget());
        }

        $this->models[$class] = $query;

        return $this;
    }

    public function exclude(string ...$patterns): static
    {
        array_push($this->excluded, ...$patterns);

        return $this;
    }

    /**
     * Replace every source; the closure returns an iterable of Entry.
     */
    public function using(Closure $source): static
    {
        $this->source = $source;

        return $this;
    }

    public function forget(): void
    {
        try {
            cache()->store(config('seo.sitemap.cache.store'))->forget(config('seo.sitemap.cache.key'));
        } catch (Throwable) {
            // An unavailable cache store has nothing to forget.
        }
    }

    /**
     * Unique entries with absolute URLs, produced lazily.
     *
     * @return Generator<int, Entry>
     */
    public function entries(): Generator
    {
        $seen = [];

        foreach ($this->sources() as $entry) {
            $url = $this->absolute($entry->url);

            if (isset($seen[$url])) {
                continue;
            }

            $seen[$url] = true;

            $alternates = array_map(fn (string $alternate): string => $this->absolute($alternate), $entry->alternates);

            yield $url === $entry->url && $alternates === $entry->alternates
                ? $entry
                : new Entry($url, $entry->lastmod, $entry->priority, $entry->changefreq, $alternates);
        }
    }

    /**
     * @return iterable<int, Entry>
     */
    protected function sources(): iterable
    {
        if ($this->source) {
            yield from ($this->source)();

            return;
        }

        yield from $this->manual;

        foreach ($this->models as $class => $query) {
            $builder = $class::query();

            foreach (($query ? $query($builder) ?? $builder : $builder)->lazy() as $model) {
                $updatedAt = $model->usesTimestamps() ? $model->getAttribute($model->getUpdatedAtColumn()) : null;
                $lastmod = $updatedAt instanceof DateTimeInterface ? $updatedAt : null;

                if ($model instanceof LocalizedSitemapable) {
                    yield from $this->localized($this->withDefault($model->sitemapUrls()), $lastmod);
                } else {
                    yield new Entry($model->sitemapUrl(), $lastmod);
                }
            }
        }

        if (config('seo.sitemap.routes')) {
            foreach (app('router')->getRoutes() as $route) {
                if (! $this->listable($route)) {
                    continue;
                }

                if ($route->parameterNames() === []) {
                    yield new Entry($route->uri());
                } else {
                    yield from $this->localized(Alternates::forRoute($route));
                }
            }
        }
    }

    /**
     * One entry per language version, each carrying every version as alternates.
     *
     * @param  array<string, string>  $alternates  hreflang code => URL, may include "x-default"
     * @return iterable<int, Entry>
     */
    protected function localized(array $alternates, ?DateTimeInterface $lastmod = null): iterable
    {
        foreach ($alternates as $code => $url) {
            if ($code !== 'x-default') {
                yield new Entry($url, $lastmod, alternates: $alternates);
            }
        }
    }

    /**
     * Add "x-default" pointing at the config('locale.default') version, when present.
     *
     * @param  array<string, string>  $urls
     * @return array<string, string>
     */
    protected function withDefault(array $urls): array
    {
        // Locale codes use "_" (zh_CN); hreflang needs "-" (zh-CN).
        $urls = collect($urls)->mapWithKeys(fn (string $url, string $code): array => [str_replace('_', '-', $code) => $url])->all();
        $default = str_replace('_', '-', (string) config('locale.default'));

        return isset($urls[$default]) ? [...$urls, 'x-default' => $urls[$default]] : $urls;
    }

    /**
     * Routes without parameters, or with only {locale} when locales are configured.
     */
    protected function listable(Route $route): bool
    {
        $parameters = $route->parameterNames();

        if (! in_array('GET', $route->methods(), true)
            || ! ($parameters === [] || ($parameters === ['locale'] && config('locale.available')))
            || ltrim((string) $route->getControllerClass(), '\\') === RedirectController::class
            // laravel-locale's GET / always redirects to /{locale}.
            || $route->getName() === 'locale.root'
            || $this->excluded($route->uri())) {
            return false;
        }

        $router = app('router');
        $aliases = $router->getMiddleware() + $this->kernelAliases();
        $forbidden = [];

        foreach (config('seo.sitemap.exclude_middleware', []) as $name) {
            $forbidden[$name] = true;
            $forbidden[$aliases[$name] ?? $name] = true;
        }

        $declared = $route->gatherMiddleware();
        $required = config('seo.sitemap.only_middleware', []);

        if ($required !== [] && array_intersect($required, $declared) === []) {
            return false;
        }

        foreach ([...$declared, ...$router->gatherRouteMiddleware($route)] as $middleware) {
            if (is_string($middleware) && isset($forbidden[Str::before($middleware, ':')])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Exclude patterns match the URI, and for {locale}/... routes also the URI
     * without that prefix, so "admin*" leaves out "{locale}/admin" too.
     */
    protected function excluded(string $uri): bool
    {
        $patterns = [...config('seo.sitemap.exclude', []), ...$this->excluded];

        return Str::is($patterns, $uri) || (str_starts_with($uri, '{locale}/') && Str::is($patterns, Str::after($uri, '{locale}/')));
    }

    /**
     * The HTTP kernel only copies its aliases to the router when it handles a
     * request, so read them from the kernel too (e.g. when building from a command).
     *
     * @return array<string, string>
     */
    protected function kernelAliases(): array
    {
        $kernel = app(Kernel::class);

        return method_exists($kernel, 'getMiddlewareAliases') ? $kernel->getMiddlewareAliases() : [];
    }

    /**
     * Built from app.url, never the request host: the result is cached and
     * served to everyone, so a spoofed Host header must not end up in it.
     */
    public function absolute(string $url): string
    {
        if (Str::startsWith($url, ['http://', 'https://'])) {
            return $url;
        }

        $path = trim($url, '/');

        return rtrim((string) config('app.url'), '/').($path === '' ? '' : '/'.$path);
    }
}
