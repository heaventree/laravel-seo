# Handover: installing on DAI and FADO

Written for the Laravel team. Neither site has been touched by this
session — DAI is live, FADO has active work in progress, and installing
this on either without the person currently in that codebase is a good
way to create a merge headache. This is the "here's exactly what to do"
doc so it can be picked up independently.

Package: `heaventree/laravel-seo` (private,
`https://github.com/heaventree/laravel-seo`, tagged `v0.2.0`). Full
design rationale is in that repo's `README.md` and in
`heaventree/ai-seo-mcp`'s `docs/laravel-seo-package-spec.md`.

---

## 1. Install (both sites)

Private repo, so Composer needs a VCS source pointing at it:

```json
// composer.json
"repositories": [
    { "type": "vcs", "url": "https://github.com/heaventree/laravel-seo" }
]
```

```bash
composer require heaventree/laravel-seo:^0.2
php artisan migrate
php artisan vendor:publish --tag=heaventree-seo-config
php artisan vendor:publish --tag=heaventree-seo-assets
```

`vendor:publish --tag=heaventree-seo-assets` copies the pre-compiled
Tailwind stylesheet into `public/vendor/heaventree-seo/app.css` — no
build step, no npm install required on either site to use the admin UI.

---

## 2. DAI (`dai-new-20i-lv-version`)

### The real auth middleware to use

Confirmed from `routes/web.php:65`:

```php
Route::middleware(\App\Http\Middleware\AdminAuth::class)->prefix('admin')->name('admin.')->group(...)
```

So in `config/heaventree-seo.php`:

```php
'admin' => [
    'enabled' => true,
    'route_prefix' => 'admin/seo',
    'middleware' => [\App\Http\Middleware\AdminAuth::class],
    'models' => [
        'pages' => [
            'label' => 'Pages',
            'model' => \App\Models\CmsPage::class,
            'title_column' => 'title',
            'search_columns' => ['title', 'slug'],
        ],
    ],
],
```

### Add the trait

```php
// app/Models/CmsPage.php
use Heaventree\Seo\Concerns\HasSeo;

class CmsPage extends Model
{
    use HasSeo;
    // ... existing code unchanged
}
```

### The bug this closes

`resources/views/public/team.blade.php:2` reads `$page->seo_title`, a
column that was never migrated and isn't in `CmsPage::$fillable` —
Eloquent silently returns `null`, so that page's custom-title branch has
never worked. Two ways to close it, pick one:

**A — migrate it onto the new system (recommended):** replace the
`seo_title` reference with the package's resolver:

```blade
{{-- was: --}}
@section('title', isset($page) && $page->seo_title ? $page->seo_title : 'DAI Team — Driver Assessments Ireland')

{{-- becomes: --}}
@section('title', $page ? Heaventree\Seo\Facades\Seo::for($page)->resolve()->title ?? 'DAI Team — Driver Assessments Ireland' : 'DAI Team — Driver Assessments Ireland')
```

Or more simply, once the layout itself is migrated to `@seo($page)` (see
below), this per-view override becomes unnecessary — delete it and let
the resolution chain handle it.

**B — remove the dead reference** if nobody intends to give the team page
a distinct title right now. Either is a small PR; A gets more value from
this package sooner.

### Retrofit path (not required immediately)

`resources/views/layouts/app.blade.php` already uses `@yield('title')` /
`@yield('meta_description')` — the same convention the package's
`@seo` directive replaces. Migrating is incremental and doesn't have to
happen all at once:

1. Add the trait to `CmsPage` (above) — no risk, additive only.
2. New/edited pages can start using `$cmsPage->setSeo([...])` immediately.
3. Swap the layout's manual meta block for `@seo($page ?? null)` when
   ready — pages not yet given stored SEO fall through to the existing
   hardcoded `@section` defaults already in each view, so this is safe to
   do at any pace.

---

## 3. FADO (`fado-jewelry`)

**Do not install this until the person currently working in FADO signs
off** — there's live development happening there. This section is ready
for whenever that's cleared.

### The real auth middleware to use

Confirmed from `routes/web.php:134`:

```php
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(...)
```

```php
'admin' => [
    'enabled' => true,
    'route_prefix' => 'admin/seo',
    'middleware' => ['auth', 'admin'],
    'models' => [
        'products' => [
            'label' => 'Products',
            'model' => \App\Models\Product::class,
            'title_column' => 'name',
            'search_columns' => ['name'],
        ],
    ],
],
```

FADO also uses `spatie/laravel-permission` — if SEO editing should be
restricted to a specific permission rather than just "any admin," add a
`can:` gate to the middleware array once that permission exists, e.g.
`['auth', 'admin', 'can:edit-seo']`.

### The gap this closes

`products` has no SEO columns at all —
`id, opencart_id, name, slug, description, short_description, is_active`.
Every product's title/description is currently derived
(`{name} — FADÓ Jewellery`, then `short_description` truncated). **No
migration to the `products` table is needed** — `seo_meta` is a separate
polymorphic table, so this is purely additive.

### Add the trait

```php
// app/Models/Product.php
use Heaventree\Seo\Concerns\HasSeo;

class Product extends Model
{
    use HasSeo;
    // ... existing code unchanged
}
```

### Preserve the existing fallback behaviour

`resources/views/shop/product.blade.php` already computes a reasonable
fallback (`short_description` → truncated `description` → generic
string). Don't lose that — implement it as the model's computed default
so records nobody has touched yet keep behaving exactly as they do now,
and only records someone explicitly edits in the new admin UI override
it:

```php
use Heaventree\Seo\Contracts\ProvidesSeoData;
use Heaventree\Seo\SeoData;
use Illuminate\Support\Str;

class Product extends Model implements ProvidesSeoData
{
    use HasSeo;

    public function toSeoData(): SeoData
    {
        return SeoData::make([
            'description' => $this->short_description
                ?: Str::limit(strip_tags($this->description ?? ''), 155)
                ?: null,
            'og_image' => $this->primaryImage?->url,
        ]);
    }
}
```

Stored values (set via the admin UI) win over this automatically — that's
the resolution chain's whole point. No product's current behaviour
changes until someone deliberately edits it.

### Retrofit path

Same shape as DAI: add the trait (safe, additive), start editing new/
priority products via the admin UI, migrate `product.blade.php`'s
`@section('title', ...)` block to `@seo($product)` once comfortable.

---

## 4. What's genuinely not needed

- **No schema changes to `products` or `cms_pages`.** `seo_meta` is
  fully separate and polymorphic.
- **No changes to either site's existing settings tables.** Both already
  have a working site-wide settings mechanism (FADO's `Setting` model,
  DAI's own equivalent) — point `heaventree-seo.settings_resolver` at it
  later if wanted; not required for the admin UI to work.
- **No npm/build step on either site** — the compiled CSS ships with the
  package.

## 5. Before enabling on either site

- Confirm the middleware above actually gates the way it looks like it
  does — read `AdminAuth` (DAI) and the `admin` middleware alias (FADO)
  to be certain, don't take this doc's word for it.
- Decide who signs off on FADO once the person actively working there is
  clear to proceed.
