<?php

declare(strict_types=1);

namespace Heaventree\Seo\Support;

use Heaventree\Seo\SeoManager;

/**
 * XML sitemaps built from config('heaventree-seo.sitemap.sources') --
 * each source is a callable query + a callable turning one record into
 * its absolute URL, generalized from the first real migration's
 * Page-specific builder so any model (pages, products, categories...)
 * can be a sitemap source without the package knowing its schema.
 *
 * A record is excluded when its resolved SeoData says noindex -- set
 * noindex on a page in Titles & Metas and it drops out of the sitemap
 * automatically, one place to configure it, not two.
 */
class SitemapBuilder
{
    public static function enabledNames(): array
    {
        if (! config('heaventree-seo.sitemap.enabled', false)) {
            return [];
        }

        return array_keys(config('heaventree-seo.sitemap.sources', []));
    }

    public static function index(): string
    {
        $base = rtrim((string) config('app.url'), '/');
        $xml = ['<?xml version="1.0" encoding="UTF-8"?>', '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];

        foreach (self::enabledNames() as $name) {
            $url = $base . str_replace('{name}', $name, config('heaventree-seo.sitemap.route_file', '/{name}-sitemap.xml'));
            $xml[] = "<sitemap><loc>" . self::escape($url) . "</loc></sitemap>";
        }

        $xml[] = '</sitemapindex>';

        return implode("\n", $xml);
    }

    public static function sitemap(string $name): ?string
    {
        $source = config("heaventree-seo.sitemap.sources.{$name}");
        if (! $source || ! config('heaventree-seo.sitemap.enabled', false)) {
            return null;
        }

        $records = call_user_func($source['query']);
        $urlFn = $source['url'];

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];

        foreach ($records as $record) {
            if (self::isNoindex($record)) {
                continue;
            }

            $url = call_user_func($urlFn, $record);
            $xml[] = '<url><loc>' . self::escape($url) . '</loc></url>';
        }

        $xml[] = '</urlset>';

        return implode("\n", $xml);
    }

    private static function isNoindex(mixed $record): bool
    {
        if (! is_object($record)) {
            return false;
        }

        try {
            return (bool) app(SeoManager::class)->for($record)->resolve()->noindex;
        } catch (\Throwable) {
            // A record type the resolution chain can't handle is treated
            // as indexable rather than silently dropped from the sitemap.
            return false;
        }
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_XML1, 'UTF-8');
    }
}
