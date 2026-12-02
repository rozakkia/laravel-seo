# laravel-seo

Ready-made meta tags and an automatic, customizable sitemap for Laravel. Depends on `illuminate/*` only.

The package never adds tags to a page by itself: meta appears only where you place the component. The one thing it registers on its own is `GET /sitemap.xml`, which you can turn off.

## Installation

```bash
composer require rozakkia/laravel-seo
php artisan vendor:publish --tag=seo-config   # optional
```

Set `APP_URL` correctly: canonical, `og:url`, `og:image` and sitemap URLs are absolute and built from it.

## Config (`config/seo.php`)

| Key | Default | |
|---|---|---|
| `title` | `null` | Default title; `null` uses `app.name` |
| `title_separator` | `' - '` | `"News - Campus"` |
| `description` | `null` | Meta, Open Graph and Twitter description |
| `image` | `null` | Share image URL or path, made absolute |
| `twitter_site` | `null` | e.g. `'@campus'` |
| `robots` | `'index, follow'` | |
| `noindex_non_production` | `true` | Outside production, robots becomes `noindex, nofollow` |
| `sitemap.*` | | See [Sitemap](#sitemap) |

Values are read from `config()` at render time, so anything that changes config at runtime applies immediately.

## Meta tags

Place the component in the `<head>` of your public layout. It renders the `<title>` too:

```blade
<head>
    <x-seo::meta :title="$title ?? null" />
</head>
```

Each value comes from the prop first, then the `Seo` facade, then config. Empty values are not rendered.

Props: `title`, `description`, `image`, `canonical` (defaults to the current URL without its query string), `robots`, `type` (default `website`).

### From a controller or Livewire component

```php
use Rozakkia\Seo\Facades\Seo;

Seo::title($post->title)->description($post->excerpt)->image($post->cover_url);
```

Or let the model provide them:

```php
use Rozakkia\Seo\Contracts\HasSeo;

class Post extends Model implements HasSeo
{
    public function seoTitle(): ?string { return $this->title; }
    public function seoDescription(): ?string { return $this->excerpt; }
    public function seoImage(): ?string { return $this->cover_url; }
}

Seo::for($post);
```

The state is scoped to the request, so it never leaks into the next one under Octane or queue workers.

## Sitemap

`GET /sitemap.xml` lists:

1. URLs added with `Sitemap::add()`,
2. rows of models registered with `Sitemap::model()`,
3. public routes, found automatically.

Duplicates are listed once, first source wins.

A route is listed when it is GET, uses one of `sitemap.only_middleware` (`web` by default, which keeps out package asset routes), has no parameters (required, optional, or in its domain), is not a redirect, uses none of the middleware in `sitemap.exclude_middleware` (`auth`, `guest`, `signed`, `verified`, `password.confirm`, `can`, by alias, alias with parameters such as `auth:sanctum`, or class), and its URI matches none of the patterns in `sitemap.exclude` (`up`, `livewire*`, `.well-known*`, `storage*`, `sanctum*`, `sitemap*`).

Register extra sources in a service provider's `boot()`:

```php
use Rozakkia\Seo\Facades\Sitemap;

Sitemap::add('/about', lastmod: now(), priority: 0.8, changefreq: 'monthly');

// Model must implement Rozakkia\Seo\Contracts\Sitemapable (sitemapUrl(): string).
// lastmod comes from updated_at; rows are read lazily.
Sitemap::model(Post::class, fn ($query) => $query->where('published', true));

Sitemap::exclude('internal/*');

// Or replace every source:
Sitemap::using(fn () => [new \Rozakkia\Seo\Sitemap\Entry('https://example.com/')]);
```

The rendered sitemap is cached (`sitemap.cache.store`, `key`, `ttl`); saving or deleting a registered model clears it, as does `Sitemap::forget()`. An unavailable cache store serves the sitemap uncached.

Above `sitemap.per_file` URLs (50,000), `/sitemap.xml` becomes a sitemap index pointing to `/sitemap-1.xml`, `/sitemap-2.xml`, …

Turn the route off with `sitemap.enabled = false`, and the route scan with `sitemap.routes = false`.

## Multilingual pages

Routes with a `{locale}` parameter (for example from `rozakkia/laravel-locale`'s `Route::localized()`) get one language version per code in `config('locale.available')`:

- `<x-seo::meta />` adds `<link rel="alternate" hreflang="..">` for every language, `hreflang="x-default"` for `config('locale.default')`, and `og:locale:alternate`. Canonical stays the URL of the page itself.
- The sitemap lists a route whose only parameter is `{locale}` once per language, each `<url>` with `<xhtml:link rel="alternate">` to every version.
- A model with one page per language implements `LocalizedSitemapable` instead of `Sitemapable`:

```php
use Rozakkia\Seo\Contracts\LocalizedSitemapable;

class Product extends Model implements LocalizedSitemapable
{
    public function sitemapUrls(): array
    {
        return collect(config('locale.available'))->keys()
            ->mapWithKeys(fn (string $locale) => [$locale => route('products.show', ['locale' => $locale, 'product' => $this])])
            ->all();
    }
}

Sitemap::model(Product::class);
```

### Per-model alternates

`Seo::for($model)` accepts a `LocalizedSitemapable` model (alone or together with `HasSeo`): its `sitemapUrls()` become the `hreflang` alternates instead of the route's, so `<head>` and sitemap agree. When the active locale has no version of the page, `robots` becomes `noindex, follow`; a `robots` prop on `<x-seo::meta>` or a later `Seo::robots()` call overrides it, so leave both out on translated pages. Set alternates manually with `Seo::alternates(['en' => '/en/x', 'id' => '/id/x'])`.

Without `config('locale.available')`, `{locale}` routes are left out and no alternates are rendered.

Locale codes written with an underscore (`zh_CN`) become hreflang codes with a hyphen (`zh-CN`). `seo.sitemap.exclude` and `Sitemap::exclude()` patterns also match a `{locale}/...` route without its prefix, so `admin*` leaves out `{locale}/admin`.
