<?php

namespace Rozakkia\Seo\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Rozakkia\Seo\Contracts\LocalizedSitemapable;

class Product extends Model implements LocalizedSitemapable
{
    protected $guarded = [];

    public $timestamps = false;

    public function sitemapUrls(): array
    {
        return ['en' => 'products/'.$this->id, 'id' => 'produk/'.$this->id];
    }
}
