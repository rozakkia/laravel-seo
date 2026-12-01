<?php

use Illuminate\Support\Facades\Route;
use Rozakkia\Seo\Facades\Sitemap;

beforeEach(function () {
    config(['app.url' => 'https://kampus.test', 'seo.sitemap.routes' => false, 'seo.sitemap.only_middleware' => []]);
});

it('serves a urlset', function () {
    Sitemap::add('/tentang', new DateTimeImmutable('2026-01-02 03:04:05+00:00'));
    Sitemap::add('/kontak');

    $response = $this->get('https://kampus.test/sitemap.xml');

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('application/xml')
        ->and($response->getContent())
        ->toContain('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">')
        ->toContain('<loc>https://kampus.test/tentang</loc>')
        ->toContain('<lastmod>2026-01-02T03:04:05+00:00</lastmod>')
        ->not->toContain('<priority>')
        ->not->toContain('<changefreq>');
});

it('lists public routes when the scan is on', function () {
    config(['seo.sitemap.routes' => true]);
    Route::get('tentang', fn () => '');

    expect($this->get('https://kampus.test/sitemap.xml')->getContent())
        ->toContain('<loc>https://kampus.test/tentang</loc>')
        ->not->toContain('sitemap.xml</loc>');
});

it('escapes urls', function () {
    Sitemap::add('/cari?a=1&b=2');

    expect($this->get('https://kampus.test/sitemap.xml')->getContent())
        ->toContain('<loc>https://kampus.test/cari?a=1&amp;b=2</loc>');
});

it('splits into an index above per_file', function () {
    config(['seo.sitemap.per_file' => 2]);
    foreach (range(1, 5) as $i) {
        Sitemap::add("/p{$i}");
    }

    $index = $this->get('https://kampus.test/sitemap.xml')->assertOk()->getContent();

    expect($index)->toContain('<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">')
        ->toContain('<loc>https://kampus.test/sitemap-1.xml</loc>')
        ->toContain('<loc>https://kampus.test/sitemap-3.xml</loc>')
        ->not->toContain('sitemap-4.xml');

    expect(substr_count($this->get('https://kampus.test/sitemap-3.xml')->assertOk()->getContent(), '<url>'))->toBe(1);
    $this->get('https://kampus.test/sitemap-4.xml')->assertNotFound();
    $this->get('https://kampus.test/sitemap-0.xml')->assertNotFound();
});

it('serves a single file without page urls', function () {
    Sitemap::add('/a');

    $this->get('https://kampus.test/sitemap-1.xml')->assertNotFound();
});

it('serves from cache once warm', function () {
    Sitemap::add('/a');
    $first = $this->get('https://kampus.test/sitemap.xml')->getContent();

    Sitemap::using(fn () => throw new RuntimeException('source read again'));

    expect($this->get('https://kampus.test/sitemap.xml')->assertOk()->getContent())->toBe($first);
});

it('serves without cache when the store fails', function () {
    config(['seo.sitemap.cache.store' => 'missing']);
    Sitemap::add('/a');

    $this->get('https://kampus.test/sitemap.xml')->assertOk();
});

it('clears the cached files on forget', function () {
    Sitemap::add('/a');
    $this->get('https://kampus.test/sitemap.xml');

    Sitemap::add('/baru');
    Sitemap::forget();

    expect($this->get('https://kampus.test/sitemap.xml')->getContent())->toContain('https://kampus.test/baru');
});

it('builds urls from app.url, not the request host', function () {
    Sitemap::add('/a');

    $content = $this->get('http://evil.test/sitemap.xml')->getContent();

    expect($content)->toContain('<loc>https://kampus.test/a</loc>')->not->toContain('evil.test');
});

it('builds index page urls from app.url', function () {
    config(['seo.sitemap.per_file' => 1]);
    Sitemap::add('/a');
    Sitemap::add('/b');

    expect($this->get('http://evil.test/sitemap.xml')->getContent())
        ->toContain('<loc>https://kampus.test/sitemap-1.xml</loc>')
        ->not->toContain('evil.test');
});
