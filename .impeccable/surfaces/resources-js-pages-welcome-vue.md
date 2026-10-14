---
version: 1
slug: "resources-js-pages-welcome-vue"
primary_target: "resources/js/pages/Welcome.vue"
related_targets: ["resources/css/app.css","resources/js/components/storefront"]
---

# Homepage — Studio Supply
Target: resources/js/pages/Welcome.vue
Mode: persuade. Scope: stage 2 homepage cleanup and catalogue integration.
Authority: the user selected a combination of original Studio Supply and Object-led;
the two screenshots are visual references for this hybrid, not a single identical
viewport to duplicate. Use their hero → product shelf → featured banner sequence.
Read featured products from the stage-2 catalogue; stage 3 adds account/cart navigation, while checkout is a later milestone.

## Direction contract
THESIS: A contemporary design shop for the table. Physical objects carry the
identity; useful navigation leads immediately to four featured catalogue products.
OWN-WORLD: Light mineral surfaces, charcoal architectural sans, walnut and ivory
objects, one clay-red action color, rectangular photography, generous quiet space.
STORY: Understand the accessories, inspect an object, discover a game-night kit.
FIRST VIEWPORT: Slim demo disclosure and wordmark/navigation. A wide continuous
still life, dark headline and left-side action; four product photographs below;
the contrasting kit banner begins the next passage. On mobile, copy sits above
its photograph and the shelf becomes two columns.
FORM: User-pinned hybrid of refinement options 1 and 2; original direction seed
540ed54a. The hybrid is implemented from code with both selected references,
preserving their hierarchy and material identity.
FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance

## Behavior and boundaries
Real catalogue navigation, accessible mobile menu and server-backed search,
dedicated product links, and expandable kit contents. EUR prices and availability
come from PostgreSQL. The banner has no price or decorative tagline; its expanded
contents link to three individual products with plain text actions. Product cards
use name underline cues rather than circular arrows. Header account/cart links
are functional. No checkout totals, discount, shipping promises, or kit additions. Preserve the short top
demo notice; remove the requested footer disclaimer and decorative copy. Honor
reduced motion and visible keyboard focus.
