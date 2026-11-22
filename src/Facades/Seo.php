<?php

namespace Rozakkia\Seo\Facades;

use Illuminate\Support\Facades\Facade;
use Rozakkia\Seo\Contracts\HasSeo;
use Rozakkia\Seo\SeoManager;

/**
 * @method static SeoManager title(?string $title)
 * @method static SeoManager description(?string $description)
 * @method static SeoManager image(?string $image)
 * @method static SeoManager canonical(?string $canonical)
 * @method static SeoManager robots(?string $robots)
 * @method static SeoManager type(string $type)
 * @method static SeoManager for(HasSeo $model)
 * @method static mixed get(string $key)
 *
 * @see SeoManager
 */
class Seo extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'seo';
    }
}
