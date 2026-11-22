<?php

namespace Rozakkia\Seo\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Rozakkia\Seo\Contracts\Sitemapable;

class Page extends Model implements Sitemapable
{
    public $timestamps = false;

    protected $guarded = [];

    public function sitemapUrl(): string
    {
        return '/halaman/'.$this->slug;
    }
}
