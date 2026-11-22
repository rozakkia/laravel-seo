<?php

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Rozakkia\Seo\Facades\Sitemap;
use Rozakkia\Seo\Sitemap\Entry;
use Rozakkia\Seo\Tests\Fixtures\Page;
use Rozakkia\Seo\Tests\Fixtures\Post;

beforeEach(function () {
    config(['app.url' => 'https://kampus.test']);
    url()->forceRootUrl('https://kampus.test');
    url()->forceScheme('https');
    // Most cases here define bare routes; the web-group rule has its own test.
    config(['seo.sitemap.only_middleware' => []]);
});

/**
 * @return array<int, string>
 */
function sitemapUrls(): array
{
    return array_map(fn (Entry $entry): string => $entry->url, iterator_to_array(Sitemap::entries(), false));
}

it('includes public get routes without parameters', function () {
    Route::get('/', fn () => '');
    Route::get('tentang', fn () => '');

    expect(sitemapUrls())->toContain('https://kampus.test')->toContain('https://kampus.test/tentang');
});

it('skips routes with required, optional or domain parameters', function () {
    Route::get('berita/{slug}', fn () => '');
    Route::get('arsip/{page?}', fn () => '');
    Route::domain('{tenant}.kampus.test')->get('x', fn () => '');

    expect(sitemapUrls())->toBe([]);
});

it('skips non get and redirect routes', function () {
    Route::post('kirim', fn () => '');
    Route::redirect('lama', 'baru');

    expect(sitemapUrls())->toBe([]);
});

it('skips guarded routes by alias, parameter and class', function () {
    Route::get('a', fn () => '')->middleware('auth');
    Route::get('b', fn () => '')->middleware('auth:sanctum');
    Route::get('c', fn () => '')->middleware('guest');
    Route::get('d', fn () => '')->middleware('signed');
    Route::get('e', fn () => '')->middleware('can:x');
    Route::get('f', fn () => '')->middleware(Authenticate::class);
    Route::middleware('auth')->group(fn () => Route::get('g', fn () => ''));

    expect(sitemapUrls())->toBe([]);
});

it('applies default and custom exclude patterns', function () {
    Route::get('up', fn () => '');
    Route::get('livewire/update', fn () => '');
    Route::get('sitemap.xml', fn () => '');
    Route::get('rahasia/a', fn () => '');
    Route::get('tentang', fn () => '');

    Sitemap::exclude('rahasia*');

    expect(sitemapUrls())->toBe(['https://kampus.test/tentang']);
});

it('adds manual urls and drops duplicates', function () {
    Route::get('tentang', fn () => '');
    $date = Carbon::parse('2026-01-02');

    Sitemap::add('/tentang', $date, 0.8, 'weekly');

    $entries = iterator_to_array(Sitemap::entries(), false);

    expect($entries)->toHaveCount(1)
        ->and($entries[0]->url)->toBe('https://kampus.test/tentang')
        ->and($entries[0]->lastmod->toDateString())->toBe('2026-01-02')
        ->and($entries[0]->priority)->toBe(0.8)
        ->and($entries[0]->changefreq)->toBe('weekly');
});

it('adds models with a scoping query and lastmod', function () {
    Schema::create('posts', function (Blueprint $table) {
        $table->id();
        $table->string('slug');
        $table->boolean('published');
        $table->timestamps();
    });
    Post::create(['slug' => 'a', 'published' => true, 'updated_at' => '2026-03-04 00:00:00']);
    Post::create(['slug' => 'b', 'published' => true]);
    Post::create(['slug' => 'draf', 'published' => false]);

    Sitemap::model(Post::class, fn ($query) => $query->where('published', true));

    $entries = iterator_to_array(Sitemap::entries(), false);

    expect(array_map(fn ($e) => $e->url, $entries))->toBe(['https://kampus.test/berita/a', 'https://kampus.test/berita/b'])
        ->and($entries[0]->lastmod->toDateString())->toBe('2026-03-04');
});

it('adds models without timestamps', function () {
    Schema::create('pages', function (Blueprint $table) {
        $table->id();
        $table->string('slug');
    });
    Page::create(['slug' => 'profil']);

    Sitemap::model(Page::class);

    $entries = iterator_to_array(Sitemap::entries(), false);

    expect($entries[0]->url)->toBe('https://kampus.test/halaman/profil')
        ->and($entries[0]->lastmod)->toBeNull();
});

it('rejects a model class that is not sitemapable', function () {
    Sitemap::model(stdClass::class);
})->throws(InvalidArgumentException::class);

it('forgets the cache when a registered model is saved or deleted', function () {
    Schema::create('pages', function (Blueprint $table) {
        $table->id();
        $table->string('slug');
    });
    Sitemap::model(Page::class);
    $key = config('seo.sitemap.cache.key');

    Cache::put($key, 'x');
    $page = Page::create(['slug' => 'profil']);
    expect(Cache::has($key))->toBeFalse();

    Cache::put($key, 'x');
    $page->delete();
    expect(Cache::has($key))->toBeFalse();
});

it('replaces every source with using()', function () {
    Route::get('tentang', fn () => '');
    Sitemap::add('/lain');

    Sitemap::using(fn () => [new Entry('https://lain.test/a')]);

    expect(sitemapUrls())->toBe(['https://lain.test/a']);
});

it('disables the route scan', function () {
    config(['seo.sitemap.routes' => false]);
    Route::get('tentang', fn () => '');

    expect(sitemapUrls())->toBe([]);
});

it('lists only routes in the web group by default', function () {
    config(['seo.sitemap.only_middleware' => ['web']]);
    Route::get('flux/flux.js', fn () => '');
    Route::middleware('web')->get('tentang', fn () => '');

    expect(sitemapUrls())->toBe(['https://kampus.test/tentang']);
});
