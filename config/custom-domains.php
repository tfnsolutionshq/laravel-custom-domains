<?php

use App\Models\Institution;

return [

    /*
    |--------------------------------------------------------------------------
    | Tenant Model & Columns
    |--------------------------------------------------------------------------
    |
    | The Eloquent model that represents your tenant/organization, along with
    | the database columns used to store the custom domain and the path slug.
    |
    */
    'model' => env('CUSTOM_DOMAIN_MODEL', Institution::class),

    'domain_column' => env('CUSTOM_DOMAIN_COLUMN', 'custom_domain'),

    'slug_column' => env('CUSTOM_DOMAIN_SLUG_COLUMN', 'slug'),

    /*
    |--------------------------------------------------------------------------
    | Route Binding & Naming
    |--------------------------------------------------------------------------
    |
    | "route_parameter" must match the type-hinted variable name in your portal
    | controllers (e.g. Institution $institution or Organization $organization).
    |
    */
    'route_parameter' => env('CUSTOM_DOMAIN_ROUTE_PARAMETER', 'institution'),

    'path_prefix' => env('CUSTOM_DOMAIN_PATH_PREFIX', 'pay'),

    'portal_route_prefix' => 'portal.',

    'vanity_route_prefix' => 'vanity-portal.',

    'middleware' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Platform Hosts
    |--------------------------------------------------------------------------
    |
    | Comma-separated hostnames that belong to the main platform and must never
    | be treated as tenant custom domains (in addition to APP_URL's host).
    |
    */
    'platform_hosts' => env('PLATFORM_HOSTS', ''),

    /*
    |--------------------------------------------------------------------------
    | Domain Lookup Cache (Seconds)
    |--------------------------------------------------------------------------
    |
    | Set to 0 to disable caching, or a positive integer (e.g. 300) to cache
    | hostname -> tenant resolution. Automatically invalidated on model save.
    |
    */
    'cache_ttl' => (int) env('CUSTOM_DOMAIN_CACHE_TTL', 0),

    /*
    |--------------------------------------------------------------------------
    | Caddy On-Demand TLS Verification Endpoint
    |--------------------------------------------------------------------------
    |
    | When using Caddy as a web server or reverse proxy, Caddy calls this URL
    | (?domain=example.org) before issuing a Let's Encrypt certificate.
    | Returns 200 OK only when the domain belongs to a registered tenant.
    |
    */
    'tls_ask' => [
        'enabled' => (bool) env('CUSTOM_DOMAIN_TLS_ASK_ENABLED', true),
        'path' => env('CUSTOM_DOMAIN_TLS_ASK_PATH', '/_custom-domains/tls-ask'),
        'token' => env('CUSTOM_DOMAIN_TLS_ASK_TOKEN'),
    ],

];
