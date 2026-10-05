<?php

declare(strict_types=1);

namespace Heaventree\Seo\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A 301/302 redirect rule. Ported from the first real migration's bespoke
 * Redirect model, generalized (status_code configurable, not hardcoded
 * 301 -- a host app may legitimately want a temporary 302 during a
 * staged rollout).
 */
class Redirect extends Model
{
    protected $table = 'heaventree_seo_redirects';

    protected $guarded = [];

    protected $casts = [
        'enabled' => 'boolean',
    ];

    /**
     * Same normalisation the WordPress Redirection plugin applied to
     * match_url, kept identical so rules imported from a WordPress
     * migration continue to match exactly as they did there: lowercase,
     * URL-decoded, no trailing slash except for the root.
     */
    public static function normalise(string $path): string
    {
        $path = strtolower(rawurldecode(parse_url($path, PHP_URL_PATH) ?? '/'));

        return $path === '/' ? '/' : rtrim($path, '/');
    }
}
