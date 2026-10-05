<?php

declare(strict_types=1);

namespace Heaventree\Seo\Support;

/**
 * robots.txt, generated from the host app's settings_resolver (same
 * resolver used for title templates etc) under a 'robots_txt' key, or
 * the config default template when nothing is stored yet.
 */
class RobotsBuilder
{
    public static function template(): string
    {
        $resolved = self::resolved();
        $stored = trim((string) ($resolved['robots_txt'] ?? ''));

        return $stored !== '' ? $stored : config('heaventree-seo.robots.default_template');
    }

    public static function build(): string
    {
        $sitemapUrl = url(config('heaventree-seo.sitemap.route_index', '/sitemap_index.xml'));
        $txt = str_replace('{sitemap_url}', $sitemapUrl, self::template());

        if (! config('heaventree-seo.sitemap.enabled', false)) {
            $txt = (string) preg_replace('/^\s*Sitemap:.*$\R?/mi', '', $txt);
        }

        return rtrim(str_replace("\r\n", "\n", $txt)) . "\n";
    }

    private static function resolved(): array
    {
        $resolver = config('heaventree-seo.settings_resolver');

        return $resolver ? (array) call_user_func($resolver) : [];
    }
}
