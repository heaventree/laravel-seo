<?php

declare(strict_types=1);

namespace Heaventree\Seo;

/**
 * Resolved SEO values for a single page render.
 *
 * Every property is nullable and starts unset. The resolution chain walks
 * from highest priority to lowest, and each step only fills what is still
 * null — so a record can supply its own title while inheriting the global
 * OG image, which is how per-post / per-type / global layering is expected
 * to behave.
 */
class SeoData
{
    public ?string $title = null;
    public ?string $description = null;
    public ?string $focus_keyword = null;
    public ?string $canonical = null;

    public ?bool $noindex = null;
    public ?bool $nofollow = null;

    public ?string $og_title = null;
    public ?string $og_description = null;
    public ?string $og_image = null;
    public ?string $og_type = null;
    public ?string $og_site_name = null;
    public ?string $og_locale = null;

    public ?string $twitter_title = null;
    public ?string $twitter_description = null;
    public ?string $twitter_image = null;
    public ?string $twitter_card = null;
    public ?string $twitter_site = null;

    /** @var array<int, array<string, mixed>> JSON-LD blocks, rendered one <script> each. */
    public array $schema = [];

    /**
     * Title template applied at render time (e.g. "%%title%% %%sep%% %%sitename%%").
     * Kept separate from $title so the raw title stays available to tokens.
     */
    public ?string $title_template = null;

    /** @var array<string, string|null> Extra tokens available to the title template. */
    public array $tokens = [];

    /**
     * @param array<string, mixed> $attributes
     */
    public static function make(array $attributes = []): self
    {
        $data = new self();

        foreach ($attributes as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            if ($key === 'schema') {
                $data->schema = self::normaliseSchema($value);
                continue;
            }

            if ($key === 'tokens') {
                $data->tokens = is_array($value) ? $value : [];
                continue;
            }

            if (property_exists($data, $key)) {
                $data->{$key} = $value;
            }
        }

        return $data;
    }

    /**
     * Fill any property still null on this instance from $other.
     *
     * Schema blocks accumulate rather than overwrite — a record's Product
     * schema and a global Organization schema should both end up on the
     * page, not compete.
     */
    public function mergeMissing(self $other): self
    {
        foreach (get_object_vars($other) as $key => $value) {
            if ($key === 'schema') {
                foreach ($value as $block) {
                    $this->schema[] = $block;
                }
                continue;
            }

            if ($key === 'tokens') {
                $this->tokens += $value;
                continue;
            }

            if ($this->{$key} === null && $value !== null) {
                $this->{$key} = $value;
            }
        }

        return $this;
    }

    /**
     * Social fields fall back to their general counterparts, and Twitter
     * falls back to Open Graph before that — matching how the major SEO
     * plugins behave, so a single title/description populates all three
     * surfaces unless deliberately overridden.
     */
    public function withSocialFallbacks(): self
    {
        $clone = clone $this;

        $clone->og_title ??= $clone->title;
        $clone->og_description ??= $clone->description;

        $clone->twitter_title ??= $clone->og_title;
        $clone->twitter_description ??= $clone->og_description;
        $clone->twitter_image ??= $clone->og_image;

        return $clone;
    }

    /**
     * @param mixed $value
     * @return array<int, array<string, mixed>>
     */
    private static function normaliseSchema(mixed $value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($value) || $value === []) {
            return [];
        }

        // A single associative block is wrapped so callers can pass either
        // one schema object or a list of them.
        return array_is_list($value) ? $value : [$value];
    }
}
