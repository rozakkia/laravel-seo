<?php

namespace Rozakkia\Seo\Support;

use Illuminate\Routing\Route;
use Illuminate\Support\Arr;

/**
 * Language versions of a route with a {locale} parameter, for hreflang tags
 * and the sitemap. Locales come from config('locale.available') (as set by
 * rozakkia/laravel-locale or the app); none configured means no alternates.
 */
final class Alternates
{
    /**
     * Absolute URL per hreflang code, plus "x-default" for config('locale.default').
     *
     * @param  array<string, mixed>  $parameters
     * @return array<string, string>
     */
    public static function forRoute(Route $route, array $parameters = []): array
    {
        $codes = array_keys((array) config('locale.available', []));

        if ($codes === [] || ! in_array('locale', $route->parameterNames(), true)) {
            return [];
        }

        // Only URI parameters: route defaults (Route::view's "view", "status") are not part of the URL.
        $parameters = Arr::except(Arr::only($parameters, $route->parameterNames()), 'locale');
        $urls = [];

        foreach ($codes as $code) {
            $urls[str_replace('_', '-', $code)] = url()->toRoute($route, [...$parameters, 'locale' => $code], true);
        }

        $default = str_replace('_', '-', (string) config('locale.default'));

        if (isset($urls[$default])) {
            $urls['x-default'] = $urls[$default];
        }

        return $urls;
    }
}
