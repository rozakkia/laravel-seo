<?php

beforeEach(function () {
    config(['app.url' => 'https://kampus.test']);
});

it('opens the site with the sitemap in production', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['seo.noindex_non_production' => true, 'seo.robots_txt.disallow' => ['/dashboard', '/search']]);

    $this->get('https://other.test/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSeeText("User-agent: *\nDisallow: /dashboard\nDisallow: /search\n\nSitemap: https://kampus.test/sitemap.xml\n", false);
});

it('allows everything when no path is excluded', function () {
    $this->get('/robots.txt')->assertSeeText("User-agent: *\nDisallow:\n", false);
});

it('closes the site outside production', function () {
    config(['seo.noindex_non_production' => true]);

    expect($this->get('/robots.txt')->getContent())->toBe("User-agent: *\nDisallow: /\n");
});

it('leaves the sitemap out when it is disabled', function () {
    config(['seo.sitemap.enabled' => false]);

    expect($this->get('/robots.txt')->getContent())->not->toContain('Sitemap:');
});
