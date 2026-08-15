<?php

declare(strict_types=1);

namespace Heaventree\Seo;

use Heaventree\Seo\Concerns\HasSeo;
use Heaventree\Seo\Contracts\ProvidesSeoData;
use Heaventree\Seo\Renderers\ArrayRenderer;
use Heaventree\Seo\Renderers\HtmlRenderer;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Database\Eloquent\Model;

/**
 * Resolves SEO values for the current request and hands them to a renderer.
 *
 * Resolution order, highest priority first:
 *
 *   1. Runtime overrides  — Seo::title('...') in a controller or view
 *   2. Stored row         — the model's saved seo_meta record
 *   3. Computed defaults  — the model's own toSeoData(), if it implements
 *                           ProvidesSeoData
 *   4. Model template     — per-model-class defaults from config
 *   5. Global defaults    — site-wide config, optionally sourced from the
 *                           host application's own settings store
 *
 * Stored values deliberately outrank computed ones: if someone has taken
 * the trouble to write a title, a derived fallback must not silently win.
 * Each field resolves independently, so a record can override one value
 * and inherit the rest.
 */
class SeoManager
{
    protected SeoData $overrides;

    protected ?Model $model = null;

    public function __construct(protected Config $config)
    {
        $this->overrides = new SeoData();
    }

    /**
     * Bind a model to this request's SEO context.
     */
    public function for(?Model $model): self
    {
        $this->model = $model;

        return $this;
    }

    public function title(string $value): self
    {
        $this->overrides->title = $value;

        return $this;
    }

    public function description(string $value): self
    {
        $this->overrides->description = $value;

        return $this;
    }

    public function canonical(string $value): self
    {
        $this->overrides->canonical = $value;

        return $this;
    }

    public function image(string $value): self
    {
        $this->overrides->og_image = $value;

        return $this;
    }

    public function noindex(bool $value = true): self
    {
        $this->overrides->noindex = $value;

        return $this;
    }

    public function nofollow(bool $value = true): self
    {
        $this->overrides->nofollow = $value;

        return $this;
    }

    /**
     * Append a JSON-LD block. Multiple blocks are supported and each is
     * rendered in its own script tag.
     *
     * @param array<string, mixed> $schema
     */
    public function schema(array $schema): self
    {
        $this->overrides->schema[] = $schema;

        return $this;
    }

    /**
     * Set any supported field directly.
     *
     * @param array<string, mixed> $attributes
     */
    public function set(array $attributes): self
    {
        $this->overrides->mergeMissing(SeoData::make($attributes));

        // mergeMissing only fills gaps; an explicit set() should win.
        foreach ($attributes as $key => $value) {
            if ($key !== 'schema' && $key !== 'tokens' && property_exists($this->overrides, $key)) {
                $this->overrides->{$key} = $value;
            }
        }

        return $this;
    }

    /**
     * Walk the chain and produce the final values for this request.
     */
    public function resolve(): SeoData
    {
        $data = clone $this->overrides;

        if ($this->model !== null) {
            if ($this->modelHasStoredSeo($this->model)) {
                $stored = $this->model->seo;

                if ($stored !== null) {
                    $data->mergeMissing($stored->toSeoData());
                }
            }

            if ($this->model instanceof ProvidesSeoData) {
                $data->mergeMissing($this->model->toSeoData());
            }

            $data->mergeMissing($this->modelTemplate($this->model));
        }

        $data->mergeMissing($this->globalDefaults());

        return $data->withSocialFallbacks();
    }

    public function render(): string
    {
        return (new HtmlRenderer($this->config))->render($this->resolve());
    }

    /**
     * Resolved values as a plain array, for a decoupled frontend to render
     * itself. Same resolution chain as render(), so a headless site and a
     * Blade site cannot drift apart.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return (new ArrayRenderer($this->config))->render($this->resolve());
    }

    public function toJson(int $flags = 0): string
    {
        return (string) json_encode($this->toArray(), $flags | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Discard request state. Bound as a scoped instance in the container,
     * so this matters mainly for long-running workers (Octane, queues).
     */
    public function reset(): self
    {
        $this->overrides = new SeoData();
        $this->model = null;

        return $this;
    }

    protected function modelHasStoredSeo(Model $model): bool
    {
        return in_array(HasSeo::class, class_uses_recursive($model), true);
    }

    protected function modelTemplate(Model $model): SeoData
    {
        $templates = (array) $this->config->get('heaventree-seo.templates', []);
        $template = $templates[$model::class] ?? null;

        if (! is_array($template)) {
            return new SeoData();
        }

        return SeoData::make($template)
            ->mergeMissing(SeoData::make(['tokens' => $this->modelTokens($model)]));
    }

    /**
     * Token values a title template can reference for this model.
     *
     * @return array<string, string|null>
     */
    protected function modelTokens(Model $model): array
    {
        $tokens = [];

        foreach (['title', 'name', 'heading'] as $attribute) {
            $value = $model->getAttribute($attribute);

            if (is_string($value) && $value !== '') {
                $tokens['title'] = $value;
                break;
            }
        }

        return $tokens;
    }

    protected function globalDefaults(): SeoData
    {
        $defaults = (array) $this->config->get('heaventree-seo.defaults', []);

        // Sites already storing SEO values in their own settings table can
        // point a resolver at it rather than duplicating them into config.
        // Deliberately not assuming a settings schema — the two audited
        // Heaventree Laravel sites store site-wide values in incompatible
        // shapes, so the host application supplies the lookup.
        $resolver = $this->config->get('heaventree-seo.settings_resolver');

        if (is_callable($resolver)) {
            $fromSettings = $resolver();

            if (is_array($fromSettings)) {
                $defaults = array_merge($defaults, array_filter(
                    $fromSettings,
                    static fn ($value) => $value !== null && $value !== ''
                ));
            }
        }

        return SeoData::make($defaults);
    }
}
