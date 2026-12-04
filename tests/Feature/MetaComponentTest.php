<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Rozakkia\Seo\Facades\Seo;

beforeEach(function () {
    config(['app.name' => 'Kampus', 'app.url' => 'https://kampus.test']);
});

/**
 * Render the given Blade through a real request to https://kampus.test/berita?page=2.
 */
function meta(string $blade = '<x-seo::meta />', ?Closure $before = null): string
{
    Route::get('berita', function () use ($blade, $before) {
        $before && $before();

        return Blade::render($blade);
    });

    return test()->get('https://kampus.test/berita?page=2')->getContent();
}

it('renders defaults from config', function () {
    expect(meta())
        ->toContain('<title>Kampus</title>')
        ->toContain('<meta property="og:site_name" content="Kampus">')
        ->toContain('<meta property="og:type" content="website">')
        ->toContain('<meta name="twitter:card" content="summary">')
        ->toContain('<meta name="robots" content="index, follow">');
});

it('omits empty tags', function () {
    expect(meta())
        ->not->toContain('name="description"')
        ->not->toContain('og:image')
        ->not->toContain('twitter:site')
        ->not->toContain('content=""');
});

it('prefixes the page title and does not duplicate the default', function () {
    expect(meta('<x-seo::meta title="Berita" />'))
        ->toContain('<title>Berita - Kampus</title>')
        ->toContain('<meta property="og:title" content="Berita">');

    expect(meta('<x-seo::meta title="Kampus" />'))->toContain('<title>Kampus</title>');
});

it('uses seo.title over app.name', function () {
    config(['seo.title' => 'Portal']);

    expect(meta())->toContain('<title>Portal</title>');
});

it('prefers prop over state over config', function () {
    config(['seo.description' => 'C']);

    expect(meta('<x-seo::meta />', fn () => Seo::description('S')))
        ->toContain('<meta name="description" content="S">')
        ->toContain('<meta property="og:description" content="S">')
        ->toContain('<meta name="twitter:description" content="S">');

    expect(meta('<x-seo::meta description="P" />', fn () => Seo::description('S')))
        ->toContain('<meta name="description" content="P">');
});

it('makes the image absolute and switches the twitter card', function () {
    config(['seo.image' => '/storage/og.png', 'seo.twitter_site' => '@kampus']);

    expect(meta())
        ->toContain('<meta property="og:image" content="https://kampus.test/storage/og.png">')
        ->toContain('<meta name="twitter:image" content="https://kampus.test/storage/og.png">')
        ->toContain('<meta name="twitter:card" content="summary_large_image">')
        ->toContain('<meta name="twitter:site" content="@kampus">');
});

it('keeps the page number in the canonical', function () {
    expect(meta())
        ->toContain('<link rel="canonical" href="https://kampus.test/berita?page=2">')
        ->toContain('<meta property="og:url" content="https://kampus.test/berita?page=2">');
});

/**
 * Render the meta component on https://kampus.test/berita with the given query string.
 */
function metaWithQuery(string $query, string $blade = '<x-seo::meta />'): string
{
    Route::get('berita', fn () => Blade::render($blade));

    return test()->get('https://kampus.test/berita?'.$query)->getContent();
}

it('drops filters, sorting and page 1 from the canonical', function (string $query, string $canonical) {
    expect(metaWithQuery($query))->toContain('<link rel="canonical" href="'.$canonical.'">');
})->with([
    'filter' => ['color=red&sort=price', 'https://kampus.test/berita'],
    'first page' => ['page=1', 'https://kampus.test/berita'],
    'filter on page 3' => ['search=kursi&page=3', 'https://kampus.test/berita?page=3'],
    'array page' => ['page[]=2', 'https://kampus.test/berita'],
]);

it('follows the configured canonical query parameters', function () {
    config(['seo.canonical_query' => []]);

    expect(metaWithQuery('page=2'))->toContain('<link rel="canonical" href="https://kampus.test/berita">');
});

it('prefers an explicit canonical over the page number', function () {
    expect(metaWithQuery('page=2', '<x-seo::meta canonical="/semua-berita" />'))
        ->toContain('<link rel="canonical" href="https://kampus.test/semua-berita">');
});

it('resolves per-locale config values to the active locale', function () {
    config([
        'seo.title' => ['id' => 'Kampus ID', 'en' => 'Campus EN'],
        'seo.description' => ['id' => 'Deskripsi'],
    ]);
    app()->setLocale('en');

    expect(meta())
        ->toContain('<title>Campus EN</title>')
        ->not->toContain('Deskripsi')
        ->not->toContain('name="description"');
});

it('falls back to app.name for a locale without a title', function () {
    config(['seo.title' => ['id' => 'Kampus ID']]);
    app()->setLocale('en');

    expect(meta())->toContain('<title>Kampus</title>');
});

it('maps the locale', function () {
    app()->setLocale('en-US');

    expect(meta())->toContain('<meta property="og:locale" content="en_US">');
});

it('forces noindex outside production', function () {
    config(['seo.noindex_non_production' => true]);
    expect(meta())->toContain('<meta name="robots" content="noindex, nofollow">');

    config(['seo.noindex_non_production' => false]);
    expect(meta('<x-seo::meta robots="noindex" />'))->toContain('<meta name="robots" content="noindex">');
});

it('escapes values', function () {
    expect(meta('<x-seo::meta title="<script>x</script>" />'))
        ->not->toContain('<script>x')
        ->toContain('&lt;script&gt;x&lt;/script&gt;');
});
