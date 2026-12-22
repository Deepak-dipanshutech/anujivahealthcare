# Go live (Hostinger or any shared host with PHP 8.4)

1. Take a backup of the old site and its database first.
2. On this PC: `composer install --no-dev --optimize-autoloader`.
3. Upload the project outside `public_html`; point the domain's document root at `public/`.
4. Delete the local test admin first
   (`delete from users where email='admin@anujiva.test';`) and do not upload `LocalAdminSeeder.php`.
   Then export the local `anujiva` database and import it on the host. Orders taken on the old
   site after the last import are not in it: handle those from the old database. (The import
   only fills an empty database, so re-running it would lose every change made since.)
5. On the server `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://anujivahealthcare.com`,
   database, `MAIL_*`, and new `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET`.
6. `php artisan key:generate` (new server only), `php artisan migrate --force`, `php artisan optimize`,
   `php artisan filament:optimize`.
7. Razorpay dashboard: webhook `https://anujivahealthcare.com/webhooks/razorpay`, event `payment.captured`.
8. Cron, every minute: `php /path/to/artisan schedule:run` (shrinks images uploaded from admin).
9. Delete the old PHP files from the server, above all `wgf972fwf97f978349f3f987.php`, and rotate
   the Razorpay secret that was written inside `process-checkout.php`.
   That file let anyone set the admin password to a fixed value and the import copies the old
   password, so change it straight away: `/admin` > your name (top right) > Profile.
10. Test one COD order and one small online order, then cancel them in admin.

## New server, same domain (anujivahealthcare.com)

- Keep the old server running until the new one is checked.
- Set the new site up first and test it on a temporary address (or with a `hosts` file entry).
- At the DNS provider change only the `A` records for `@` and `www` to the new server's IP.
  Leave nameservers and `MX` records alone, or `support@anujivahealthcare.com` mail can stop.
- `vendor.anujivahealthcare.com` is a separate Laravel app with its own database. It stays on
  the old server unless it is moved too, so do not close that server before deciding.
- Turn on SSL on the new server before testing payments.
