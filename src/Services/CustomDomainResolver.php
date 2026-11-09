<?php

namespace TfnSolutions\CustomDomains\Services;

use App\Models\Institution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class CustomDomainResolver
{
    public function normalize(?string $host): ?string
    {
        $host = strtolower(trim((string) $host));
        $host = preg_replace('#^https?://#', '', $host) ?: '';
        $host = explode('/', $host)[0] ?? '';
        $host = preg_replace('/:\d+$/', '', $host) ?: '';
        $host = rtrim($host, '.');

        if ($host === '' || $host === 'localhost' || filter_var($host, FILTER_VALIDATE_IP)) {
            return $host === 'localhost' ? 'localhost' : ($host !== '' ? $host : null);
        }

        if (! preg_match('/^(?:[a-z0-9](?:[a-z0-9\-]*[a-z0-9])?\.)+[a-z]{2,}$/', $host)) {
            return null;
        }

        return $host;
    }

    public function isPlatformHost(?string $host): bool
    {
        $normalized = $this->normalize($host);

        if ($normalized === null) {
            return false;
        }

        return in_array($normalized, $this->platformHosts(), true);
    }

    public function findByHost(?string $host): ?Model
    {
        $normalized = $this->normalize($host);

        if ($normalized === null || $this->isPlatformHost($normalized)) {
            return null;
        }

        $ttl = (int) config('custom-domains.cache_ttl', 0);

        if ($ttl > 0) {
            return Cache::remember(
                $this->cacheKey($normalized),
                $ttl,
                fn (): ?Model => $this->queryByDomain($normalized),
            );
        }

        return $this->queryByDomain($normalized);
    }

    public function forgetCache(?string $host): void
    {
        $normalized = $this->normalize($host);

        if ($normalized !== null) {
            Cache::forget($this->cacheKey($normalized));
        }
    }

    /**
     * @return list<string>
     */
    public function platformHosts(): array
    {
        $hosts = [
            $this->normalize(parse_url((string) config('app.url'), PHP_URL_HOST)),
        ];

        $configured = config('custom-domains.platform_hosts') ?: config('product.platform_hosts', '');

        foreach (explode(',', (string) $configured) as $host) {
            $hosts[] = $this->normalize($host);
        }

        return array_values(array_unique(array_filter($hosts)));
    }

    public function platformHostPattern(): string
    {
        $escaped = array_map(
            fn (string $host): string => preg_quote($host, '/'),
            $this->platformHosts(),
        );

        return $escaped !== []
            ? '^(?!('.implode('|', $escaped).')$).+'
            : '.+';
    }

    protected function queryByDomain(string $normalizedHost): ?Model
    {
        /** @var class-string<Model> $modelClass */
        $modelClass = config('custom-domains.model', Institution::class);
        $column = config('custom-domains.domain_column', 'custom_domain');

        return $modelClass::query()->where($column, $normalizedHost)->first();
    }

    protected function cacheKey(string $normalizedHost): string
    {
        return 'tfn_custom_domain:'.$normalizedHost;
    }
}
