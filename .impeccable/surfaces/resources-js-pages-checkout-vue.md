---
version: 1
slug: "resources-js-pages-checkout-vue"
primary_target: "resources/js/pages/Checkout.vue"
related_targets: ["resources/js/pages/orders/Show.vue", "resources/js/pages/orders/Index.vue"]
---

# Demo checkout and orders
Mode: Operate. Stage 4, code-led extension of Studio Supply.
User requests standard checkout in this theme, stored orders, cart icons on
cards/product pages, two-decimal prices without From, visible out-of-stock cards,
and grey disabled out-of-stock product cart buttons.

## Direction contract
THESIS: One clear demo purchase form, a trustworthy total, and a durable receipt.
OWN-WORLD: Mineral paper, charcoal Albert Sans, clay actions, square labelled
fields, ruled order rows and a quiet subtotal panel; established tokens preserved.
STORY: Review selections, enter fictional contact/delivery details, confirm or
simulate a decline, inspect saved order history, and cancel an eligible order.
FIRST VIEWPORT: Checkout heading and explicit demo notice, contact/address form
left and product/shipping/total summary right; stack on phones. Receipt lists
order status, item snapshots, delivery address and totals with clear next paths.
FORM: Familiar single-page checkout; no concept/world replacement or payment-card
form. Cart glyph is an action cue, not the old product-inspection arrow.
FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance

## Boundaries
Account-required simulated checkout. Server totals/stock, unique customer checkout
key, atomic inventory changes, immutable price/address snapshots, movement ledger,
owned order history, cancel-once restocking. No real payment, carrier integration
or queued mail yet. Admin fulfilment and percentage coupons are implemented.
Coupon Apply/Remove stays in the summary, with inline errors and saved receipt
discounts; pressing Enter applies the code without placing an order.
Cards display the lowest active SKU
price without From; multi-variant cards expose option dropdowns, single-variant
available cards can add directly. Unavailable photos fade and stock label stands
out; product Add to cart remains visible but disabled grey for unavailable SKU.

Confirmed checkout settings: EUR, Bulgaria (BG), €5.00 flat shipping in `config/store.php`.
