# Size variants Implementation Plan

> For agentic workers: implement task by task (superpowers:executing-plans). Not a git repo: no commits.

**Goal:** One product with size chips for products that exist in several sizes, without touching stock, packs, cart or orders.
**Architecture:** every size stays a `products` row; rows are linked by `products.variant_group`. The storefront collapses a group to one card/page.
**Tech Stack:** Laravel 13, Filament 5, Blade, `public/assets/site.js` (no build).
**Spec:** `docs/superpowers/specs/2026-12-15-size-variants-design.md`. Deviation from the spec, decided while planning: no `variant_label` column, the chip text is the existing `volume`; one extra column `variant_sort` orders the sizes (1 = smallest), because ids and names cannot be trusted to.

## Global Constraints
- Tests (`php artisan test`) must stay green; prices stay server-side; do not touch stock code outside `Order::booted`.
- Content works without JS: a chip is a normal link.
- Old product URLs keep working, no redirects.
- Icons only through `<x-glyph>`.

## Review Focus
- Search matching only a non-smallest size still shows the group (the card is a matching row).
- Group whose smallest size is out of stock shows an in-stock size as the card.
- Inactive size is not a chip, and a group with one active size behaves as a plain product.
- Product with `variant_group` set but no siblings shows no chips.
- A hand-edited `?size`-style query or a stale URL never 500s.

## Tasks
1. **Schema + model.** Migration `2026_12_15_000000_add_variants_to_products.php`: `variant_group` string(60) nullable indexed, `variant_sort` unsigned smallint default 0. `Product`: `variants()` (hasMany on `variant_group`, active, ordered by `variant_sort`,`id`), `hasVariants(): bool` (≥2 active in group), `static collapseVariants(Collection $products): Collection` (one row per group: in-stock first, then `variant_sort`, then `id`; rows without a group are kept; original order of first appearance kept), `variantReviews()` (approved reviews of all active sizes in the group, latest first). Tests in `tests/Feature/VariantsTest.php`.
2. **Listing.** `ShopController::index` collapses before the stock/price filters and sorting (search runs on all sizes first), counts and `highest` follow; `home` lists collapse; `product()` excludes the group from `$related`. `product-card` shows "From", and the sizes line. Tests in `VariantsTest.php`.
3. **Product page.** Size chips under the title (links, `data-variant`), reviews/rating from `variantReviews()`, `#pdp-root` wrapper. `site.js`: product behaviour moved into `initProduct()`; chip click fetches the sibling page, swaps `#pdp-root`, title, description, JSON-LD, `history.pushState`; `popstate` reloads. CSS for chips. Tests in `VariantsTest.php`; hand check in the browser.
4. **Admin.** `ProductResource`: "Variant group" and "Size order" fields, group column in the table.
5. **Data + verify.** Set groups on the local db (ids from the spec), full `php artisan test`, hand test desktop+mobile.
