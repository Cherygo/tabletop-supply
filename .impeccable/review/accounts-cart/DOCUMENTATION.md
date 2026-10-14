# Accounts/cart design documentation

Updated the incumbent `DESIGN.md` and `.impeccable/design.json` from the shipped
Studio Supply extension. The user authorized replacing product inspection arrows
and proceeding with accounts/persistent carts. This pass records that approved
change within the existing world; it does not establish a replacement identity.

## Recorded behavior

- Full product cards remain named product-page links. The old circular inspection
  arrow component and unused circle token are removed; product names turn clay
  and underline on hover/focus. The sidecar card preview carries the same cue,
  focus outline and reduced-motion behavior, with no replacement icon.
- Single-column login, registration, reset-request and reset-password forms reuse
  square labelled controls. Field errors, first-invalid focus, submitting labels,
  password clearing, hints, alternate paths and shared status feedback are recorded.
  Account details, cart navigation and submitting sign-out are described.
- Cart rows show image/name/variant, current server unit price and line total,
  labelled quantity, explicit update/remove actions, processing labels and errors.
  Empty, zero-stock, unavailable/inactive and stock-change states retain recovery.
  The mineral subtotal panel states that checkout is unavailable and stock is not
  reserved; guest sign-in and continued-shopping paths are the actions.
- In-stock product variants expose cart addition with quantity bounded to one
  through the smaller of 99 and stock, disabled/loading controls and alert feedback.
- Header Cart/count stays visible on mobile. Account/Sign in moves into the menu;
  desktop search remains on homepage/product pages. Responsive form/row/summary
  measurements are recorded as source-observed adaptations.

## Sources and verification

Read `PRODUCT.md`, the account/cart, homepage and catalogue surface briefs,
`resources/css/app.css`, and the shipped ProductCard, CartLine, StoreHeader,
StoreLayout, Product, Cart, Account and AuthForm source. Existing material assets
and provenance remain under `docs/ASSETS.md`; no raster was generated or changed.
The original sidecar walnut-tray data URI is byte-for-byte unchanged and reused
in the cart-row preview. The sidecar now has ten self-contained component previews,
including account field, cart row and subtotal summary examples.

`FINISH_REVIEW.md` initially reviewed twenty captures and identified a persistence
fix only. The root's final `VERIFICATION.json` enumerates twenty-one existing
captures after adding the login-error mobile capture, spanning 1440/1280px desktop,
390px phone and 320px cart widths, with no recorded horizontal overflow. This
source-extraction pass consumes that evidence; it does not claim a second browser
review. Root verification reports 57 PostgreSQL tests / 525 assertions, Pint and
the final production asset build passing, plus actual browser cart add/update,
register/login merging, logout persistence and password-reset flows. These checks
were not rerun for the documentation-only update.

The documentation validation parses YAML/JSON, checks the eight canonical section
headings and token/component references, confirms the eight permitted component
property names, and checks all ten snippets for balanced CSS blocks and keyboard
focus. Exact comparisons against incumbent HEAD pass for palette, typography,
spacing, sidecar color/type metadata and tonal ramps, narrative, and the original
embedded product-card image. No new primitive scale or ramp was invented.

## Drift not canonized or repaired

The detector ran once and reported 29 advisory documentation omissions with zero
blocking patterns: one undocumented notice text color and 28 literal type-size
findings. Twenty-two findings are on pre-account/cart CSS lines; seven concern
observed account/cart heading, row, subtotal or supporting-copy sizes. This pass
records relevant responsive component measurements in prose/snippets while
preserving the incumbent primitive type ramp; it does not silently add every
literal size or the historical notice color to the token palette. No detector
rerun or reduction in its historical count is claimed.

The preserved sidecar retains historical body-role metadata and its original
breakpoint subset; this scoped update does not repair unrelated metadata drift.
Synthetic dice-photography limitations remain asset limitations rather than
visual-system rules. Checkout, order, dialog and admin patterns remain outside
this implemented surface. No craft-floor defect was promoted to house style.
