# Size variants (design, approved 2026-12-15)

## Intent
Sea Buckthorn (300/500/1000 ml), Power Booster, Women Care and Liver Care (500/1000 ml) are separate
products today. Customers should see one product with size chips, like a normal variant shop.

## Decision
Customer sees one product with sizes; underneath every size stays its own `products` row.
Stock, price, 1-4 Months packs, order history (`order_items.product_id`) and the cart code are untouched.
Rows are linked by two new columns on `products`: `variant_group` (string, nullable, shared slug)
and `variant_sort` (small int, 1 = smallest). The chip text is the existing `volume` field (changed while planning).

Approaches considered: (1) plain "other sizes" links between separate pages, (2) a real variants table with
stock/price moved under it, (3) this. (2) rewrites ordering code and 20 old orders; (1) is what the user
did not want. User chose "full variant"; (3) gives that look with (1)'s risk.

## Behaviour
- Product page: size chips (only when the product has `variant_group` and siblings). Picking a chip swaps
  price, gallery, packs, stock and text without a reload (fetch the sibling page, replace the product block,
  `history.replaceState`); without JS the chip is an ordinary link.
- Every size keeps its URL; each opens the same page with that size selected. No redirects, no 404.
- Shop page, search, category pages: one card per group (the representative is the smallest size that is
  active and in stock, else the smallest), price "from", chips text under the title.
- Reviews on a variant page: reviews of all sizes in the group.
- Admin product form: "Size group" and "Size order" fields. Removing the group makes it a normal product again.
- Cart, checkout, orders unchanged; order line shows the size via the existing `product_volume`.

## Not doing
- Merging Diabocare 500 ml with Diabetes Care 1000 ml (names and photos differ; admin can group them later).
- Inventing 1-4 Months pack prices for 300/500 ml sizes.
- Touching the live subdomain; it gets this only when the user asks.

## Groups to create now
sea-buckthorn: ids 1 (300 ml), 7 (500 ml), 8 (1000 ml); power-booster: 4 (500), 10 (1000);
women-care: 2 (500), 9 (1000); liver-care: 3 (500), 12 (1000).
