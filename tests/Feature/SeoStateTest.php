<?php

use Rozakkia\Seo\Contracts\HasSeo;
use Rozakkia\Seo\Facades\Seo;

it('stores fluent values per request', function () {
    Seo::title('Beranda')->description('Desk')->robots('noindex');

    expect(Seo::get('title'))->toBe('Beranda')
        ->and(Seo::get('description'))->toBe('Desk')
        ->and(Seo::get('robots'))->toBe('noindex')
        ->and(Seo::get('image'))->toBeNull();
});

it('fills from a HasSeo model and skips null values', function () {
    Seo::image('/old.png');

    Seo::for(new class implements HasSeo
    {
        public function seoTitle(): ?string
        {
            return 'Judul';
        }

        public function seoDescription(): ?string
        {
            return null;
        }

        public function seoImage(): ?string
        {
            return null;
        }
    });

    expect(Seo::get('title'))->toBe('Judul')
        ->and(Seo::get('image'))->toBe('/old.png');
});

it('forgets state when the scoped instances are flushed', function () {
    Seo::title('Bocor');

    app()->forgetScopedInstances();
    Seo::clearResolvedInstances();

    expect(Seo::get('title'))->toBeNull();
});

it('merges the package config', function () {
    expect(config('seo.title_separator'))->toBe(' - ')
        ->and(config('seo.sitemap.per_file'))->toBe(50000);
});
