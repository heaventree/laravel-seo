# Heaventree SEO for Laravel

Per-model SEO storage, title templates, Open Graph, Twitter cards,
structured data, and headless JSON output — the storage and rendering
layer SEOPress provides on WordPress, for Laravel.

Proprietary — see [LICENSE.md](LICENSE.md).

## Status: v0.2.0 — admin UI

Built to the specification in the AI SEO MCP repo
(`docs/laravel-seo-package-spec.md`), which records the audit of eight
existing Laravel SEO packages and the findings from two live Heaventree
Laravel sites that motivated it.

Shipped in v0.1.0:

- Polymorphic `seo_meta` storage + `HasSeo` trait
- Five-level resolution chain
- Title templates with `%%token%%` syntax
- Blade rendering (`@seo`)
- Headless JSON/array output
- Multiple JSON-LD blocks per page
- Social fallbacks (Twitter inherits Open Graph inherits general)

Shipped in v0.2.0 — the piece that actually matters for FADO/DAI: a
per-record SEO editor that needs no developer and no deploy.

- List + edit views per registered model, with live character counters
  against the 60/155-char guidance
- Standalone, pre-compiled Tailwind stylesheet (`public/vendor/heaventree-seo/app.css`,
  built via the real Tailwind CLI against this package's own views —
  no CDN, no dependency on the host app's build, no Filament/Livewire)
- Routes registered only when explicitly enabled in config, with model
  access restricted to a config-registered allowlist (never instantiates
  a class named directly in the URL)
- **No default auth middleware** — see *Security* below, this needs your
  attention before deploying

**Known limitation**: `noindex`/`nofollow` are stored tri-state (`null` =
inherit, `true`/`false` = explicit), but the current checkbox UI is
binary — an unchecked box can't yet distinguish "explicitly allow
indexing" from "no opinion, inherit the default." Both display
unchecked. A proper tri-state control is a small follow-up, not done yet.

Not yet built: sitemaps, redirects, MCP adapter. See *Roadmap* below.

## Security

The admin routes are **not protected by any auth middleware by default**
— `config('heaventree-seo.admin.middleware')` is `['web']` only. This
package has no way to know which auth guard a host app uses (DAI and
FADO already differ), so it refuses to guess. **You must add your own**
before setting `admin.enabled` to `true`:

```php
'middleware' => ['web', 'auth', 'can:manage-seo'],
// or, for a named guard:
'middleware' => ['web', 'auth:admin'],
```

Left unset, these routes are reachable by anyone who finds the URL.

## Install

```bash
composer require heaventree/laravel-seo
php artisan migrate
php artisan vendor:publish --tag=heaventree-seo-config
```

## Usage

Add the trait to any model:

```php
use Heaventree\Seo\Concerns\HasSeo;

class Product extends Model
{
    use HasSeo;
}
```

Render in your layout:

```blade
<head>
    @seo($product)
</head>
```

Or without a model, using values set in the controller:

```php
Seo::title('Our Services')->description('...');
```

```blade
<head>
    @seo
</head>
```

### Storing values

```php
$product->setSeo([
    'title'       => 'Sterling Silver Claddagh Ring',
    'description' => 'Handcrafted in Dublin. Free Irish delivery.',
    'og_image'    => '/img/claddagh-og.jpg',
]);
```

### Computed fallbacks

A model can derive its own defaults without storing a row — useful for
large catalogues where most records will never be individually optimised:

```php
use Heaventree\Seo\Contracts\ProvidesSeoData;
use Heaventree\Seo\SeoData;

class Product extends Model implements ProvidesSeoData
{
    use HasSeo;

    public function toSeoData(): SeoData
    {
        return SeoData::make([
            'title'       => $this->name,
            'description' => $this->short_description,
            'og_image'    => $this->primaryImage?->url,
        ]);
    }
}
```

Stored values outrank computed ones. If someone has taken the trouble to
write a title, a derived fallback must not silently win.

## Resolution chain

Highest priority first. Each field resolves independently, so a record can
override one value and inherit the rest.

| | Source |
|---|---|
| 1 | Runtime override — `Seo::title('...')` |
| 2 | Stored row — the model's `seo_meta` record |
| 3 | Computed — the model's `toSeoData()` |
| 4 | Model template — per-model-class defaults in config |
| 5 | Global defaults — config, or the app's own settings store |

`noindex` and `nofollow` are stored nullable on purpose: a stored `NULL`
means *inherit*, which is different from an explicit `false`. An explicit
`false` on a record correctly beats a global `true`.

## Title templates

Tokens use the same `%%token%%` convention as the major WordPress SEO
plugins, so a template can be read, audited and migrated between platforms
without translation:

```php
'title_template' => '%%title%% %%sep%% %%sitename%%',
```

Built in: `%%title%%`, `%%sitename%%`, `%%sep%%`, `%%description%%`,
`%%currentyear%%`, `%%currentdate%%`. Tokens resolving to nothing are
tidied away — an unset site name won't leave a title ending in `" | "`.

Per-model templates:

```php
'templates' => [
    App\Models\Product::class => [
        'title_template' => '%%title%% %%sep%% Buy Online %%sep%% %%sitename%%',
        'og_type'        => 'product',
    ],
],
```

## Headless output

The same resolved values as an array or JSON, for an Astro, React or
Inertia frontend to render itself:

```php
return response()->json([
    'seo'     => Seo::for($product)->toArray(),
    'product' => $product,
]);
```

This matters more than it looks. In a headless setup the CMS stops
rendering the page, so meta can be perfectly stored and still never reach
the browser if the frontend never asks for it — and nothing on the backend
can detect that. Both render paths run the identical resolution chain, so
a Blade site and a headless frontend cannot drift apart.

## Existing sites with their own settings tables

Sites already storing site-wide SEO values can point a resolver at them
rather than duplicating into config:

```php
'settings_resolver' => fn () => [
    'title_template' => \App\Models\Setting::get('meta_title'),
    'description'    => \App\Models\Setting::get('meta_description'),
    'twitter_site'   => \App\Models\Setting::get('twitter_handle'),
],
```

Deliberately a callable rather than a table name — existing Heaventree
Laravel sites store settings in incompatible shapes, so the host
application supplies the lookup instead of the package assuming one.

## Admin UI

Disabled by default. Enable it and register which models are manageable:

```php
// config/heaventree-seo.php
'admin' => [
    'enabled' => true,
    'route_prefix' => 'admin/seo',
    'middleware' => ['web', 'auth', 'can:manage-seo'], // see Security above
    'models' => [
        'products' => [
            'label' => 'Products',
            'model' => \App\Models\Product::class,
            'title_column' => 'name',
            'search_columns' => ['name'],
        ],
        'pages' => [
            'label' => 'Pages',
            'model' => \App\Models\CmsPage::class,
            'title_column' => 'title',
            'search_columns' => ['title', 'slug'],
        ],
    ],
],
```

Then publish the compiled stylesheet:

```bash
php artisan vendor:publish --tag=heaventree-seo-assets
```

`/admin/seo/products` lists every product with its stored SEO status
(Set / Partial / Inherited); `/admin/seo/products/{id}/edit` is the form.
Views are publishable (`--tag=heaventree-seo-views`) if a site wants to
fold the UI into its own admin layout instead of the standalone one.

## Retrofitting an existing site

Both audited sites render via a layout using `@yield('title')` /
`@yield('meta_description')`, overridden per page with `@section(...)`.
Migrating is incremental:

1. Add the migration and the trait to the models that need SEO.
2. Replace the layout's manual `<title>` / `<meta>` block with `@seo`.
3. Move hardcoded `@section('title', ...)` values into stored rows, or
   into a model's `toSeoData()` where they were derived anyway.

Pages not yet migrated keep working — `@seo` falls back to global
defaults, so the layout can be switched over before every page has been
moved.

## Verifying

`tests/logic-harness.php` exercises the resolution chain, social
fallbacks, schema accumulation, title-template expansion, escaping and
both renderers. No framework or dependencies required:

```bash
php tests/logic-harness.php
```

## Roadmap

| | Status |
|---|---|
| Storage, trait, resolution chain | done |
| Blade + headless rendering | done |
| Title templates | done |
| Admin UI (list + edit, per record) | done |
| Tri-state noindex/nofollow control | next — small, current checkbox UI is a known simplification |
| Schema presets (LocalBusiness, Product, Article, FAQ, Breadcrumb) | planned |
| Sitemaps | planned |
| Redirects | planned |
| MCP adapter | planned — exposes the same tool contract as the WordPress plugin |
