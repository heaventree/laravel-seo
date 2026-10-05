<?php

declare(strict_types=1);

namespace Heaventree\Seo\Http\Controllers;

use Heaventree\Seo\Support\RobotsBuilder;
use Heaventree\Seo\Support\SitemapBuilder;
use Illuminate\Routing\Controller;

/**
 * Serves robots.txt and the XML sitemaps when the host app opts in via
 * config('heaventree-seo.robots.route') / sitemap.enabled -- both null/
 * false by default so a host app already serving its own never collides
 * with this one.
 */
class PublicSeoController extends Controller
{
    public function robots()
    {
        return response(RobotsBuilder::build(), 200)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function sitemapIndex()
    {
        if (! config('heaventree-seo.sitemap.enabled', false)) {
            abort(404);
        }

        return $this->xml(SitemapBuilder::index());
    }

    public function sitemap(string $name)
    {
        $xml = SitemapBuilder::sitemap($name);
        if ($xml === null) {
            abort(404);
        }

        return $this->xml($xml);
    }

    private function xml(string $body)
    {
        return response($body, 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('X-Robots-Tag', 'noindex, follow');
    }
}
