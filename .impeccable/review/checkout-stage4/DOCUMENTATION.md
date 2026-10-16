# Stage-4 design documentation

Disposition: documented within the approved Studio Supply extension.

The write boundary was `DESIGN.md`, `.impeccable/design.json`, and this report.
No application code, CSS, assets, product brief, surface contract, or other design
record was edited by this pass. No browser was run and no commit or push was made.

`DESIGN.md` now records two-decimal EUR pricing without “From”; product inspection
links and separate 44px cart actions; multiple-active-variant option selection
versus direct single-variant addition; faded/grayscale unavailable card imagery;
explicit clay stock text; and the visible grey disabled product purchase action.
It replaces the previous future-checkout description with the shipped cart path,
contact/address/demo-payment form, receipt/history layouts, and inline cancellation
confirmation. EUR, Bulgaria and €5.00 shipping are grounded in `config/store.php`.

The sidecar updates the existing primary-button, product-card and cart-summary
samples and adds the checkout field and checkout/receipt summary. Twelve samples
remain because the ten incumbent samples were retained; unrelated patterns were
not removed to meet a sample-count target. Preview controls are static HTML/CSS
representations of shipped visual states, without framework or checkout logic.

Source evidence: `resources/css/app.css`; `resources/js/pages/Checkout.vue`;
`resources/js/pages/orders/{Show,Index}.vue`; relevant cart, product and account
markup; storefront `ProductCard.vue`, `CheckoutField.vue`, and `StoreIcon.vue`;
`resources/js/utils/money.js`; and `config/store.php`. The product context and
stage-4 brief/surface contract constrain the extension. `FINISH_REVIEW.md` supplies
the ship verdict and records inspection of all sixteen captures. No approved
checkout comp exists; this was a code-led extension of the incumbent identity.

Validation passed: JSON parsing; YAML frontmatter parsing and allowed component
properties; canonical section order; preservation against HEAD of all incumbent
primitive tokens, sidecar extension metadata/ramps, unrelated component samples,
and embedded image URI strings; exact do/don't narrative mapping; two-decimal EUR
sample values; absence of a “From” price prefix and stale future-checkout boundary;
and `git diff --check` for the system files.

Not canonized or repaired: the pre-existing detector documentation/ramp findings,
historical extraction omissions, and synthetic-image limitations. They are outside
the approved pricing, purchase-state, checkout and orders scope. Existing palette,
type ramp, spacing, geometry, motion, tonal ramps and image provenance remain
unchanged; their current values were not reinterpreted as part of this pass.
