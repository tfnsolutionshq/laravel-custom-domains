<?php

namespace TfnSolutions\CustomDomains;

use Closure;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use TfnSolutions\CustomDomains\Console\InstallCustomDomainsCommand;
use TfnSolutions\CustomDomains\Console\VerifyCustomDomainCommand;
use TfnSolutions\CustomDomains\Http\Controllers\CaddyOnDemandTlsController;
use TfnSolutions\CustomDomains\Http\Middleware\ResolveCustomDomainTenant;
use TfnSolutions\CustomDomains\Services\CustomDomainResolver;
use TfnSolutions\CustomDomains\Services\PortalUrlGenerator;

class CustomDomainsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/custom-domains.php', 'custom-domains');

        $this->app->singleton(CustomDomainResolver::class);
        $this->app->singleton(PortalUrlGenerator::class);
    }

    public function boot(Router $router): void
    {
        $router->aliasMiddleware('portal.custom_domain', ResolveCustomDomainTenant::class);

        $this->registerRouteMacros();
        $this->registerCaddyTlsAskRoute();

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/custom-domains.php' => config_path('custom-domains.php'),
            ], 'custom-domains-config');

            $this->publishes([
                __DIR__.'/../database/migrations/add_custom_domain_column_to_tenants_table.php.stub' => database_path('migrations/'.date('Y_m_d_His').'_add_custom_domain_column_to_tenants_table.php'),
            ], 'custom-domains-migrations');

            $this->commands([
                InstallCustomDomainsCommand::class,
                VerifyCustomDomainCommand::class,
            ]);
        }
    }

    protected function registerRouteMacros(): void
    {
        Route::macro('customDomainPortal', function (Closure $routes, array $extraMiddleware = []): void {
            /** @var CustomDomainResolver $resolver */
            $resolver = app(CustomDomainResolver::class);
            $vanityPrefix = (string) config('custom-domains.vanity_route_prefix', 'vanity-portal.');

            Route::domain('{customDomain}')
                ->where(['customDomain' => $resolver->platformHostPattern()])
                ->middleware(array_merge(['portal.custom_domain'], $extraMiddleware))
                ->name($vanityPrefix)
                ->group($routes);
        });

        Route::macro('tenantPortal', function (Closure $routes, array $extraMiddleware = [], bool $includePathFallback = true): void {
            Route::customDomainPortal($routes, $extraMiddleware);

            if ($includePathFallback) {
                $prefix = trim((string) config('custom-domains.path_prefix', 'pay'), '/');
                $param = (string) config('custom-domains.route_parameter', 'institution');
                $slugColumn = (string) config('custom-domains.slug_column', 'slug');
                $portalPrefix = (string) config('custom-domains.portal_route_prefix', 'portal.');

                $uriPrefix = $prefix !== ''
                    ? "{$prefix}/{{$param}:{$slugColumn}}"
                    : "{{$param}:{$slugColumn}}";

                Route::prefix($uriPrefix)
                    ->name($portalPrefix)
                    ->middleware($extraMiddleware)
                    ->group($routes);
            }
        });
    }

    protected function registerCaddyTlsAskRoute(): void
    {
        if (! config('custom-domains.tls_ask.enabled', true)) {
            return;
        }

        $path = (string) config('custom-domains.tls_ask.path', '/_custom-domains/tls-ask');

        Route::get($path, CaddyOnDemandTlsController::class)
            ->name('custom-domains.tls-ask');
    }
}

