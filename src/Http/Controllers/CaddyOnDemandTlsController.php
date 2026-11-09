<?php

namespace TfnSolutions\CustomDomains\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use TfnSolutions\CustomDomains\Services\CustomDomainResolver;

class CaddyOnDemandTlsController
{
    public function __invoke(Request $request, CustomDomainResolver $domains): Response
    {
        $expectedToken = config('custom-domains.tls_ask.token');

        if (filled($expectedToken)) {
            $providedToken = $request->query('token') ?? $request->header('X-Custom-Domain-Token');

            if (! is_string($providedToken) || ! hash_equals((string) $expectedToken, $providedToken)) {
                return response('Forbidden', 403);
            }
        }

        $domain = $request->query('domain');

        if (! is_string($domain) || $domain === '') {
            return response('Missing domain parameter', 400);
        }

        if ($domains->isPlatformHost($domain) || $domains->findByHost($domain) !== null) {
            return response('OK', 200);
        }

        return response('Domain not registered', 404);
    }
}

