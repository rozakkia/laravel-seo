<?php

return [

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

    'sitemap' => [
        // Registers GET /sitemap.xml.
        'enabled' => true,

        // Adds public GET routes without parameters automatically.
        'routes' => true,

        // URI patterns (Str::is) never listed.
        'exclude' => ['up', 'livewire*', '.well-known*', 'storage*', 'sanctum*', 'sitemap*'],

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
