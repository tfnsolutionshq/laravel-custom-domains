<?php

namespace TfnSolutions\CustomDomains\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use TfnSolutions\CustomDomains\Services\CustomDomainResolver;
use TfnSolutions\CustomDomains\Services\PortalUrlGenerator;

/**
 * @mixin Model
 */
trait HasCustomDomain
{
    public static function bootHasCustomDomain(): void
    {
        static::saving(function (Model $model): void {
            $column = (string) config('custom-domains.domain_column', 'custom_domain');

            if ($model->isDirty($column)) {
                $resolver = app(CustomDomainResolver::class);
                $original = $model->getOriginal($column);

                if (is_string($original) && $original !== '') {
                    $resolver->forgetCache($original);
                }

                $raw = $model->getAttribute($column);
                $model->setAttribute($column, filled($raw) ? $resolver->normalize((string) $raw) : null);
            }
        });

        static::saved(function (Model $model): void {
            $column = (string) config('custom-domains.domain_column', 'custom_domain');
            $domain = $model->getAttribute($column);

            if (is_string($domain) && $domain !== '') {
                app(CustomDomainResolver::class)->forgetCache($domain);
            }
        });

        static::deleted(function (Model $model): void {
            $column = (string) config('custom-domains.domain_column', 'custom_domain');
            $domain = $model->getAttribute($column);

            if (is_string($domain) && $domain !== '') {
                app(CustomDomainResolver::class)->forgetCache($domain);
            }
        });
    }

    public function customDomainRootUrl(): string
    {
        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';
        $column = (string) config('custom-domains.domain_column', 'custom_domain');

        return $scheme.'://'.$this->getAttribute($column);
    }

    /**
     * @param  array<int|string, mixed>  $parameters
     */
    public function portalRoute(string $name, array $parameters = [], bool $absolute = true): string
    {
        return app(PortalUrlGenerator::class)->to($this, $name, $parameters, $absolute);
    }

    /**
     * @param  array<int|string, mixed>  $parameters
     */
    public function portalRedirect(string $name, array $parameters = [], int $status = 302): RedirectResponse
    {
        return redirect()->to($this->portalRoute($name, $parameters), $status);
    }
}

