---
version: 1
slug: "resources-js-pages-catalogue-vue"
primary_target: "resources/js/pages/Catalogue.vue"
related_targets: ["resources/js/pages/Product.vue"]
---

# Catalogue and product pages
Mode: Operate. Scope: stages 2–3, catalogue, product pages, and cart additions.
Preserve DESIGN.md's Studio Supply world. User requests removing decorative
homepage/footer copy and banner price, replacing inline previews with product
pages, and filling the shop with a 12-product PostgreSQL catalogue.

## Direction contract
THESIS: A useful, material-led shop: find an accessory, open its page, select an
actual variant. Product information and controls lead; no extra marketing copy.
OWN-WORLD: Existing light mineral ground, charcoal Albert Sans, clay actions,
rectangular photographic objects, flat fields and readable stock/error states.
STORY: Search/filter/sort a paginated catalogue, inspect photos/specifications,
and select a variant with its price and availability, on an addressable page.
FIRST VIEWPORT: Catalogue title/count, compact filter column, dense product grid.
Product page pairs a large image/gallery with name, price, description, variants,
stock, cart additions and specifications. Mobile stacks forms and uses a two-column catalogue.
FORM: Code-led extension of the user-approved Studio Supply system; primary task
is browsing and selection. The original two selected comps are identity references.
FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance

## Boundaries and states
12 fictional products, 5 categories, 23 active SKU variants, EUR integer prices,
PostgreSQL JSONB and constraints. URL filters and variant selection. Show loading,
empty/error, unavailable, out-of-stock and missing-image states. Stock is demo
data. Stages 3–4 add accounts/carts and simulated checkout; real transactions are absent.
Product cards use name underline cues instead of circular arrows; whole cards
remain links. Product pages can add available variants to persistent carts. Preserve
the small top demo notice, remove requested footer/tagline/banner-price text.
