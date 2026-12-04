<?php

return [

    // title, description and image may also be given per locale: ['en' => '...', 'id' => '...'].
    // A locale without a value renders no description (and the app.name title), never another language's text.

    // Default title; null falls back to config('app.name').
    'title' => null,

    // Joins a page title and the default title: "News - Campus".
    'title_separator' => ' - ',

    'description' => null,

    // Share image URL or path; made absolute when rendered.
    'image' => null,

    // Twitter/X account, e.g. '@campus'.
    'twitter_site' => null,

    'robots' => 'index, follow',

    // Outside production, robots is forced to "noindex, nofollow".
    'noindex_non_production' => true,

    // Query parameters kept in the canonical and hreflang URLs, name => value treated as absent
    // (?page=1 is the page itself). Every other parameter (filters, sorting, search) is dropped.
    'canonical_query' => ['page' => '1'],

    'robots_txt' => [
        // Registers GET /robots.txt. A public/robots.txt file is served before it: delete that file.
        'enabled' => true,

        // Paths crawlers should skip in production, e.g. ['/dashboard', '/search'].
        'disallow' => [],
    ],

    'sitemap' => [
        // Registers GET /sitemap.xml.
        'enabled' => true,

        // Adds public GET routes without parameters automatically.
        'routes' => true,

        // URI patterns (Str::is) never listed.
        'exclude' => ['up', 'livewire*', '.well-known*', 'storage*', 'sanctum*', 'sitemap*', 'robots.txt'],

        // Only routes using one of these middleware are listed; [] lists any route.
        // "web" keeps out package asset routes (JS, CSS, debug tools) that skip sessions.
        'only_middleware' => ['web'],

        // Routes using any of these middleware (alias or class) are never listed.
        'exclude_middleware' => ['auth', 'guest', 'signed', 'verified', 'password.confirm', 'can'],

        'cache' => [
            'store' => null,
            'key' => 'seo.sitemap',
            'ttl' => 3600,
        ],

        // URLs per file; above this, /sitemap.xml becomes an index.
        'per_file' => 50000,
    ],

];
