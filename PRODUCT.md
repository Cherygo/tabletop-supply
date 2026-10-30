# Tabletop Supply

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Customers browsing tabletop and gaming accessories. The catalogue covers dice,
trays, playmats, sleeves, deck boxes, tokens, and organizers. More specific buyer
personas are undecided; the current exploration must not assume expert-only use.

## Product Purpose

A personal ecommerce demo for learning DevOps, AWS, CI/CD, containers, queues,
observability, and recovery. Purchases are simulated. Development remains local
until the later AWS milestone.

## Operating Context

The storefront uses Laravel 13, Vue 3, Inertia 3, PostgreSQL 16, Vite, and Tailwind.
The application has a responsive Punchboard homepage, a PostgreSQL catalogue
with six categories, 12 individual products plus a configurable Game Night Kit,
23 variants, and dedicated product pages. Card selectors support quick additions
and retain the selected SKU when opening its product page.
Search, URL filters/sort, pagination, galleries, variant selection, EUR prices,
and demo stock are implemented. Registration, session login/logout, password
reset, account navigation, and PostgreSQL guest/account carts with merging are
implemented. Account-required simulated checkout, immutable orders/history,
stock movements, and cancellation are implemented. EUR, Bulgaria and €5.00 flat
shipping are the confirmed checkout settings. Filament administration manages
catalogue content, kit components, audited inventory and order fulfilment.
Percentage coupons are implemented. The user removed wishlists because they add
little to this shopping journey. Stage 7 implements targeted one-time restock
notifications, queued order confirmations, WebP uploads and CSV variant imports.
Local email uses log mail or Mailpit; SES delivery is not yet configured. The next
milestone is the local production container; the kit is already implemented.

## Capabilities and Constraints

The roadmap includes variant inventory, carts, account-required demo checkout,
orders, a game-night kit builder, and percentage coupons. Start with
12 products and expand only after the complete shopping journey works.

For the first five visual explorations the user confirmed: shopping individual
accessories leads the homepage, with a prominent kit-builder feature. Deliver
image mockups before implementing a chosen storefront. The five options must
explore different themes rather than five small palette changes.

## Brand Commitments

“Tabletop Supply” is the working name. The user wants a memorable, premium-ish
store, without making maximal visual beauty the project's main goal.

On 30 October 2026 the user released the earlier Studio Supply identity entirely
and asked for a modern, fast, interactive store with a real identity. After a
research pass and one re-roll they chose **Punchboard**: the store is an unpunched
board-game component sheet, with real chipboard material (they rejected a smooth,
artificial-looking render), products as die-cut pieces that pop out of their
sockets on hover with printed option tabs, a Contents manifest for the Game Night
Kit, a d20 "Roll for a pick", a slide-out "Your box" cart drawer, a visual kit
builder and card-to-product view transitions. The approved comp
(`.impeccable/mocks/decision/redesign/r1/pick.png`) is a layout guide only; its
painted product pictures are replaced by the catalogue photography. Avoid toy-like
tone and gamer RGB/neon. `DESIGN.md` records the implemented system. Cart glyphs identify
purchase actions separately: cards select the first/small option by default,
allow changing options, and add the selected variant directly. Prices always have two decimals without “From”; out-of-stock
cards fade imagery and show a clear label, while unavailable variants replace
the cart action with Notify when available. Sold-out options stay selectable and
visibly grey; variants use compact wrapping choices. Subscription confirmation
appears in a dismissible bottom-right toast. They also requested removing
decorative taglines, the footer disclaimer paragraph,
and the promotional banner price. Keep the short top demo notice. Products open
on their own pages rather than inline previews. The second banner can highlight
a kit, product, or collection; it does not imply an
unapproved discount. Begin with the kit feature. The implementation sequence is
recorded in `docs/IMPLEMENTATION_PLAN.md`.

## Evidence on Hand

`PROJECT_PLAN.md`, `AGENTS.md`, and `docs/ARCHITECTURE.md` contain the scope and
roadmap. `/home/cherygo/favorited-websites` contains saved visual references.
No real product photography, customer testimonials, ratings, sales figures,
shipping promises, or commercial guarantees have been supplied. Mockup products,
prices, and imagery are fictional and must be identified as demonstration data.

## Product Principles

- Make accessories understandable and easy to compare before adding spectacle.
- Preserve ordinary catalogue shopping while making kit building discoverable.
- Keep purchase simulation and fictional data honest.
- Use the app's operational learning goals to guide implementation scope.
