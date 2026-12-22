# Anujiva Healthcare — rebuild spec

Approved by the owner on 2026-12-13.

## Stack
Laravel 13, PHP 8.3+ (live: 8.4), MySQL/MariaDB, Filament admin at `/admin`, Blade storefront
with hand-written CSS and a little vanilla JS (no Node build needed on the server).

## Data
Imported once from the old database `otgvngkd_website` by `php artisan anujiva:import`
(connection `legacy`). IDs are kept. Old password hashes keep working.
Old URLs (`product-detail.php?id=N`, `products.php`, ...) redirect 301 to the new ones.

## Prices
- Each product has `price` (MRP) and `sale_price`.
- `product_packs`: 1–4 month packs with `regular_price` and `price`, from the client's lists.
  A product with packs sells by pack; one without sells at `sale_price`.
- Two combos are ordinary products with their own packs.
- All totals are calculated on the server from the database. Money is `decimal(10,2)`.

## Storefront (layout reference: sheopals.com)
Announcement bar, header + search, hero slider, shop by concern, best sellers, new arrivals,
watch & shop, consultation banner, category rows, why choose us, testimonials (hidden while
there are none), disclaimer, footer. Home sections can be reordered, renamed and switched off.
Product page: gallery, rating, price, "choose your pack" cards, sticky buy bar, description,
FAQs, related products.

## Commerce
Session cart, checkout, COD and Razorpay (signature verified + webhook), order tracking by
order number and phone, customer account, coupons, stock. COD fee and prepaid discount are
settings, off by default.

## Secrets
Razorpay keys, mail and database passwords live in `.env` only. The old live Razorpay secret
must be rotated by the owner.
