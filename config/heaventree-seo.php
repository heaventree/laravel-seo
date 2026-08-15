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

];
