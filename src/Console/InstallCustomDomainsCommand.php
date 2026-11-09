<?php

namespace TfnSolutions\CustomDomains\Console;

use Illuminate\Console\Command;

class InstallCustomDomainsCommand extends Command
{
    protected $signature = 'custom-domains:install {--migration : Also publish the custom_domain column migration}';

    protected $description = 'Install TFN Custom Domains configuration and optional migration';

    public function handle(): int
    {
        $this->call('vendor:publish', [
            '--tag' => 'custom-domains-config',
        ]);

        if ($this->option('migration')) {
            $this->call('vendor:publish', [
                '--tag' => 'custom-domains-migrations',
            ]);
        }

        $this->newLine();
        $this->info('TFN Custom Domains installed!');
        $this->line('Next steps:');
        $this->line('  1. Add `use \TfnSolutions\CustomDomains\Concerns\HasCustomDomain;` to your Tenant model.');
        $this->line('  2. Register your portal routes with `Route::tenantPortal(function () { ... });` in routes/web.php.');
        $this->line('  3. Run `php artisan custom-domains:verify <domain> --certbot` to verify DNS & SSL.');

        return self::SUCCESS;
    }
}

