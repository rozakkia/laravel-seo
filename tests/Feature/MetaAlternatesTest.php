<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    config([
        'app.name' => 'Kampus',
        'app.url' => 'https://kampus.test',
        'locale.available' => ['en' => [], 'id' => []],
        'locale.default' => 'id',
    ]);
});

/**
 * Render the meta component on the given route URI, requested at $path in English.
 */
function localizedMeta(string $uri, string $path): string
{
    Route::get($uri, function () {
        app()->setLocale('en');

        return Blade::render('<x-seo::meta />');
    });

    return test()->get('https://kampus.test/'.$path)->getContent();
}

it('renders hreflang for every locale', function () {
    expect(localizedMeta('{locale}/berita', 'en/berita?sort=baru'))
        ->toContain('<link rel="alternate" hreflang="en" href="https://kampus.test/en/berita">')
        ->toContain('<link rel="alternate" hreflang="id" href="https://kampus.test/id/berita">')
        ->toContain('<link rel="alternate" hreflang="x-default" href="https://kampus.test/id/berita">');
});

it('renders og locale alternates', function () {
    expect(localizedMeta('{locale}/berita', 'en/berita'))
        ->toContain('<meta property="og:locale:alternate" content="id">')
        ->not->toContain('og:locale:alternate" content="en"');
});

it('keeps other route parameters', function () {
    expect(localizedMeta('{locale}/berita/{slug}', 'en/berita/halo'))
        ->toContain('hreflang="id" href="https://kampus.test/id/berita/halo"');
});

it('omits alternates on routes without a locale parameter', function () {
    expect(localizedMeta('berita', 'berita'))
        ->not->toContain('hreflang')
        ->not->toContain('og:locale:alternate');
});

it('omits alternates when no locales are configured', function () {
    config(['locale.available' => null]);

    expect(localizedMeta('{locale}/berita', 'en/berita'))->not->toContain('hreflang');
});

it('leaves route defaults out of alternate urls', function () {
    Route::get('{locale}/berita', function () {
        app()->setLocale('en');

        return Blade::render('<x-seo::meta />');
    })->defaults('view', 'welcome');

    expect(test()->get('https://kampus.test/en/berita')->getContent())
        ->toContain('hreflang="id" href="https://kampus.test/id/berita">');
});

it('keeps the page number in hreflang like the canonical', function () {
    expect(localizedMeta('{locale}/berita', 'en/berita?page=2&sort=baru'))
        ->toContain('<link rel="canonical" href="https://kampus.test/en/berita?page=2">')
        ->toContain('hreflang="id" href="https://kampus.test/id/berita?page=2"')
        ->toContain('hreflang="x-default" href="https://kampus.test/id/berita?page=2"');
});
