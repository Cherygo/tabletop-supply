---
version: 1
slug: resources-js-pages-wishlist-vue
primary_target: resources/js/pages/Wishlist.vue
related_targets: [resources/js/components/storefront/WishlistButton.vue,resources/js/pages/Checkout.vue,resources/js/components/storefront/CheckoutCoupon.vue]
---

# Next session and checkout coupons
Mode: Operate. Code-led extension of the approved Studio Supply storefront.

## Direction contract
THESIS: Save a specific option for later and apply one understandable discount.
OWN-WORLD: Existing mineral paper, charcoal Albert Sans, clay actions, square fields,
photographs, ruled rows, and native Filament management; no new visual identity.
STORY: Select and save an option, find it under Account, inspect current availability,
add it to the cart, apply or remove a code at checkout, and inspect the saved discount.
FIRST VIEWPORT: List heading and clear availability rows; existing checkout form
beside the order summary with a compact coupon field and explicit discount total.
FORM: Existing cart/account row vocabulary and checkout summary; stack on phones.
FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance

Wishlist ownership and uniqueness belong to PostgreSQL. Saved items do not reserve
stock. Coupons apply to product subtotal only, round half up in cents, and require
server-side active/expiry/minimum validation. Codes and discounts are immutable
order snapshots; one redemption per successful order, retained on cancellation.
