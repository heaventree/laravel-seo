<?php

declare(strict_types=1);

namespace Heaventree\Seo\Support;

use Heaventree\Seo\Renderers\ArrayRenderer;
use Heaventree\Seo\SeoManager;

/**
 * Per-record SEO checks, generalized from the first real migration's
 * Page-specific analysis (which parsed its own imported-HTML <head> --
 * this version works off the resolved SeoData instead, so it applies to
 * any model using HasSeo, not just one with an imported head_html
 * column). Recommendations based on common SEO practice, not a ranking
 * guarantee -- same disclaimer the original carried.
 *
 * Each check: ['id', 'status' => good|ok|bad, 'message'].
 */
class SeoAnalysis
{
    public static function checks(mixed $record, ?string $bodyHtml = null): array
    {
        $resolved = app(SeoManager::class)->for($record)->resolve();
        $array = (new ArrayRenderer(app('config')))->render($resolved);
        $checks = [];

        $titleLen = mb_strlen($array['title'] ?? '');
        $checks[] = [
            'id' => 'title_length',
            'status' => $titleLen === 0 ? 'bad' : ($titleLen > 60 ? 'ok' : 'good'),
            'message' => $titleLen === 0
                ? 'No title resolved.'
                : ($titleLen > 60 ? "Title is {$titleLen} characters -- may be truncated in search results (recommended <=60)." : "Title is {$titleLen} characters."),
        ];

        $descLen = mb_strlen($array['description'] ?? '');
        $checks[] = [
            'id' => 'description_length',
            'status' => $descLen === 0 ? 'bad' : ($descLen < 120 || $descLen > 155 ? 'ok' : 'good'),
            'message' => $descLen === 0
                ? 'No meta description resolved.'
                : "Description is {$descLen} characters (recommended 120-155).",
        ];

        $checks[] = [
            'id' => 'indexable',
            'status' => ($array['robots'] ?? '') === 'noindex, nofollow' ? 'bad' : 'good',
            'message' => 'Robots directive: ' . ($array['robots'] ?? 'index, follow'),
        ];

        if ($bodyHtml !== null) {
            $imgCount = preg_match_all('#<img\b[^>]*>#i', $bodyHtml, $imgs) ? count($imgs[0]) : 0;
            $noAlt = $imgCount > 0 ? count(array_filter($imgs[0], fn ($tag) => ! preg_match('#\balt\s*=\s*["\'][^"\']*["\']#i', $tag) || preg_match('#\balt\s*=\s*["\']\s*["\']#i', $tag))) : 0;

            $checks[] = [
                'id' => 'image_alt_text',
                'status' => $imgCount === 0 ? 'good' : ($noAlt === 0 ? 'good' : ($noAlt === $imgCount ? 'bad' : 'ok')),
                'message' => $imgCount === 0
                    ? 'No images on this page.'
                    : ($noAlt === 0 ? "All {$imgCount} image(s) have alt text." : "{$noAlt} of {$imgCount} image(s) have no alt text."),
            ];

            $h1Count = preg_match_all('#<h1\b[^>]*>#i', $bodyHtml);
            $checks[] = [
                'id' => 'h1_heading',
                'status' => $h1Count === 1 ? 'good' : ($h1Count === 0 ? 'bad' : 'ok'),
                'message' => $h1Count === 1 ? 'Exactly one H1 heading.' : "{$h1Count} H1 heading(s) found (recommended exactly 1).",
            ];
        }

        return $checks;
    }
}
