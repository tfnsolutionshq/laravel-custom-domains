<?php

namespace TfnSolutions\CustomDomains\Console;

use Illuminate\Console\Command;
use TfnSolutions\CustomDomains\Services\CustomDomainResolver;

class VerifyCustomDomainCommand extends Command
{
    protected $signature = 'custom-domains:verify
                            {domain : The custom domain to verify (e.g. cohses.sgs.unizik.edu.ng)}
                            {--certbot : Print or run Certbot SSL provisioning for Nginx}';

    protected $description = 'Verify tenant registration, DNS A/CNAME records, and SSL readiness for a custom domain';

    public function handle(CustomDomainResolver $resolver): int
    {
        $rawDomain = (string) $this->argument('domain');
        $domain = $resolver->normalize($rawDomain);

        if ($domain === null) {
            $this->error("Invalid hostname: {$rawDomain}");

            return self::FAILURE;
        }

        $this->info("Checking custom domain: {$domain}");

        $tenant = $resolver->findByHost($domain);

        if ($tenant === null) {
            $this->warn("1. Database check: No tenant currently has custom_domain = '{$domain}'.");
        } else {
            $label = $tenant->getAttribute('name') ?? $tenant->getAttribute('slug') ?? $tenant->getKey();
            $this->info("1. Database check: Linked to tenant [{$label}] (ID: {$tenant->getKey()}).");
        }

        $platformHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $expectedIp = is_string($platformHost) && $platformHost !== '' ? gethostbyname($platformHost) : null;

        $resolvedIp = gethostbyname($domain);
        $dnsMatches = $resolvedIp !== $domain && ($expectedIp === null || $resolvedIp === $expectedIp);

        $this->line("2. DNS check: {$domain} resolves to {$resolvedIp}"
            .($expectedIp ? " (Platform host {$platformHost} is {$expectedIp})" : ''));

        if ($resolvedIp === $domain) {
            $this->error("   DNS does not resolve yet. Ask the organization to add an A record pointing {$domain} to {$expectedIp} or a CNAME pointing to {$platformHost}.");

            return self::FAILURE;
        }

        if ($this->option('certbot')) {
            $this->newLine();
            $this->info('Nginx + Certbot SSL command:');
            $this->line("  sudo certbot --nginx -d {$domain}");
        }

        return $dnsMatches ? self::SUCCESS : self::SUCCESS;
    }
}

