<?php

namespace Rozakkia\Seo\Facades;

use Illuminate\Support\Facades\Facade;
use Rozakkia\Seo\Contracts\HasSeo;
use Rozakkia\Seo\Contracts\HasStructuredData;
use Rozakkia\Seo\Contracts\LocalizedSitemapable;
use Rozakkia\Seo\SeoManager;

/**
 * @method static SeoManager title(?string $title)
 * @method static SeoManager description(?string $description)
 * @method static SeoManager image(?string $image)
 * @method static SeoManager canonical(?string $canonical)
 * @method static SeoManager robots(?string $robots)
 * @method static SeoManager type(string $type)
 * @method static SeoManager for(HasSeo|LocalizedSitemapable|HasStructuredData $model)
 * @method static bool isUntranslated()
 * @method static SeoManager schema(array $node)
 * @method static SeoManager breadcrumbs(array $items)
 * @method static array getSchema()
 * @method static SeoManager alternates(array $urls)
 * @method static array|null getAlternates()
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
