<?php

declare(strict_types=1);

namespace Heaventree\Seo\Support;

/**
 * Site-wide alt-text coverage, config-driven for the same reason as
 * settings_resolver -- every host app's media table differs, so this
 * package can't own the query. config('heaventree-seo.alt_text.sources')
 * each return [total, missing, sample of up to 20 missing paths].
 *
 * This exists specifically because "migrate without losing SEO" needs a
 * way to SEE what didn't carry over, not just a place to fix it once
 * found.
 */
class AltTextAuditor
{
    /**
     * @return array<string, array{label: string, total: int, missing: int, sample: array<int, string>}>
     */
    public static function audit(): array
    {
        $out = [];

        foreach (config('heaventree-seo.alt_text.sources', []) as $key => $source) {
            [$total, $missing, $sample] = call_user_func($source['audit']);
            $out[$key] = [
                'label' => $source['label'] ?? $key,
                'total' => $total,
                'missing' => $missing,
                'sample' => $sample,
            ];
        }

        return $out;
    }
}
