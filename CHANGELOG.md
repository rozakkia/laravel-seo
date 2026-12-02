# Changelog

## 0.3.0

- `Seo::for()` also accepts a `LocalizedSitemapable` model: its `sitemapUrls()` become the `hreflang` alternates, and a page missing in the active locale gets `robots: noindex, follow`.
- `Seo::alternates()` sets alternates by hand; `Alternates::fromUrls()` normalizes them (shared with the sitemap).
- `og:locale:alternate` lists only locales present in the alternates.

## 0.2.0

- `<x-seo::meta />` renders `hreflang` alternates (with `x-default`) and `og:locale:alternate` on routes with a `{locale}` parameter, for the locales in `config('locale.available')`.
- The sitemap lists `{locale}`-only routes once per locale with `<xhtml:link>` alternates; `Entry` gains `$alternates`.
- `LocalizedSitemapable` contract for models with one page per language.
- Sitemap exclude patterns also match `{locale}/...` routes without the prefix.

## 0.1.0

- `<x-seo::meta />`: title, description, canonical, robots, Open Graph and Twitter tags, read from props, then the `Seo` facade, then `config('seo.*')`.
- `Seo` facade: per-request meta state (scoped, Octane-safe) and `Seo::for()` for `HasSeo` models.
- `Sitemap` facade and `/sitemap.xml`: public routes scanned automatically, plus `add()`, `model()`, `exclude()` and `using()`; cached, and split into an index above 50,000 URLs.
- Robots forced to `noindex, nofollow` outside production (`seo.noindex_non_production`).
