<?php

namespace Rozakkia\Seo\Http;

use Illuminate\Http\Response;

/**
 * Serves robots.txt: closed to crawlers outside production (when
 * seo.noindex_non_production is on), otherwise open except the configured
 * paths, with the sitemap URL built from app.url.
 */
class RobotsController
{
    public function __invoke(): Response
    {
        $lines = ['User-agent: *'];

        if (config('seo.noindex_non_production') && ! app()->isProduction()) {
            $lines[] = 'Disallow: /';
        } else {
            $paths = (array) config('seo.robots_txt.disallow', []);

            foreach ($paths === [] ? [''] : $paths as $path) {
                $lines[] = rtrim('Disallow: '.$path);
            }

            if (config('seo.sitemap.enabled')) {
                $lines[] = '';
                $lines[] = 'Sitemap: '.rtrim((string) config('app.url'), '/').'/sitemap.xml';
            }
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
