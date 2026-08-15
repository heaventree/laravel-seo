<?php

declare(strict_types=1);

namespace Heaventree\Seo\Renderers;

use Heaventree\Seo\SeoData;
use Heaventree\Seo\Support\TitleTemplate;
use Illuminate\Contracts\Config\Repository as Config;

/**
 * Resolved SEO values as a plain array, for a decoupled frontend (Astro,
 * React, Inertia) to render in its own head.
 *
 * This exists because in a headless setup the CMS stops rendering the
 * page: meta can be perfectly stored and still never reach the browser if
 * the frontend never asks for it. Emitting the same resolved values the
 * Blade renderer would have used keeps one source of truth for both, so a
 * site can move to headless without its SEO silently going missing.
 */
class ArrayRenderer
{
    public function __construct(protected Config $config)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function render(SeoData $data): array
    {
        $separator = (string) $this->config->get('heaventree-seo.separator', '|');
        $siteName = $this->config->get('heaventree-seo.site_name');

        $title = TitleTemplate::expand(
            $data->title_template,
            $data,
            $separator,
            is_string($siteName) ? $siteName : null
        );

        return [
            'title' => $title,
            'description' => $data->description,
            'canonical' => $data->canonical,
            'robots' => $this->robots($data),
            'focus_keyword' => $data->focus_keyword,
            'openGraph' => array_filter([
                'title' => $data->og_title,
                'description' => $data->og_description,
                'image' => $data->og_image,
                'type' => $data->og_type ?? $this->config->get('heaventree-seo.defaults.og_type', 'website'),
                'siteName' => $data->og_site_name ?? $siteName,
                'locale' => $data->og_locale ?? $this->config->get('heaventree-seo.defaults.og_locale'),
                'url' => $data->canonical,
            ], static fn ($value) => $value !== null && $value !== ''),
            'twitter' => array_filter([
                'card' => $data->twitter_card ?? $this->config->get('heaventree-seo.defaults.twitter_card', 'summary_large_image'),
                'title' => $data->twitter_title,
                'description' => $data->twitter_description,
                'image' => $data->twitter_image,
                'site' => $data->twitter_site ?? $this->config->get('heaventree-seo.defaults.twitter_site'),
            ], static fn ($value) => $value !== null && $value !== ''),
            'schema' => $data->schema,
        ];
    }

    protected function robots(SeoData $data): string
    {
        return implode(', ', [
            $data->noindex ? 'noindex' : 'index',
            $data->nofollow ? 'nofollow' : 'follow',
        ]);
    }
}
