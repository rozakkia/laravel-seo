<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Rozakkia\Seo\Facades\Seo;
use Rozakkia\Seo\Facades\Sitemap;
use Rozakkia\Seo\Tests\Fixtures\LocalizedPage;
use Rozakkia\Seo\Tests\Fixtures\Product;

beforeEach(function () {
    config([
        'app.name' => 'Kampus',
        'app.url' => 'https://kampus.test',
        'locale.available' => ['en' => [], 'id' => []],
        'locale.default' => 'id',
    ]);
});

/**
 * Render the meta component in the given locale after running $before.
 */
function headFor(string $locale, Closure $before): string
{
    Route::get('{locale}/berita', function () use ($locale, $before) {
        app()->setLocale($locale);
        $before();

        return Blade::render('<x-seo::meta />');
    });

    return test()->get('https://kampus.test/'.$locale.'/berita')->getContent();
}

it('uses model urls for hreflang', function () {
    $page = new LocalizedPage(['en' => '/en/news/a', 'id' => '/id/berita/a']);

    expect(headFor('en', fn () => Seo::for($page)))
        ->toContain('<link rel="alternate" hreflang="en" href="https://kampus.test/en/news/a">')
        ->toContain('<link rel="alternate" hreflang="id" href="https://kampus.test/id/berita/a">')
        ->toContain('<link rel="alternate" hreflang="x-default" href="https://kampus.test/id/berita/a">')
        ->not->toContain('https://kampus.test/id/berita"');
});

it('lists only translated locales', function () {
    $page = new LocalizedPage(['id' => '/id/berita/a']);

    expect(headFor('id', fn () => Seo::for($page)))
        ->toContain('hreflang="id"')
        ->toContain('hreflang="x-default"')
        ->not->toContain('hreflang="en"')
        ->not->toContain('og:locale:alternate')
        ->not->toContain('noindex');
});

it('marks an untranslated locale noindex', function () {
    $page = new LocalizedPage(['id' => '/id/berita/a']);

    expect(headFor('en', fn () => Seo::for($page)))->toContain('<meta name="robots" content="noindex, follow">');
});

it('accepts manual alternates', function () {
    expect(headFor('en', fn () => Seo::alternates(['en' => '/en/x', 'id' => '/id/x'])))
        ->toContain('hreflang="en" href="https://kampus.test/en/x"')
        ->toContain('hreflang="id" href="https://kampus.test/id/x"');
});

it('keeps noindex on an untranslated page whatever robots is set', function (Closure $before, string $robots) {
    $page = new LocalizedPage(['id' => '/id/berita/a']);

    Route::get('{locale}/berita', function () use ($page, $before) {
        app()->setLocale('en');
        Seo::for($page);
        $before();

        return Blade::render('<x-seo::meta robots="index, follow, max-image-preview:large" />');
    });

    expect(test()->get('https://kampus.test/en/berita')->getContent())->toContain('<meta name="robots" content="'.$robots.'">');
})->with([
    'prop' => [fn () => null, 'noindex, follow, max-image-preview:large'],
    'later Seo::robots()' => [fn () => Seo::robots('index, nofollow'), 'noindex, follow, max-image-preview:large'],
]);

it('builds relative alternates from the request host like the canonical', function () {
    config(['app.url' => 'https://other.test']);

    expect(headFor('en', fn () => Seo::alternates(['en' => '/en/x', 'id' => '/id/x'])))
        ->toContain('hreflang="id" href="https://kampus.test/id/x"');
});

it('matches the sitemap entry of the same model', function () {
    Schema::create('products', function (Blueprint $table) {
        $table->id();
    });
    $product = Product::create();
    Sitemap::model(Product::class);

    $head = headFor('en', fn () => Seo::for($product));
    preg_match_all('/hreflang="([^"]+)" href="([^"]+)"/', $head, $matches);

    $entry = collect(Sitemap::entries())->firstWhere('url', "https://kampus.test/products/{$product->id}");

    expect($entry)->not->toBeNull()
        ->and(array_combine($matches[1], $matches[2]))->toBe($entry->alternates);
});
