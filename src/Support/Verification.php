<?php

declare(strict_types=1);

namespace Heaventree\Seo\Support;

/**
 * Search-engine verification <meta> tags. A host app's layout calls
 * Verification::tags() directly in its <head> -- deliberately not folded
 * into HtmlRenderer, since these are site-wide, not per-page SeoData.
 */
class Verification
{
    private const NAMES = [
        'google' => 'google-site-verification',
        'bing' => 'msvalidate.01',
        'yandex' => 'yandex-verification',
        'pinterest' => 'p:domain_verify',
        'facebook' => 'facebook-domain-verification',
    ];

    public static function tags(): string
    {
        $values = config('heaventree-seo.verification', []);
        $out = [];

        foreach (self::NAMES as $key => $metaName) {
            $code = trim((string) ($values[$key] ?? ''));
            if ($code === '') {
                continue;
            }

            // Accept either the bare code or the whole <meta> tag as
            // copied from the search engine's own instructions.
            if (preg_match('#content=["\']([^"\']+)["\']#i', $code, $m)) {
                $code = $m[1];
            }

            $out[] = '<meta name="' . $metaName . '" content="' . htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
        }

        return implode("\n", $out);
    }
}
