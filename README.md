# TFN Laravel Custom Domains (`tfnsolutionshq/laravel-custom-domains`)

Reusable multi-tenant **Custom Domain + Path-Fallback Routing**, **URL Generation**, **DNS Verification**, and **Caddy On-Demand SSL** for Laravel 11 & 12 applications.

When a tenant has a `custom_domain` configured (e.g., `cohses.sgs.unizik.edu.ng`), all portal routes are served from the root of their domain (`https://cohses.sgs.unizik.edu.ng/...`). When they do not, the exact same controllers and views are served from the platform path fallback (`https://payments.tfn.ng/pay/{slug}/...`).

---

## 1. Installation in Any New Project

If hosted in your private/public GitHub organization (`tfnsolutionshq/laravel-custom-domains`), add the VCS repository to your app's `composer.json` (or install directly from Packagist):

```bash
composer config repositories.tfn-custom-domains vcs git@github.com:tfnsolutionshq/laravel-custom-domains.git
composer require tfnsolutionshq/laravel-custom-domains:dev-main
php artisan custom-domains:install --migration
php artisan migrate
```

---

## 2. Quickstart (3 Steps)

### Step 1: Add the `HasCustomDomain` Trait to Your Tenant Model
```php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use TfnSolutions\CustomDomains\Concerns\HasCustomDomain;

class Institution extends Model
{
    use HasCustomDomain;
}
```
This gives your model:
- `$institution->portalRoute('payments.review', [$paymentType])` — automatically returns `https://cohses.sgs.unizik.edu.ng/payments/1/review` (if `custom_domain` is set) or `https://payments.tfn.ng/pay/cohses/payments/1/review` (if not).
- `$institution->portalRedirect('home')`
- Automatic hostname normalization (`https://Pay.Example.edu.ng/` -> `pay.example.edu.ng`) and cache invalidation whenever `custom_domain` is updated.

### Step 2: Register Your Tenant Routes in `routes/web.php`
Register your custom domain routes **before** your platform `/` route:
```php
use Illuminate\Support\Facades\Route;

$portalRoutes = function (): void {
    Route::get('/', [PortalHomeController::class, 'show'])->name('home');
    Route::get('/payments', [PaymentSelectionController::class, 'index'])->name('payments');
    Route::get('/payments/{paymentType}/review', [PaymentSelectionController::class, 'review'])->name('payments.review');
};

// 1. Custom domain routes (placed before platform '/' route)
Route::customDomainPortal($portalRoutes, ['throttle:student-lookup']);

// 2. Your main platform routes
Route::get('/', HomeController::class)->name('home');

// 3. Path-fallback routes (/pay/{institution:slug}/...)
Route::prefix('pay/{institution:slug}')
    ->name('portal.')
    ->middleware('throttle:student-lookup')
    ->group($portalRoutes);
```
*(Or call `Route::tenantPortal($portalRoutes, ['throttle:student-lookup'])` to register both at once!)*

### Step 3: Verify DNS & Provision SSL
Run the built-in CLI verifier to check if a tenant's custom domain is in the database and pointing to your server IP:
```bash
php artisan custom-domains:verify cohses.sgs.unizik.edu.ng --certbot
```

---

## 3. Zero-Touch Automatic SSL with Caddy (Recommended)

This package automatically exposes `GET /_custom-domains/tls-ask?domain=example.org`, which returns `200 OK` **only** if `example.org` belongs to a tenant in your database (or is a platform host), and `404 Not Found` otherwise.

With Caddy's `on_demand_tls`, every new custom domain saved by an admin gets a free Let's Encrypt HTTPS certificate automatically on the very first visit — zero terminal commands required:

```caddyfile
{
    on_demand_tls {
        ask http://127.0.0.1:8000/_custom-domains/tls-ask
    }
}

:443 {
    tls {
        on_demand
    }

    root * /var/www/tfn/payments.tfn.ng/public
    php_fastcgi unix//run/php/php8.4-fpm.sock
    file_server
}
```
> **Tip:** If your app runs on Nginx, you can also run `sudo certbot --nginx -d cohses.sgs.unizik.edu.ng` and add the domain to `server_name` in your Nginx site config.

