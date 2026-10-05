<?php

declare(strict_types=1);

namespace Heaventree\Seo\Http\Controllers;

use Heaventree\Seo\Support\AltTextAuditor;
use Illuminate\Routing\Controller;

/**
 * The "what didn't carry over" screen -- the direct answer to "don't
 * destroy years of SEO on migration": alt-text coverage and sitemap/
 * redirect/robots status all in one place, checked on every visit, not
 * just once during the migration itself.
 */
class ToolsController extends Controller
{
    public function index()
    {
        $altText = AltTextAuditor::audit();

        $sitemap = [
            'enabled' => config('heaventree-seo.sitemap.enabled', false),
            'sources' => array_keys(config('heaventree-seo.sitemap.sources', [])),
        ];

        $redirectsCount = \Heaventree\Seo\Models\Redirect::count();
        $redirectsEnabled = \Heaventree\Seo\Models\Redirect::where('enabled', true)->count();

        return view('heaventree-seo::tools.index', [
            'altText' => $altText,
            'sitemap' => $sitemap,
            'redirectsCount' => $redirectsCount,
            'redirectsEnabled' => $redirectsEnabled,
            'robotsPreview' => \Heaventree\Seo\Support\RobotsBuilder::build(),
        ]);
    }
}
