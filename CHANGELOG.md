# Changelog

## 0.4.2 - 2026-12-23

- `/robots.txt` without excluded paths no longer ends its `Disallow:` line with a space.

## 0.4.1 - 2026-12-09

- README: added Requirements (PHP, Laravel) and the repository entry, and the install command requires ^0.4. Documentation only; no code changes.

## 0.4.0 - 2026-12-04

- Canonical and `hreflang` URLs keep the query parameters in `seo.canonical_query` (default `['page' => '1']`): `?page=2` is its own canonical, `?page=1`, filters, sorting and search are dropped. **Changed:** canonical of a `?page=N` page was the bare URL.
- `GET /robots.txt` (`seo.robots_txt.enabled`, `seo.robots_txt.disallow`): `Disallow` paths and a `Sitemap:` line from `app.url` in production, `Disallow: /` outside production when `seo.noindex_non_production` is on. A `public/robots.txt` file is served first.
- JSON-LD: `Seo::schema()`, `Seo::breadcrumbs()` and the `HasStructuredData` contract (read by `Seo::for()`) render one `<script type="application/ld+json">` `@graph`; nothing is rendered without nodes.
- `seo.title`, `seo.description` and `seo.image` accept one value per locale (`['en' => ..., 'id' => ...]`); a locale without a value gets no description and the `app.name` title.
- **Changed:** `noindex` from `Seo::for()` on an untranslated page now wins over a `robots` prop or a later `Seo::robots()` (other directives are kept).
- Relative URLs given to `Seo::alternates()` / `sitemapUrls()` are made absolute from the request host in `<head>`, like the canonical (the sitemap still uses `app.url`).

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
