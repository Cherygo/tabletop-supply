---
version: 1
slug: "resources-js-pages-cart-vue"
primary_target: "resources/js/pages/Cart.vue"
related_targets: ["resources/js/pages/auth/AuthForm.vue", "resources/js/pages/Account.vue", "resources/js/components/storefront/ProductCard.vue", "resources/js/pages/Product.vue"]
---

# Accounts and persistent carts
Mode: Operate. Scope: stage 3 inside the existing Studio Supply storefront.
User authorized accounts/carts and replacing product inspection arrows. Use
plain product names as the link cue, with a clay underline on hover/focus; the
photograph and metadata remain one accessible link. Stage 4 adds a separate cart
glyph for purchase actions, with two-decimal prices and visible stock states.

## Direction contract
THESIS: Keep selections across visits and carry them into an account without
making the storefront feel like a separate dashboard.
OWN-WORLD: Mineral paper, charcoal Albert Sans, clay primary actions, rectangular
photographs, flat labelled fields and ruled rows. Existing tokens remain fixed.
STORY: Add a selected variant, adjust/remove cart lines, sign in or create an
account, merge guest selections, and return to the persistent cart.
FIRST VIEWPORT: Cart title/count, image/name/variant/quantity rows and a compact
subtotal panel; on phones rows and summary stack. Account forms use a readable
single column with heading, labelled fields, primary action and alternate path.
FORM: Code-led extension, conventional account forms and shopping-bag rows. No
new visual-world or open concept decision; useful state handling leads.
FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance

## Boundaries and states
Registration/login/logout/password reset/account navigation; PostgreSQL guest
and user carts, one line per variant, server prices/quantity validation, ownership
policies, login/register merge. Duplicate lines combine up to stock/99; unavailable
lines remain visible for removal. Cart does not reserve stock. Stage 4 checkout
and orders are implemented: show configured Bulgaria/€5.00 shipping and a working
checkout link (sign-in continuation for guests), disabled for invalid lines.
Kit additions and checkout coupons are implemented separately. Show empty/error/loading/success,
stock reductions and inactive products.
