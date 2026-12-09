# laravel-seo

Ready-made meta tags and an automatic, customizable sitemap for Laravel. Depends on `illuminate/*` only.

The package never adds tags to a page by itself: meta appears only where you place the component. The only things it registers on its own are `GET /sitemap.xml` and `GET /robots.txt`, which you can turn off.

## Requirements

- PHP `^8.3`
- Laravel `^11.0 | ^12.0 | ^13.0`

## Installation

Not published on Packagist — add the repository first:

```json
"repositories": [
    {"type": "vcs", "url": "git@github.com:rozakkia/laravel-seo.git"}
]
```

```bash
composer require rozakkia/laravel-seo:^0.4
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
| `noindex_non_production` | `true` | Outside production, robots becomes `noindex, nofollow` (and `robots.txt` disallows everything) |
| `canonical_query` | `['page' => '1']` | Query parameters kept in canonical/hreflang URLs, name => value treated as absent |
| `robots_txt.enabled` | `true` | Registers `GET /robots.txt` |
| `robots_txt.disallow` | `[]` | Paths crawlers should skip, e.g. `['/dashboard']` |
| `sitemap.*` | | See [Sitemap](#sitemap) |

Values are read from `config()` at render time, so anything that changes config at runtime applies immediately.

`title`, `description` and `image` may be given per locale, e.g. `'description' => ['en' => 'Best campus', 'id' => 'Kampus terbaik']`. The active locale's value is used; a locale without one renders no description and the `app.name` title, never text in another language.

## Meta tags

Place the component in the `<head>` of your public layout. It renders the `<title>` too:

```blade
<head>
    <x-seo::meta :title="$title ?? null" />
</head>
```

Each value comes from the prop first, then the `Seo` facade, then config. Empty values are not rendered.

Props: `title`, `description`, `image`, `canonical`, `robots`, `type` (default `website`).

The canonical defaults to the current URL with only the query parameters in `seo.canonical_query`: `/products?page=2` is its own canonical (as Google recommends for pagination), while `?page=1`, filters, sorting and search (`?color=red&sort=price`) are dropped so they do not create duplicates. `hreflang` URLs keep the same parameters. A `canonical` prop or `Seo::canonical()` wins.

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

## Structured data (JSON-LD)

Add schema.org nodes during the request; `<x-seo::meta />` renders them as one `<script type="application/ld+json">` with an `@graph`. Null values are dropped and the JSON is escaped so data cannot close the `<script>`. Without nodes nothing is rendered.

```php
Seo::schema(['@type' => 'Organization', 'name' => config('app.name'), 'url' => url('/'), 'logo' => url('/logo.png')]);

Seo::breadcrumbs([
    ['name' => 'Home', 'url' => '/'],
    ['name' => 'Chairs', 'url' => '/chairs'],
    ['name' => 'Oak chair'], // current page: no URL
]);
```

A model can provide its own nodes, read by `Seo::for()`:

```php
use Rozakkia\Seo\Contracts\HasStructuredData;

class Product extends Model implements HasStructuredData
{
    public function structuredData(): array
    {
        return [
            '@type' => 'Product',
            'name' => $this->name,
            'image' => $this->image_url,
            'sku' => $this->sku,
            'offers' => [
                '@type' => 'Offer',
                'url' => route('products.show', $this),
                'price' => $this->price,
                'priceCurrency' => 'IDR',
                'availability' => $this->stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            ],
        ];
    }
}

Seo::for($product);
```

Texts follow whatever locale the model returns (e.g. `HasTranslations` attributes in the active locale). Check pages with Google's [Rich Results Test](https://search.google.com/test/rich-results).

## robots.txt

`GET /robots.txt` returns, in production:

```
User-agent: *
Disallow: /dashboard

Sitemap: https://example.com/sitemap.xml
```

with one `Disallow` line per `robots_txt.disallow` path (an empty `Disallow:` when none), and the `Sitemap:` line built from `app.url` while the sitemap is enabled. Outside production, with `noindex_non_production` on, it is `Disallow: /`.

Web servers serve a `public/robots.txt` file before Laravel: delete Laravel's stock file for the route to answer. Turn the route off with `robots_txt.enabled = false`.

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

`Seo::for($model)` accepts a `LocalizedSitemapable` model (alone or together with `HasSeo`): its `sitemapUrls()` become the `hreflang` alternates instead of the route's, so `<head>` and sitemap agree. When the active locale has no version of the page, `robots` becomes `noindex`, whatever `robots` prop or `Seo::robots()` value is set (its other directives, such as `max-image-preview`, are kept). Set alternates manually with `Seo::alternates(['en' => '/en/x', 'id' => '/id/x'])`; relative URLs there are made absolute from the request host, like the canonical (the sitemap uses `app.url`).

Without `config('locale.available')`, `{locale}` routes are left out and no alternates are rendered.

Locale codes written with an underscore (`zh_CN`) become hreflang codes with a hyphen (`zh-CN`). `seo.sitemap.exclude` and `Sitemap::exclude()` patterns also match a `{locale}/...` route without its prefix, so `admin*` leaves out `{locale}/admin`.

## Versioning

While on 0.x, a minor release (`0.2` → `0.3`) may be breaking; a patch release (`0.3.0` → `0.3.1`) never is. Every release gets a `CHANGELOG.md` entry, and every breaking release gets a section in `UPGRADE.md`. Tags are never moved or deleted once created: a fix after a release ships as a new patch release (`0.3.1`) with its own `CHANGELOG.md` entry, so a `composer.lock` that pins a tag keeps getting the same code.
