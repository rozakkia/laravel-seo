<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Rozakkia\Seo\Contracts\LocalizedSitemapable;
use Rozakkia\Seo\Facades\Sitemap;
use Rozakkia\Seo\Sitemap\Entry;
use Rozakkia\Seo\Tests\Fixtures\Product;

beforeEach(function () {
    config([
        'app.url' => 'https://kampus.test',
        'seo.sitemap.only_middleware' => [],
        'locale.available' => ['en' => [], 'id' => []],
        'locale.default' => 'id',
    ]);
    url()->forceRootUrl('https://kampus.test');
    url()->forceScheme('https');
});

/**
 * @return array<string, Entry>
 */
function sitemapEntriesByUrl(): array
{
    $entries = [];

    foreach (Sitemap::entries() as $entry) {
        $entries[$entry->url] = $entry;
    }

    return $entries;
}

it('lists a locale-only route once per locale', function () {
    Route::get('{locale}/tentang', fn () => '');

    expect(array_keys(sitemapEntriesByUrl()))
        ->toContain('https://kampus.test/en/tentang')
        ->toContain('https://kampus.test/id/tentang');
});

it('attaches alternates to each localized entry', function () {
    Route::get('{locale}/tentang', fn () => '');

    expect(sitemapEntriesByUrl()['https://kampus.test/en/tentang']->alternates)->toBe([
        'en' => 'https://kampus.test/en/tentang',
        'id' => 'https://kampus.test/id/tentang',
        'x-default' => 'https://kampus.test/id/tentang',
    ]);
});

it('still skips routes with other parameters', function () {
    Route::get('{locale}/berita/{slug}', fn () => '');

    expect(array_keys(sitemapEntriesByUrl()))->not->toContain('https://kampus.test/en/berita/{slug}')
        ->and(collect(array_keys(sitemapEntriesByUrl()))->filter(fn (string $url): bool => str_contains($url, 'berita')))->toBeEmpty();
});

it('skips locale routes when no locales are configured', function () {
    config(['locale.available' => null]);
    Route::get('{locale}/tentang', fn () => '');

    expect(collect(array_keys(sitemapEntriesByUrl()))->filter(fn (string $url): bool => str_contains($url, 'tentang')))->toBeEmpty();
});

it('lists every url of a localized model', function () {
    Schema::create('products', function (Blueprint $table) {
        $table->id();
    });
    $product = Product::create();
    Sitemap::model(Product::class);

    $entries = sitemapEntriesByUrl();

    expect($entries)->toHaveKeys(["https://kampus.test/products/{$product->id}", "https://kampus.test/produk/{$product->id}"])
        ->and($entries["https://kampus.test/products/{$product->id}"]->alternates)->toBe([
            'en' => "https://kampus.test/products/{$product->id}",
            'id' => "https://kampus.test/produk/{$product->id}",
            'x-default' => "https://kampus.test/produk/{$product->id}",
        ]);
});

it('renders xhtml alternate links', function () {
    config(['seo.sitemap.routes' => true]);
    Route::get('{locale}/tentang', fn () => '');

    expect($this->get('https://kampus.test/sitemap.xml')->getContent())
        ->toContain('xmlns:xhtml="http://www.w3.org/1999/xhtml"')
        ->toContain('<xhtml:link rel="alternate" hreflang="id" href="https://kampus.test/id/tentang"/>');
});

it('skips the locale root redirect', function () {
    Route::get('/', fn () => redirect('/id'))->name('locale.root');

    expect(array_keys(sitemapEntriesByUrl()))->not->toContain('https://kampus.test');
});

it('normalizes model locale keys to hreflang codes', function () {
    config(['locale.default' => 'zh_CN']);
    Schema::create('products', function (Blueprint $table) {
        $table->id();
    });
    $model = new class extends Model implements LocalizedSitemapable
    {
        protected $table = 'products';

        public $timestamps = false;

        public function sitemapUrls(): array
        {
            return ['en' => 'products/'.$this->id, 'zh_CN' => 'zh/'.$this->id];
        }
    };
    $product = $model::create();
    Sitemap::model($model::class);

    expect(sitemapEntriesByUrl()["https://kampus.test/zh/{$product->id}"]->alternates)->toBe([
        'en' => "https://kampus.test/products/{$product->id}",
        'zh-CN' => "https://kampus.test/zh/{$product->id}",
        'x-default' => "https://kampus.test/zh/{$product->id}",
    ]);
});

it('applies exclude patterns to localized routes without the locale prefix', function () {
    config(['seo.sitemap.exclude' => ['admin*']]);
    Route::get('{locale}/admin', fn () => '');
    Route::get('{locale}/tentang', fn () => '');
    Sitemap::exclude('rahasia');
    Route::get('{locale}/rahasia', fn () => '');

    expect(collect(array_keys(sitemapEntriesByUrl()))->filter(fn (string $url): bool => str_contains($url, 'admin') || str_contains($url, 'rahasia')))->toBeEmpty()
        ->and(array_keys(sitemapEntriesByUrl()))->toContain('https://kampus.test/en/tentang');
});
