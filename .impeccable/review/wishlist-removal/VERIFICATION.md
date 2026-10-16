# Wishlist removal — scoped finish review

The user removed wishlists from the product scope. Cards retain option selection
and cart purchase actions; account and mobile navigation retain the other links.
Restock subscriptions are future work, with no placeholder notification button.
The Studio Supply identity, product photography and coupon controls are preserved.
Historical Stage 6 review artifacts describe the earlier implementation.

- Native browser: catalog at 1280 × 800 and 390 × 844; no wishlist controls or
  horizontal overflow. Mobile option selection enables the 44 × 44 cart action
  and retains the selected variant in the product URL.
- Unavailable product at 390 × 844: stock status and disabled Add to cart remain;
  no wishlist controls or page overflow.
- Full PostgreSQL suite: 141 tests, 1449 assertions passed. Removal coverage checks
  retired routes for guests/accounts and migration preservation of coupons,
  immutable discounted orders/redemptions, customers and inventory.
- Forward migration applied locally. Its rollback recreates an empty table;
  removed wishlist saves are not recoverable through rollback.
- Fresh-cache Pint and production Vite build passed.
- Scoped design detector: zero non-advisory findings; 40 existing advisory
  palette/type/system documentation findings remain outside this removal.

Verdict: pass for the requested removal. Restock notification delivery remains
unimplemented; coupons, orders, cart rules and inventory are retained.
