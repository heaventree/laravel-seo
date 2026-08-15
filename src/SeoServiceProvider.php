<?php

declare(strict_types=1);

namespace Heaventree\Seo;

use Illuminate\Support\Facades\Blade;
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

        // Renders the full head block. Optionally takes the model whose SEO
        // values should be used: @seo($product)
        Blade::directive('seo', static function (string $expression): string {
            $expression = trim($expression);

            return $expression === ''
                ? '<?php echo app(\Heaventree\Seo\SeoManager::class)->render(); ?>'
                : '<?php echo app(\Heaventree\Seo\SeoManager::class)->for(' . $expression . ')->render(); ?>';
        });
    }
}
