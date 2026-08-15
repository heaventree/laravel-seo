<?php

declare(strict_types=1);

namespace Heaventree\Seo\Support;

use Heaventree\Seo\SeoData;

/**
 * Expands %%token%% placeholders in a title template.
 *
 * The token syntax deliberately matches the convention used by the major
 * WordPress SEO plugins (%%title%% %%sep%% %%sitename%%). Keeping the same
 * shape across platforms means a title template can be read, audited and
 * migrated without translation, which is the whole point of sharing one
 * working model across WordPress, Laravel and everything after it.
 */
class TitleTemplate
{
    /**
     * @param array<string, string|null> $extra
     */
    public static function expand(?string $template, SeoData $data, string $separator, ?string $siteName, array $extra = []): ?string
    {
        if ($template === null || $template === '') {
            return $data->title;
        }

        $tokens = array_merge([
            'title' => $data->title,
            'sitename' => $siteName,
            'sep' => $separator,
            'description' => $data->description,
            'currentyear' => date('Y'),
            'currentdate' => date('Y-m-d'),
        ], $data->tokens, $extra);

        $expanded = preg_replace_callback(
            '/%%([a-z0-9_]+)%%/i',
            static fn (array $match): string => (string) ($tokens[strtolower($match[1])] ?? ''),
            $template
        );

        return self::tidy((string) $expanded, $separator);
    }

    /**
     * Collapse the whitespace and dangling separators left behind when a
     * token resolves to nothing — an unset site name should not leave a
     * title ending in " | ".
     */
    protected static function tidy(string $value, string $separator): string
    {
        $escaped = preg_quote($separator, '/');

        $value = (string) preg_replace('/\s+/', ' ', $value);
        $value = (string) preg_replace('/(\s*' . $escaped . '\s*){2,}/', ' ' . $separator . ' ', $value);
        $value = (string) preg_replace('/^\s*' . $escaped . '\s*/', '', $value);
        $value = (string) preg_replace('/\s*' . $escaped . '\s*$/', '', $value);

        return trim($value);
    }
}
