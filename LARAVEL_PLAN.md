# Mardi's Bites & Bliss — Laravel 12 Production Edition Plan

This project (`mardis-laravel`) is the **future-proof Laravel 12 + Livewire 3 + PostgreSQL** client deployment edition duplicated from the original native PHP repo (`Mardi-s-Bites-and-Bliss`, which remains untouched).

## Architectural Decisions
1. **Single-Owner Authentication:** Built on Laravel's native `users` guard with rate-limited login (`/owner/login`), Forgot Password email flow, Change Password inside Settings, `HttpOnly` / `Secure` / `SameSite=Lax` cookies, and `TrustProxies` middleware for Cloudflare/Nginx HTTPS.
2. **Database:** **PostgreSQL 18** (`mardis_bites_laravel`) managed entirely through **Laravel Migrations**, **Eloquent Models**, **Database Seeders**, and transactional **Domain Services** (`DB::transaction()` + `lockForUpdate()`). Also portable to SQLite `:memory:` for fast automated PHPUnit feature tests.
3. **Frontend & UI:** Preserves Mardi's handcrafted Olive / Warm Cream / Chocolate / Golden brand design (`public/assets/css/*`), rendered via **Blade Layouts** (`layouts.customer`, `layouts.owner`), **Bootstrap 5.3**, **Livewire 3 + Alpine.js** for reactive Owner Portal workflows, **Chart.js** for Reports, and locally bundled **QR libraries** (`qrcode.min.js` + `html5-qrcode.min.js`) for the Scan-to-Stamp Loyalty Card feature.
4. **Private Storage & Cloud Readiness:** Payment receipts live on the private `receipts` disk (`storage/app/private/receipts`) streamed exclusively through an authenticated owner route (`/owner/receipts/{proof}`). Switching to Cloudflare R2 / S3 requires only updating `.env`.
5. **Queued Branded Mailables & Scheduler:** Transactional emails use Laravel `Mailable` classes with branded Blade templates; daily stock-readiness checks and 3-day unpaid down-payment reminders run via `php artisan mardis:daily-check` registered in `routes/console.php`.

## Local Quick Start (Windows / XAMPP PHP 8.2+)
```powershell
cd C:\xampp\htdocs\mardis-laravel
C:\xampp\php\php.exe artisan migrate --seed
C:\xampp\php\php.exe artisan serve --port=8000
```
- **Customer Site:** `http://127.0.0.1:8000`
- **Owner Login:** `http://127.0.0.1:8000/owner/login` (`admin@mardisbites.com` / `Admin@2026` — **change immediately in production!**)
- **Run Automated Tests:** `C:\xampp\php\php.exe artisan test`

## Production Deployment Checklist
1. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://yourdomain.com`, `SESSION_SECURE_COOKIE=true`, strong `DB_PASSWORD`, and real client `MAIL_*` SMTP credentials in `.env`.
2. Run `composer install --no-dev --optimize-autoloader`, `php artisan key:generate`, `php artisan migrate --force`, `php artisan db:seed --force`, `php artisan storage:link`, and `php artisan optimize`.
3. Update the seeded Owner email & password via Owner Settings (or Tinker/Seeder) before public launch.
4. Enable HTTPS (Let's Encrypt / Cloudflare) — **mandatory** for live mobile camera scanning on `/owner/loyalty`.
5. Add a single Linux cron entry for the Laravel scheduler:
   ```cron
   * * * * * cd /var/www/mardis-laravel && php artisan schedule:run >> /dev/null 2>&1
   ```
6. Configure daily off-site `pg_dump` backups and `storage/app/private/receipts` backups.
