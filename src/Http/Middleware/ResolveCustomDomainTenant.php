<?php

namespace TfnSolutions\CustomDomains\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;
use TfnSolutions\CustomDomains\Services\CustomDomainResolver;

class ResolveCustomDomainTenant
{
    public function __construct(private readonly CustomDomainResolver $domains) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->route('customDomain') ?? $request->getHost();
        $tenant = $this->domains->findByHost(is_string($host) ? $host : null);

        abort_unless($tenant, 404);

        $routeParameter = (string) config('custom-domains.route_parameter', 'institution');
        $domainColumn = (string) config('custom-domains.domain_column', 'custom_domain');

        if (($route = $request->route()) !== null) {
            $parameters = $route->parameters();
            unset($parameters['customDomain']);

            $route->parameters = [$routeParameter => $tenant, ...$parameters];
        }

        $request->attributes->set('customDomainTenant', $tenant);
        $request->attributes->set('customDomainInstitution', $tenant);

        $rootUrl = method_exists($tenant, 'customDomainRootUrl')
            ? $tenant->customDomainRootUrl()
            : ((parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https').'://'.$tenant->getAttribute($domainColumn));

        URL::forceRootUrl($rootUrl);
        URL::defaults(['customDomain' => $tenant->getAttribute($domainColumn)]);

        return $next($request);
    }
}

