<?php

declare(strict_types=1);

namespace Heaventree\Seo\Renderers;

use Heaventree\Seo\SeoData;
use Illuminate\Contracts\Config\Repository as Config;

/**
 * Renders the complete head block for a traditional Blade-rendered site.
 *
 * Built on top of ArrayRenderer rather than resolving separately, so the
 * HTML a Blade site serves and the JSON a headless frontend consumes can
 * never disagree about what the SEO values actually are.
 */
class HtmlRenderer
{
    public function __construct(protected Config $config)
    {
    }

    public function render(SeoData $data): string
    {
        $resolved = (new ArrayRenderer($this->config))->render($data);

        $lines = [];

        if (! empty($resolved['title'])) {
            $lines[] = '<title>' . $this->escape($resolved['title']) . '</title>';
        }

        if (! empty($resolved['description'])) {
            $lines[] = $this->meta('name', 'description', $resolved['description']);
        }

        $lines[] = $this->meta('name', 'robots', $resolved['robots']);

        if (! empty($resolved['canonical'])) {
            $lines[] = '<link rel="canonical" href="' . $this->escape($resolved['canonical']) . '">';
        }

        foreach ($resolved['openGraph'] as $key => $value) {
            $lines[] = $this->meta('property', 'og:' . $this->ogProperty($key), $value);
        }

        foreach ($resolved['twitter'] as $key => $value) {
            $lines[] = $this->meta('name', 'twitter:' . $key, $value);
        }

        foreach ($resolved['schema'] as $block) {
            $json = json_encode(
                $block,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            );

            if ($json !== false) {
                $lines[] = '<script type="application/ld+json">' . $json . '</script>';
            }
        }

        return implode("\n", $lines);
    }

    protected function meta(string $attribute, string $name, string $content): string
    {
        return sprintf(
            '<meta %s="%s" content="%s">',
            $attribute,
            $this->escape($name),
            $this->escape($content)
        );
    }

    /**
     * The array shape uses camelCase keys for a JS-facing consumer; Open
     * Graph itself expects snake_case property names.
     */
    protected function ogProperty(string $key): string
    {
        return match ($key) {
            'siteName' => 'site_name',
            default => $key,
        };
    }

    protected function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
