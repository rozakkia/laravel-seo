<?php

namespace Rozakkia\Seo\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Rozakkia\Seo\Contracts\Sitemapable;

class Post extends Model implements Sitemapable
{
    protected $guarded = [];

    public function sitemapUrl(): string
    {
        return '/berita/'.$this->slug;
    }
}
