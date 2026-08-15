<?php

declare(strict_types=1);

namespace Heaventree\Seo\Facades;

use Heaventree\Seo\SeoManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static SeoManager for(?\Illuminate\Database\Eloquent\Model $model)
 * @method static SeoManager title(string $value)
 * @method static SeoManager description(string $value)
 * @method static SeoManager canonical(string $value)
 * @method static SeoManager image(string $value)
 * @method static SeoManager noindex(bool $value = true)
 * @method static SeoManager nofollow(bool $value = true)
 * @method static SeoManager schema(array $schema)
 * @method static SeoManager set(array $attributes)
 * @method static \Heaventree\Seo\SeoData resolve()
 * @method static string render()
 * @method static array toArray()
 * @method static string toJson(int $flags = 0)
 * @method static SeoManager reset()
 *
 * @see SeoManager
 */
class Seo extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SeoManager::class;
    }
}
