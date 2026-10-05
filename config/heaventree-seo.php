<?php

declare(strict_types=1);

return [

    /*
    |---------------------------------------------------------------------
    | Site identity
    |---------------------------------------------------------------------
    |
    | Used by title templates and as the Open Graph site name.
    |
    */

    'site_name' => env('APP_NAME'),

    'separator' => '|',

    /*
    |---------------------------------------------------------------------
    | Global defaults
    |---------------------------------------------------------------------
    |
    | The lowest priority level of the resolution chain. Anything set on a
    | record, computed by a model, or defined in a template below will win
    | over these.
    |
    */

    'defaults' => [
        'title_template' => '%%title%% %%sep%% %%sitename%%',
        'description' => null,
        'og_type' => 'website',
        'og_locale' => 'en_IE',
        'og_image' => null,
        'twitter_card' => 'summary_large_image',
        'twitter_site' => null,
        'noindex' => false,
        'nofollow' => false,
    ],

    /*
    |---------------------------------------------------------------------
    | Site-wide noindex ("discourage search engines")
    |---------------------------------------------------------------------
    |
    | Bound to the app URL it was switched on for (via the enable_for
    | callable below), so a database copied to another environment never
    | silently carries a noindex flag into production. Null disables the
    | feature entirely -- a host app opts in by setting enable_for.
    |
    |   'enable_for' => fn () => config('app.url'),
    |
    */

    'discourage' => [
        'resolver' => null,
        'enable_for' => null,
    ],

    /*
    |---------------------------------------------------------------------
    | Search-engine verification meta tags
    |---------------------------------------------------------------------
    |
    | Rendered in the <head> via the HtmlRenderer when a value resolves
    | for a key. Accepts either the bare verification code or the whole
    | <meta> tag as copied from the search engine's own instructions.
    */

    'verification' => [
        'google' => null,
        'bing' => null,
        'yandex' => null,
        'pinterest' => null,
        'facebook' => null,
    ],

    /*
    |---------------------------------------------------------------------
    | Per-model templates
    |---------------------------------------------------------------------
    |
    | Defaults applied to every record of a given model, sitting between a
    | record's own values and the global defaults above. The equivalent of
    | a per-post-type title template.
    |
    |   App\Models\Product::class => [
    |       'title_template' => '%%title%% %%sep%% Buy Online %%sep%% %%sitename%%',
    |       'og_type'        => 'product',
    |   ],
    |
    */

    'templates' => [
        //
    ],

    /*
    |---------------------------------------------------------------------
    | Settings resolver
    |---------------------------------------------------------------------
    |
    | Sites that already keep site-wide SEO values in their own settings
    | store can return them here instead of duplicating them into config.
    | Whatever this returns is merged over 'defaults' above.
    |
    | Deliberately a callable rather than a table name: existing Heaventree
    | Laravel sites store settings in incompatible shapes, so the host
    | application supplies the lookup rather than the package assuming one.
    |
    |   'settings_resolver' => fn () => [
    |       'title_template' => \App\Models\Setting::get('meta_title'),
    |       'description'    => \App\Models\Setting::get('meta_description'),
    |   ],
    |
    */

    'settings_resolver' => null,

    /*
    |---------------------------------------------------------------------
    | Settings writer
    |---------------------------------------------------------------------
    |
    | The save-side counterpart to settings_resolver, used by the admin
    | dashboard's General screen. Deliberately a callable for the same
    | reason settings_resolver is: the host app's settings store shape is
    | not this package's business. Receives the submitted key => value
    | pairs.
    |
    |   'settings_writer' => function (array $values) {
    |       foreach ($values as $key => $value) {
    |           \App\Models\Setting::set($key, $value);
    |       }
    |   },
    |
    */

    'settings_writer' => null,

    /*
    |---------------------------------------------------------------------
    | Robots.txt
    |---------------------------------------------------------------------
    */

    'robots' => [
        // Route path robots.txt is served from. Null disables the route
        // entirely -- a host app already serving its own robots.txt
        // should leave this null rather than fight over the route.
        'route' => '/robots.txt',
        'default_template' => "User-agent: *\nDisallow:\n\nSitemap: {sitemap_url}\n",
    ],

    /*
    |---------------------------------------------------------------------
    | XML Sitemap
    |---------------------------------------------------------------------
    |
    | Each entry under 'sources' is one sitemap file. 'query' is a callable
    | returning the Eloquent query/collection of listable records; 'url'
    | turns one record into its absolute canonical URL. A record is
    | excluded automatically when its resolved SeoData says noindex, so a
    | page marked noindex in Titles & Metas drops out of the sitemap
    | without a second place to configure it.
    |
    |   'sources' => [
    |       'pages' => [
    |           'label' => 'Pages',
    |           'query' => fn () => \App\Models\Page::published(),
    |           'url'   => fn ($page) => url($page->path),
    |       ],
    |       'products' => [
    |           'label' => 'Products',
    |           'query' => fn () => \App\Models\Product::where('active', true),
    |           'url'   => fn ($product) => route('products.show', $product),
    |       ],
    |   ],
    |
    */

    'sitemap' => [
        'enabled' => false,
        'route_index' => '/sitemap_index.xml',
        'route_file' => '/{name}-sitemap.xml',
        'sources' => [
            //
        ],
    ],

    /*
    |---------------------------------------------------------------------
    | Redirects
    |---------------------------------------------------------------------
    |
    | Registers Heaventree\Seo\Http\Middleware\RedirectMiddleware as the
    | 'seo-redirects' route middleware alias. A host app adds it to its
    | global stack (or a route group) itself -- the package does not
    | silently inject itself into every request.
    */

    'redirects' => [
        'enabled' => false,
    ],

    /*
    |---------------------------------------------------------------------
    | Alt text audit
    |---------------------------------------------------------------------
    |
    | Config-driven for the same reason as settings_resolver: every host
    | app's media table differs. Each source returns [total images, images
    | missing alt text, sample of up to 20 missing paths] via 'audit'.
    |
    |   'sources' => [
    |       'media' => [
    |           'label' => 'Media library',
    |           'audit' => function () {
    |               $q = \App\Models\Media::where('mime', 'like', 'image/%');
    |               $total = $q->count();
    |               $missing = (clone $q)->where(fn ($w) => $w->whereNull('alt')->orWhere('alt', ''));
    |               return [$total, $missing->count(), $missing->limit(20)->pluck('path')->all()];
    |           },
    |       ],
    |   ],
    |
    */

    'alt_text' => [
        'sources' => [
            //
        ],
    ],

    /*
    |---------------------------------------------------------------------
    | Schema types
    |---------------------------------------------------------------------
    |
    | Registered structured-data builders, keyed by the value stored in a
    | record's seo_meta.schema_type column. Each class implements
    | Heaventree\Seo\Contracts\SchemaType. Built-in types cover the two
    | shapes proven out so far (Restaurant/LocalBusiness from the first
    | real migration, Product/Category as the generic e-commerce case);
    | a host app can register its own alongside or instead of these.
    */

    'schema_types' => [
        'local_business' => \Heaventree\Seo\Schema\Types\LocalBusinessSchema::class,
        'product' => \Heaventree\Seo\Schema\Types\ProductSchema::class,
        'category' => \Heaventree\Seo\Schema\Types\CategorySchema::class,
    ],

    /*
    |---------------------------------------------------------------------
    | Admin UI
    |---------------------------------------------------------------------
    |
    | Lets non-developers edit a record's stored SEO values without a
    | deploy -- the reason this package has an admin UI at all. Disabled
    | by default; a host app opts in and registers which models are
    | manageable.
    |
    | 'models' keys become the {type} route segment, so keep them
    | URL-safe. 'title_column' is the attribute shown in the list view
    | and used as a fallback title token; 'search_columns' powers the
    | list search box.
    |
    |   'models' => [
    |       'products' => [
    |           'label'          => 'Products',
    |           'model'          => \App\Models\Product::class,
    |           'title_column'   => 'name',
    |           'search_columns' => ['name'],
    |       ],
    |       'pages' => [
    |           'label'          => 'Pages',
    |           'model'          => \App\Models\CmsPage::class,
    |           'title_column'   => 'title',
    |           'search_columns' => ['title', 'slug'],
    |       ],
    |   ],
    |
    */

    'admin' => [
        'enabled' => false,
        'route_prefix' => 'admin/seo',
        // 'web' only by default -- the package has no way to know which
        // auth guard or middleware a host app uses (DAI and FADO already
        // differ). Add your own auth middleware here, e.g.
        // ['web', 'auth', 'can:manage-seo'] or ['web', 'auth:admin'].
        // Left open, these routes are reachable by anyone.
        'middleware' => ['web'],
        'per_page' => 25,
        'models' => [
            //
        ],
    ],

];
