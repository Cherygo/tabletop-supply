# Sold-out shopping refinement

User request: align inconsistent out-of-stock cards; replace unavailable Add to
cart with Notify when available; show subscription confirmation at bottom right;
make variant choices compact and on one line where they fit; grey sold-out
options but keep them selectable. This explicitly replaces the old requirement
for a disabled cart action. Preserve Studio Supply and existing stock/auth rules.

Operate extension, code-led. Photography → name/price/stock → compact choices →
the applicable cart/notification action. Card actions align at their bottom.
Variant choices wrap intrinsically on phones, retain native keyboard radios,
and keep names/prices readable. Sold-out state uses readable neutral text,
mineral fill and thicker grey boundaries; selection remains distinct. Notification
success is a dismissible live-status toast with safe viewport insets; errors stay
at the action. Guest notification goes through sign-in for the selected variant.

No new palette, type family, shipping images or admin redesign. No approved comp.
Quality bar: explicit stock/action truth, selectable unavailable options, compact
usable controls, matching card baselines and no page overflow on desktop/mobile.
