# Changelog

## 0.1.0

- `<x-seo::meta />`: title, description, canonical, robots, Open Graph and Twitter tags, read from props, then the `Seo` facade, then `config('seo.*')`.
- `Seo` facade: per-request meta state (scoped, Octane-safe) and `Seo::for()` for `HasSeo` models.
- `Sitemap` facade and `/sitemap.xml`: public routes scanned automatically, plus `add()`, `model()`, `exclude()` and `using()`; cached, and split into an index above 50,000 URLs.
- Robots forced to `noindex, nofollow` outside production (`seo.noindex_non_production`).
