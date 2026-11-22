<?php

namespace Rozakkia\Seo\Http;

use Illuminate\Http\Response;
use Illuminate\Support\LazyCollection;
use Rozakkia\Seo\Sitemap\SitemapManager;
use Throwable;

/**
 * Serves /sitemap.xml and, above seo.sitemap.per_file URLs, /sitemap-{page}.xml.
 */
class SitemapController
{
    public function __construct(protected SitemapManager $sitemap) {}

    public function index(): Response
    {
        return $this->xml($this->files()['index']);
    }

    public function page(int $page): Response
    {
        $files = $this->files();

        abort_unless(isset($files['pages'][$page]), 404);

        return $this->xml($files['pages'][$page]);
    }

    /**
     * Rendered files, cached as one entry so forget() drops them all; an
     * unavailable store renders without caching.
     *
     * @return array{index: string, pages: array<int, string>}
     */
    protected function files(): array
    {
        try {
            return cache()->store(config('seo.sitemap.cache.store'))
                ->remember(config('seo.sitemap.cache.key'), config('seo.sitemap.cache.ttl'), fn (): array => $this->render());
        } catch (Throwable) {
            return $this->render();
        }
    }

    /**
     * ponytail: renders every chunk when the cache is cold; render per page if huge sitemaps prove slow.
     *
     * @return array{index: string, pages: array<int, string>}
     */
    protected function render(): array
    {
        $chunks = LazyCollection::make(fn () => yield from $this->sitemap->entries())
            ->chunk(max(1, (int) config('seo.sitemap.per_file')))
            ->map(fn (LazyCollection $chunk): string => view('seo::urlset', ['entries' => $chunk])->render())
            ->values()
            ->all();

        if (count($chunks) <= 1) {
            return ['index' => $chunks[0] ?? view('seo::urlset', ['entries' => []])->render(), 'pages' => []];
        }

        $pages = array_combine(range(1, count($chunks)), $chunks);

        return ['index' => view('seo::index', ['urls' => array_map(fn (int $page): string => $this->sitemap->absolute("sitemap-{$page}.xml"), array_keys($pages))])->render(), 'pages' => $pages];
    }

    protected function xml(string $content): Response
    {
        return new Response($content, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
