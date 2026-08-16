<?php

declare(strict_types=1);

namespace Heaventree\Seo\Http\Controllers;

use Heaventree\Seo\SeoData;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * List + edit views for per-record SEO meta.
 *
 * Deliberately does not manage global/template defaults -- those already
 * have a home in the host app's own settings admin (both audited sites
 * have one), and duplicating that here would create two places to edit
 * the same value. This controller's whole job is turning "hardcoded in a
 * Blade @section" into "stored, and editable without a deploy" for
 * individual records -- the gap the audit actually found.
 */
class SeoAdminController
{
    public function __construct(protected Config $config)
    {
    }

    public function index(Request $request, string $type): View
    {
        $entry = $this->resolveType($type);

        $query = $entry['model']::query();

        $search = trim((string) $request->get('q', ''));
        if ($search !== '' && ! empty($entry['search_columns'])) {
            $query->where(function ($q) use ($entry, $search): void {
                foreach ($entry['search_columns'] as $column) {
                    $q->orWhere($column, 'like', '%' . $search . '%');
                }
            });
        }

        $records = $query
            ->with('seo')
            ->orderBy($entry['title_column'])
            ->paginate((int) $this->config->get('heaventree-seo.admin.per_page', 25))
            ->withQueryString();

        return view('heaventree-seo::index', [
            'type' => $type,
            'entry' => $entry,
            'records' => $records,
            'search' => $search,
            'models' => $this->config->get('heaventree-seo.admin.models', []),
        ]);
    }

    public function edit(string $type, int|string $id): View
    {
        $entry = $this->resolveType($type);
        $record = $entry['model']::query()->with('seo')->findOrFail($id);

        return view('heaventree-seo::edit', [
            'type' => $type,
            'entry' => $entry,
            'record' => $record,
            'meta' => $record->seoMeta(),
        ]);
    }

    public function update(Request $request, string $type, int|string $id): RedirectResponse
    {
        $entry = $this->resolveType($type);
        $record = $entry['model']::query()->findOrFail($id);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'focus_keyword' => ['nullable', 'string', 'max:255'],
            'canonical' => ['nullable', 'url', 'max:2048'],
            'noindex' => ['nullable', 'boolean'],
            'nofollow' => ['nullable', 'boolean'],
            'og_title' => ['nullable', 'string', 'max:255'],
            'og_description' => ['nullable', 'string', 'max:500'],
            'og_image' => ['nullable', 'string', 'max:2048'],
            'twitter_title' => ['nullable', 'string', 'max:255'],
            'twitter_description' => ['nullable', 'string', 'max:500'],
            'twitter_image' => ['nullable', 'string', 'max:2048'],
            'schema_json' => ['nullable', 'string'],
        ]);

        $schema = null;
        if (! empty($validated['schema_json'])) {
            $decoded = json_decode($validated['schema_json'], true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return back()
                    ->withErrors(['schema_json' => 'Schema must be valid JSON: ' . json_last_error_msg()])
                    ->withInput();
            }

            $schema = $decoded;
        }

        // Checkboxes that are unchecked simply never appear in the
        // request, which is indistinguishable from "not set" -- so an
        // unchecked box must explicitly write false, not be skipped.
        $attributes = [
            'title' => $validated['title'] ?? null,
            'description' => $validated['description'] ?? null,
            'focus_keyword' => $validated['focus_keyword'] ?? null,
            'canonical' => $validated['canonical'] ?? null,
            'noindex' => $request->boolean('noindex'),
            'nofollow' => $request->boolean('nofollow'),
            'og_title' => $validated['og_title'] ?? null,
            'og_description' => $validated['og_description'] ?? null,
            'og_image' => $validated['og_image'] ?? null,
            'twitter_title' => $validated['twitter_title'] ?? null,
            'twitter_description' => $validated['twitter_description'] ?? null,
            'twitter_image' => $validated['twitter_image'] ?? null,
            'schema' => $schema,
        ];

        $record->setSeo($attributes);

        return redirect()
            ->route('heaventree-seo.edit', ['type' => $type, 'id' => $id])
            ->with('heaventree-seo-status', 'Saved.');
    }

    public function destroy(string $type, int|string $id): RedirectResponse
    {
        $entry = $this->resolveType($type);
        $record = $entry['model']::query()->findOrFail($id);
        $record->clearSeo();

        return redirect()
            ->route('heaventree-seo.index', ['type' => $type])
            ->with('heaventree-seo-status', 'Reset to inherited defaults.');
    }

    /**
     * @return array{label: string, model: class-string, title_column: string, search_columns: array<int, string>}
     */
    protected function resolveType(string $type): array
    {
        $models = (array) $this->config->get('heaventree-seo.admin.models', []);

        // $type comes straight from the route -- resolving only against
        // config keys (never instantiating a class the URL names
        // directly) is what stops this from being an arbitrary-model
        // read/write endpoint.
        if (! array_key_exists($type, $models) || ! is_array($models[$type])) {
            throw new NotFoundHttpException("Unknown SEO-managed type: {$type}");
        }

        $entry = $models[$type];
        $entry['search_columns'] ??= [];

        return $entry;
    }
}
