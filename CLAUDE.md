# Anujiva shop — Laravel 13 + Filament 5, Blade storefront (no Node build)

PHP: `C:\php83\php.exe` (XAMPP's 8.2 is too old). MySQL: XAMPP, db `anujiva`.

## Commands
- Run: `php artisan serve` (port 8000). Admin: `/admin` (role = admin).
- Tests (gate): `php artisan test` — in-memory SQLite, base `tests/ShopTestCase.php`.
- Data: `php artisan anujiva:import` (old site db + files), then `php artisan db:seed` (client pack prices, settings, home sections).
- Images: `php artisan anujiva:optimize-images` (WebP copies, keeps originals).

## Map
- Money/orders: `app/Services/{Cart,Orders,Razorpay}.php`
- Pages: `app/Http/Controllers/`, `routes/web.php` (includes old `*.php` redirects)
- Views: `resources/views/` (home blocks in `sections/`), CSS/JS: `public/assets/site.{css,js}`
- Admin: `app/Filament/`
- Spec: `SPEC.md`. Go-live steps: `DEPLOY.md`.

## Traps
- `.search`, `.hero-track` and rows with `data-row` are enhanced by `site.js`; keep them usable without it.
- Order stock follows status changes in `Order::booted`; do not adjust `stock` elsewhere.
- To test by hand without touching the data, copy the db to `anujiva_qa` and run `php -S 127.0.0.1:8001` from `public/` with `DB_DATABASE=anujiva_qa`.
- Prices are computed on the server from `product_packs`; never trust posted amounts.
- Online-payment orders take stock only after the signature is verified; cancel returns stock.
- Own icon component is `<x-glyph>` (`<x-icon>` belongs to Filament's Blade Icons).
- Uploads live in `public/uploads` (disk `uploads`), no storage symlink.
