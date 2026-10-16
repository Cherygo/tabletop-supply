# Product quick-add, checkout history, and configurable kit

Reviewed 16 October 2026. Verdict: ship.

Preserves the Studio Supply palette, typography, photography, and page hierarchy.
No new images were generated; the kit scene and component photography are reused.

Browser verification used the T3 collaborative preview against PostgreSQL's
isolated `tabletop_supply_test` database, with a separate verification server and
incognito session. Development customer/cart/inventory records were not reset.

- Card option selection changes its EUR price, adds that SKU in place, and links
  to the same selected variant on the product page. Confirmed with Double set.
- Kit page and card expose all three components and eligible variants, label and
  disable unavailable variants, and add ordinary component lines together.
- Kit-card choices survive addition and transfer to the kit page through its URL.
- A three-component purchase at €122.00 plus €5.00 shipping creates the receipt,
  empties the cart, and returning with Back shows the current empty cart.
- Checkout contains contact/delivery and demo acknowledgement without payment choices.
- Signed-out header has Cart / Sign in; signed-in desktop has Cart / Orders /
  Account. Mobile menu exposes order history only when signed in.
- Cancellation opens a native modal, initially focuses Keep order, closes with
  Escape, restores opener focus, and confirms cancellation with stock restoration.
- Desktop (1280 × 800) and phone (375 × 812) checks cover cards, kit configuration,
  navigation, and the confirmation popup. No horizontal overflow observed.
- Final mobile adjustment lets kit cards span both columns and gives regular
  variant selectors their own row. Kit card/select widths confirmed at 327px.
- Mechanical detector: 40 advisory palette/type-ramp documentation findings,
  no non-advisory findings. Existing design sidecar remains stale and was not
  regenerated as part of this scoped change.

Functional tests cover explicit eligibility, foreign-component database
constraints, unavailable/invalid selections with unchanged carts, current prices,
combined quantities, checkout, and history invalidation. Existing PostgreSQL race
coverage continues to exercise shared cart and inventory writers.
