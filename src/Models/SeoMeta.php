<?php

declare(strict_types=1);

namespace Heaventree\Seo\Models;

use Heaventree\Seo\SeoData;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One row of stored SEO values, attached polymorphically to any model.
 *
 * Polymorphic rather than per-model columns so pages, products, services,
 * categories and anything added later all share one schema — no migration
 * per model, and one place for the tooling to read and write.
 */
class SeoMeta extends Model
{
    protected $table = 'seo_meta';

    protected $guarded = [];

    protected $casts = [
        'noindex' => 'boolean',
        'nofollow' => 'boolean',
        'schema' => 'array',
    ];

    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }

    public function toSeoData(): SeoData
    {
        $schema = $this->schema ?? [];

        // schema_type/schema_data (the registered builder path) and a raw
        // 'schema' JSON-LD block are not mutually exclusive -- a record
        // can have both a typed Product schema AND a hand-written extra
        // block, so the built block is appended, never replacing what was
        // already stored.
        if ($this->schema_type) {
            $built = \Heaventree\Seo\Schema\SchemaRegistry::build($this->schema_type, $schema);
            if ($built !== null) {
                $schema = SeoData::make(['schema' => $schema])->schema;
                $schema[] = $built;
            }
        }

        return SeoData::make([
            'title' => $this->title,
            'description' => $this->description,
            'focus_keyword' => $this->focus_keyword,
            'canonical' => $this->canonical,
            // Only meaningful when explicitly set. A stored NULL must stay
            // null so it falls through to the next level of the chain,
            // rather than casting to false and shadowing a global default.
            'noindex' => isset($this->attributes['noindex']) ? (bool) $this->attributes['noindex'] : null,
            'nofollow' => isset($this->attributes['nofollow']) ? (bool) $this->attributes['nofollow'] : null,
            'og_title' => $this->og_title,
            'og_description' => $this->og_description,
            'og_image' => $this->og_image,
            'twitter_title' => $this->twitter_title,
            'twitter_description' => $this->twitter_description,
            'twitter_image' => $this->twitter_image,
            'schema' => $schema,
        ]);
    }
}
