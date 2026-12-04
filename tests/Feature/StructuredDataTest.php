<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Rozakkia\Seo\Contracts\HasStructuredData;
use Rozakkia\Seo\Facades\Seo;

beforeEach(function () {
    config(['app.name' => 'Kampus', 'app.url' => 'https://kampus.test']);
});

/**
 * Render the meta component after $before and return the decoded JSON-LD, or null.
 *
 * @return array<string, mixed>|null
 */
function jsonLdFor(Closure $before): ?array
{
    Route::get('produk', function () use ($before) {
        $before();

        return Blade::render('<x-seo::meta />');
    });

    $html = test()->get('https://kampus.test/produk')->getContent();

    if (! preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $match)) {
        return null;
    }

    return json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
}

it('renders nothing without nodes', function () {
    expect(jsonLdFor(fn () => null))->toBeNull();
});

it('renders every node in one graph and drops null values', function () {
    $data = jsonLdFor(fn () => Seo::schema(['@type' => 'Organization', 'name' => 'Kampus', 'logo' => null])
        ->schema(['@type' => 'WebSite', 'name' => 'Kampus']));

    expect($data)->toBe([
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'Organization', 'name' => 'Kampus'],
            ['@type' => 'WebSite', 'name' => 'Kampus'],
        ],
    ]);
});

it('builds a breadcrumb list with absolute urls', function () {
    $data = jsonLdFor(fn () => Seo::breadcrumbs([
        ['name' => 'Beranda', 'url' => '/'],
        ['name' => 'Produk', 'url' => '/produk'],
        ['name' => 'Kursi'],
    ]));

    expect($data['@graph'][0])->toBe([
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => 'https://kampus.test'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Produk', 'item' => 'https://kampus.test/produk'],
            ['@type' => 'ListItem', 'position' => 3, 'name' => 'Kursi'],
        ],
    ]);
});

it('takes nodes from a model', function () {
    $product = new class implements HasStructuredData
    {
        public function structuredData(): array
        {
            return ['@type' => 'Product', 'name' => 'Kursi', 'offers' => ['@type' => 'Offer', 'price' => '150000', 'priceCurrency' => 'IDR']];
        }
    };

    expect(jsonLdFor(fn () => Seo::for($product))['@graph'][0])
        ->toMatchArray(['@type' => 'Product', 'name' => 'Kursi']);
});

it('cannot close the script tag from data', function () {
    Route::get('produk', function () {
        Seo::schema(['@type' => 'Product', 'name' => '</script><script>alert(1)</script>']);

        return Blade::render('<x-seo::meta />');
    });

    $html = test()->get('https://kampus.test/produk')->getContent();

    expect(substr_count($html, '</script>'))->toBe(1)
        ->and($html)->not->toContain('<script>alert');
});
