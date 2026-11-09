<?php

namespace TfnSolutions\CustomDomains\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

class PortalUrlGenerator
{
    public function __construct(private readonly CustomDomainResolver $domains) {}

    /**
     * @param  array<int|string, mixed>  $parameters
     */
    public function to(Model $tenant, string $name, array $parameters = [], bool $absolute = true): string
    {
        $portalPrefix = (string) config('custom-domains.portal_route_prefix', 'portal.');
        $vanityPrefix = (string) config('custom-domains.vanity_route_prefix', 'vanity-portal.');
        $domainColumn = (string) config('custom-domains.domain_column', 'custom_domain');

        if ($portalPrefix !== '' && str_starts_with($name, $portalPrefix)) {
            $name = substr($name, strlen($portalPrefix));
        }

        if ($vanityPrefix !== '' && str_starts_with($name, $vanityPrefix)) {
            $name = substr($name, strlen($vanityPrefix));
        }

        $customDomain = $tenant->getAttribute($domainColumn);
        $vanityRouteName = $vanityPrefix.$name;

        if (filled($customDomain) && Route::has($vanityRouteName)) {
            $routeParameters = $this->routeParameters($vanityRouteName, (string) $customDomain, $parameters);

            return route($vanityRouteName, $routeParameters, $absolute);
        }

        return route(
            $portalPrefix.$name,
            array_merge([$tenant], $this->positionalParameters($parameters)),
            $absolute,
        );
    }

    /**
     * @param  array<int|string, mixed>  $parameters
     * @return array<string, mixed>
     */
    protected function routeParameters(string $vanityRouteName, string $customDomain, array $parameters): array
    {
        $named = [];

        if (array_is_list($parameters)) {
            $route = Route::getRoutes()->getByName($vanityRouteName);
            $paramNames = $route
                ? array_values(array_filter($route->parameterNames(), fn (string $p): bool => $p !== 'customDomain'))
                : [];

            foreach ($parameters as $index => $value) {
                $key = $paramNames[$index] ?? $index;
                $named[$key] = $value;
            }
        } else {
            $named = $parameters;
        }

        $named['customDomain'] = $customDomain;

        return array_filter($named, fn (mixed $value): bool => $value !== null);
    }

    /**
     * @param  array<int|string, mixed>  $parameters
     * @return array<int, mixed>
     */
    protected function positionalParameters(array $parameters): array
    {
        return array_is_list($parameters) ? $parameters : array_values($parameters);
    }
}

