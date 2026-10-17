---
version: 1
slug: stage7
primary_target: resources/js/pages/RestockUnsubscribe.vue
related_targets: [resources/js/pages/Product.vue, resources/js/components/storefront/ProductCard.vue, resources/js/components/storefront/RestockNotice.vue, resources/js/components/storefront/StoreToast.vue, app/Filament/Resources/MailDeliveries, app/Filament/Resources/Imports, app/Filament/Resources/ProductImages, app/Filament/Resources/ProductVariants/Pages/ListProductVariants.php]
---

# Background work and one-time restock notifications

Mode: Operate. Stage 7 is a code-led extension of Studio Supply and the independent
native Filament panel. No approved new comp or visual identity replaces the
incumbent system.

## Direction contract

THESIS: Let a customer request one useful availability email and let an
administrator inspect and recover background work with explicit outcomes.
OWN-WORLD: Storefront mineral paper, charcoal Albert Sans, rectangular controls
and restrained clay actions; native Filament neutral surfaces, Inter, status
badges, tables and confirmation dialogs remain separate.
STORY: Choose an unavailable variant, subscribe or cancel at the account address,
and confirm signed cancellation; administrators inspect queued imports, photograph
optimization and email delivery, then resolve failures through the relevant action.
FIRST VIEWPORT: The product notification action replaces Add to cart for a
sold-out selection. The signed-cancellation page uses the existing account layout
with a heading, short explanation, Cancel notification and View product. Admin
resources retain their ordinary searchable table and responsive navigation.
FORM: Reuse existing storefront buttons, inline errors and loading labels; reuse
Filament tables, upload/import controls, notifications and retry confirmation.
FINISH: The local implementation has supplied desktop/mobile evidence and a ship
verdict for the resolved email timestamp wording. Shared identity files and image
provenance remain incumbent; external email acceptance is outside this review.

## Implemented surface behavior

The notification action replaces unavailable Add to cart. Notify when available
sends guests through sign-in; active requests expose Cancel notification. Compact
card actions read Notify / Cancel alert and retain full accessible labels. Success
appears in a dismissible bottom-right live-status toast. Requests disable while
updating and show Updating… with inline alert errors.
Available variants retain the ordinary purchase flow. Notifications use the
account address, send once and reserve no stock.

Product radio choices share one line where they fit and wrap intrinsically on
phones. Unavailable options stay selectable with muted stone text, mineral fill
and a grey boundary; the checked radio distinguishes their selected state.
Card stock text shares the price row and purchase controls align at the bottom.
The toast retains safe viewport insets and a 44px dismissal target.

Opening a signed cancellation link presents confirmation without mutation.
Confirmation submits POST and reads Cancelling… while disabled. An inactive
request explains that no notification is pending and retains View product.
The page reuses the shared header, disclosure, footer, heading and button system.

Background work navigation exposes CSV imports and Email deliveries. Imports show
processed, successful and failed row counts, completion state and a failed-row
download. Product images show optimization state, a recovery note and Retry
optimization for failures. Email deliveries show order/SKU, delivery state,
attempts, recorded send time and recovery note. Missing send time reads Not
recorded, preserving uncertainty. Retry delivery requires confirmation explaining
that an uncertain send may already have arrived and a retry may duplicate it.
Sent and cancelled messages expose no resend action. Wide tables scroll within
their containers; the mobile recovery captures show the action columns.

## Evidence and limits

Source checked: the targets above, `resources/css/app.css`, `docs/STAGE7.md`,
`DESIGN.md` and `.impeccable/design.json`. All twelve captures in
`.impeccable/review/background-stage7/` were inspected: product, unsubscribe,
imports, images, mail and mail-retry, each at desktop and mobile sizes. Their
capture context and functional verification are recorded in `VERIFICATION.md`;
the scored correction and its limited review scope are in `FINISH_REVIEW.md`.
This documentation pass ran no browser, application tests or detector.

The later sold-out refinement is recorded in
`.impeccable/review/stock-refinement/BRIEF.md`, `VERIFICATION.md` and the ship
verdict in `FINISH_REVIEW.md`. Its four inspected captures show the selected-product
region on desktop/mobile and the unavailable product controls with a real
subscription confirmation on desktop/mobile. The documented scroll positions
explain their framing. They confirm aligned card controls, compact wrapping
choices, selectable grey unavailable options and bottom-right confirmation.

No new palette, typography, shared radius, shadow, motion or photography tokens
are needed. Local SMTP capture does not verify SES configuration or real mailbox
acceptance. The production container and AWS deployment remain later milestones.

Cards default to the first active variant in admin order (normally small/standard),
including sold-out choices, so their price, product link and action are ready
without a placeholder step. Selected sold-out borders remain grey.
