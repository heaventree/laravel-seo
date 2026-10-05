<?php

declare(strict_types=1);

namespace Heaventree\Seo;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class SeoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/heaventree-seo.php', 'heaventree-seo');

        // Scoped rather than singleton: request state (the bound model and
        // any overrides) must not leak between requests on a long-running
        // worker such as Octane.
        $this->app->scoped(SeoManager::class, fn ($app) => new SeoManager($app['config']));
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/heaventree-seo.php' => config_path('heaventree-seo.php'),
        ], 'heaventree-seo-config');

        $this->publishes([
            __DIR__ . '/../database/migrations' => database_path('migrations'),
        ], 'heaventree-seo-migrations');

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'heaventree-seo');

        $this->publishes([
            __DIR__ . '/../resources/views' => resource_path('views/vendor/heaventree-seo'),
        ], 'heaventree-seo-views');

        $this->publishes([
            __DIR__ . '/../public' => public_path('vendor/heaventree-seo'),
        ], 'heaventree-seo-assets');

        $this->registerAdminRoutes();
        $this->registerPublicRoutes();
        $this->registerMiddleware();

        // Renders the full head block. Optionally takes the model whose SEO
        // values should be used: @seo($product)
        Blade::directive('seo', static function (string $expression): string {
            $expression = trim($expression);

            return $expression === ''
                ? '<?php echo app(\Heaventree\Seo\SeoManager::class)->render(); ?>'
                : '<?php echo app(\Heaventree\Seo\SeoManager::class)->for(' . $expression . ')->render(); ?>';
        });
    }

    protected function registerAdminRoutes(): void
    {
        if (! $this->app['config']->get('heaventree-seo.admin.enabled', false)) {
            return;
        }

        Route::prefix($this->app['config']->get('heaventree-seo.admin.route_prefix', 'admin/seo'))
            ->middleware((array) $this->app['config']->get('heaventree-seo.admin.middleware', ['web']))
            ->name('heaventree-seo.')
            ->group(__DIR__ . '/routes/admin.php');
    }

    /**
     * robots.txt and the XML sitemaps -- both opt-in and both null/false
     * by default, so a host app already serving its own never collides
     * with this package over the route.
     */
    protected function registerPublicRoutes(): void
    {
        $robotsRoute = $this->app['config']->get('heaventree-seo.robots.route');
        if ($robotsRoute) {
            Route::get($robotsRoute, [Http\Controllers\PublicSeoController::class, 'robots']);
        }

        if ($this->app['config']->get('heaventree-seo.sitemap.enabled', false)) {
            Route::get(
                $this->app['config']->get('heaventree-seo.sitemap.route_index', '/sitemap_index.xml'),
                [Http\Controllers\PublicSeoController::class, 'sitemapIndex']
            );
            Route::get(
                $this->app['config']->get('heaventree-seo.sitemap.route_file', '/{name}-sitemap.xml'),
                [Http\Controllers\PublicSeoController::class, 'sitemap']
            )->where('name', '[a-z0-9_-]+');
        }
    }

    /**
     * Registers 'seo-redirects' as a route middleware alias -- a host app
     * adds it to its own stack itself (global middleware or a route
     * group); this package never injects itself into every request
     * unasked.
     */
    protected function registerMiddleware(): void
    {
        if (! $this->app['config']->get('heaventree-seo.redirects.enabled', false)) {
            return;
        }

        $this->app['router']->aliasMiddleware('seo-redirects', Http\Middleware\RedirectMiddleware::class);
    }
}
