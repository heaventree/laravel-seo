# LV SEO Plugin

**This is the one Laravel SEO plugin.** Every LV site — new builds and WordPress migrations alike — references this repo and only this repo for SEO. If you find another "laravel-seo-*" storage/rendering package anywhere in the Heaventree org, it's stale; this is the one that's current.

Per-model SEO storage, title templates, Open Graph, Twitter cards, pluggable structured data, XML sitemaps, redirects, robots.txt, alt-text auditing, and an admin dashboard — the SEOPress equivalent for Laravel. Separate concern from [`laravel-seo-mcp`](https://github.com/heaventree/laravel-seo-mcp), which is the AI/MCP tool layer that calls into this package (same split as AI SEO MCP → SEOPress on the WordPress side) — this repo has no AI/MCP code of its own.

MIT licensed — see [LICENSE](LICENSE).

## Status: v0.3.0

Generalized from the first real WordPress→Laravel migration (johnkeoghs.ie)'s bespoke SEO system — built by Heaventree's own dev team during that migration, confirmed theirs to reuse. That system turned out to already be SEOPress-equivalent (redirects, sitemaps, robots.txt, schema, content analysis, alt-text coverage all present and working); this version generalizes it out of one site into the shared package rather than copy-pasting it into every future migration.

Shipped in v0.1.0/v0.2.0:

- Polymorphic `seo_meta` storage + `HasSeo` trait, five-level resolution chain
- Title templates, Blade rendering (`@seo`), headless JSON output
- Admin UI: list + edit per registered model

Shipped in v0.3.0 — closing the SEOPress-parity gap:

- **Redirects** — `Redirect` model + `seo-redirects` middleware alias, admin CRUD screen. Same path-normalization rule WordPress's Redirection plugin used, so rules carried over from a migration match exactly as they did there.
- **XML sitemaps** — config-registered sources (any model, not just pages), a record drops out automatically when its resolved SeoData says `noindex`.
- **robots.txt** — settings-driven, editable via the same `settings_resolver` callable used for title templates.
- **Pluggable schema types** — `Heaventree\Seo\Contracts\SchemaType`, three built in: `local_business` (generalized from the Restaurant-only original), `product`, `category` (new — the original site had neither, being a single-location restaurant with no catalog). A host app registers its own alongside or instead.
- **Alt-text auditor** — config-driven coverage report (total/missing/sample), because "don't destroy years of SEO on migration" needs a way to *see* what didn't carry over, not just a place to fix it once found.
- **Search-engine verification meta tags** (Google/Bing/Yandex/Pinterest/Facebook).
- **Site-wide noindex** ("discourage search engines"), bound to the app URL it was enabled for so a copied database can't silently carry it into production.

**Known limitation, unchanged from v0.2.0**: `noindex`/`nofollow`'s tri-state storage (`null` = inherit) isn't yet reflected in the edit-screen checkbox UI.

## Security

Same as before — admin routes are **not protected by any auth middleware by default**. Add your own before enabling:

```php
'middleware' => ['web', 'auth', 'can:manage-seo'],
```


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
| Redirects | done |
| Sitemaps | done |
| robots.txt | done |
| Schema types (LocalBusiness, Product, Category) | done |
| Alt-text auditor | done |
| Search-engine verification tags | done |
| Tri-state noindex/nofollow control | next — small, current checkbox UI is a known simplification |
| Schema types: Article, FAQ, Breadcrumb | planned |
| Not yet tested against a live site | first real integration pass pending |

