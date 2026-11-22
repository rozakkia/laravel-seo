<?php

use Illuminate\Support\Facades\Route;

it('does not register the route when disabled', function () {
    expect(Route::has('sitemap'))->toBeFalse()
        ->and(Route::has('sitemap.page'))->toBeFalse();
});
