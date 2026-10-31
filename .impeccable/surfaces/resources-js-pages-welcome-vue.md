---
version: 1
slug: "resources-js-pages-welcome-vue"
primary_target: "resources/js/pages/Welcome.vue"
related_targets: ["resources/css/app.css","resources/js/components/storefront"]
---

# Storefront redesign — Punchboard
Target: resources/js/pages/Welcome.vue (homepage first viewport is the comp-led surface; the
same world re-skins header, footer, catalogue, product, kit, cart drawer and shared components).
Mode: persuade (homepage); catalogue/product/cart surfaces inherit the world as operate surfaces.
Authority: the user released the Studio Supply identity entirely (palette, type, layout, imagery),
asked for a modern, fast, responsive, interactive store with unique features, and chose the
Punchboard direction after one re-roll. User note on the decision comp: "too smooth … looks
artificial" — the build must read as real printed chipboard, not a glossy render.
Features requested: slide-out cart drawer, visual kit builder, live dice-roll moments, quick
view-transitions between card and product page. Avoid toy-like and gamer RGB/neon.
Research: Sol 6.1 report (11 stores; kit builder as signature, cart drawer, honest stock).

## Direction contract
THESIS: The store is an unpunched game component sheet: every product is a die-cut piece you
pop into your cart. It refuses the hero-headline-over-a-row-of-equal-cards template.
OWN-WORLD: Real grey-brown chipboard with visible fibre and crushed die-cut edges, sprue nubs
and punched-out holes revealing the darker board beneath; three spot inks — deep teal, mustard,
tomato — printed with slight press grain; a heavy contemporary grotesk printed on the board;
products photographed for real inside their cut-outs; a back-of-box Contents manifest grammar.
STORY: The visitor sees the accessories as parts of one game, reads price and stock at a glance
(an empty punched hole means sold out), pops a piece into the cart drawer, and builds the Game
Night Kit by filling its Contents manifest.
FIRST VIEWPORT: Demo strip, then the header printed along the board's top edge. The punchboard
sheet fills the viewport: "Pop out game night." top-left; the largest die-cut piece is a featured
dice set with real price and a working Add to cart tab; three or four smaller live pieces; a
Contents manifest column on the right with the kit and Build the kit; a d20 roll-for-a-pick piece.
FORM: Punchboard, position 1 on the re-roll's ordered list (IMPECCABLE'S PICK card, chosen by the
user); seed key 55de577a, re-roll 1.
FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance

## Behavior and boundaries
Real catalogue data only: names, EUR prices with two decimals and no "From", stock, variants and
kit eligibility come from Laravel. No invented shipping offers, discounts, savings, capacities,
ratings or products. Keep the short demo notice. Cart additions stay server-validated; the drawer
reflects server data. Sold-out options remain selectable with Notify; reduced motion removes
roll/pop motion; keyboard focus and dialog semantics for the drawer.
