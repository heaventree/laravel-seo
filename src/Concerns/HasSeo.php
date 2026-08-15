<?php

declare(strict_types=1);

namespace Heaventree\Seo\Concerns;

use Heaventree\Seo\Models\SeoMeta;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Adds stored SEO meta to any Eloquent model.
 *
 * The row is created lazily — models without SEO values never write one,
 * so adding the trait to an existing table costs nothing until something
 * is actually saved.
 */
trait HasSeo
{
    public function seo(): MorphOne
    {
        return $this->morphOne(SeoMeta::class, 'seoable');
    }

    /**
     * Fetch the stored row, or a new unsaved one ready to be filled.
     */
    public function seoMeta(): SeoMeta
    {
        return $this->seo()->firstOrNew([]);
    }

    /**
     * Create or update this model's stored SEO values.
     *
     * @param array<string, mixed> $attributes
     */
    public function setSeo(array $attributes): SeoMeta
    {
        $meta = $this->seoMeta();
        $meta->fill($attributes);
        $this->seo()->save($meta);

        return $meta;
    }

    /**
     * Remove the stored row entirely, dropping this model back to computed
     * and inherited values.
     */
    public function clearSeo(): void
    {
        $this->seo()->delete();
    }

    protected static function bootHasSeo(): void
    {
        // Deleting a record must not orphan its SEO row. Skipped for soft
        // deletes so the values survive a restore.
        static::deleted(function ($model): void {
            $usesSoftDeletes = method_exists($model, 'isForceDeleting');

            if (! $usesSoftDeletes || $model->isForceDeleting()) {
                $model->seo()->delete();
            }
        });
    }
}
