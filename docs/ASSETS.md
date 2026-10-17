# Storefront asset provenance

The homepage and stage-2 catalogue use sixteen independently generated photographs
of fictional tabletop accessories. None is a crop of a website mockup. All imagery and prices
are clearly identified as demo material on the page.

| Asset | Subject | Source dimensions | Shipping widths |
| --- | --- | --- | --- |
| hero | Walnut tray, ivory dice, slate-blue deck box | 2048 × 768 | 768, 1536 |
| kit | Tray, ivory dice, lunar playmat | 2048 × 768 | 768, 1536 |
| aether-dice | Ivory/gold polyhedral dice | 1254 × 1254 | 480, 960 |
| walnut-tray | Walnut frame with charcoal felt | 1254 × 1254 | 480, 960 |
| lunar-playmat | Slate moon/mountain/lake illustration | 1254 × 1254 | 480, 960 |
| slate-deck-box | Blue textured box with crescent detail | 1254 × 1254 | 480, 960 |
| ember-dice | Amber resin dice with dark numerals | 1254 × 1254 | 480, 960 |
| obsidian-dice | Charcoal dice with gold numerals | 1254 × 1254 | 480, 960 |
| fold-flat-tray | Suede tray with brass snap corners | 1254 × 1254 | 480, 960 |
| atlas-playmat | Navy mat with gold constellations | 1254 × 1254 | 480, 960 |
| clear-sleeves | Transparent card sleeves | 1254 × 1254 | 480, 960 |
| walnut-token-box | Walnut box with divided compartments | 1254 × 1254 | 480, 960 |
| brass-tokens | Brass engraved counters | 1254 × 1254 | 480, 960 |
| session-organizer | Divided walnut tabletop organizer | 1254 × 1254 | 480, 960 |
| aether-dice-detail | Alternate close view of ivory dice | 1254 × 1254 | 480, 960 |
| walnut-tray-detail | Alternate close view of felt-lined tray | 1254 × 1254 | 480, 960 |

Generated with the native image-generation tool on 14 October 2026 (local time).
The exact prompts, native source paths, dimensions, hashes, and generator metadata
are retained in `.impeccable/assets/homepage/` (six original assets) and
`.impeccable/assets/catalogue/` (ten stage-2 assets). Each source PNG also embeds its
prompt. The two selected design comps supplied visual references only.

`public/images/storefront/` contains WebP derivatives at quality 82. Each file
has a provenance JSON sidecar carrying the original prompt and conversion details.
All 32 derivatives total approximately 2.0 MiB on disk. The browser selects
their sizes through `srcset`; the hero is prioritized and the kit image is lazy
loaded. Each image has a defined aspect and an accessible failure fallback.

To reproduce derivatives from the retained source assets, run:

```sh
node scripts/optimize-storefront-images.mjs
```

This helper uses `sharp-cli@6.1.0` through npm's execution cache, with no added
application dependency. It encodes/downsizes source images without changing their
content and writes the JSON sidecars. Native generation originals remain intact.

Synthetic limitations: dice face numerals are not physically reliable, and the
kit photo shows six loose dice rather than every piece described in the product
set; the brass-token photo is illustrative rather than an exact pack count. These images are illustrative, not factual product documentation.

## Typography

Albert Sans is fetched at build/development setup by Laravel Vite's Bunny font
provider and served locally. The production build contains its font files and
`@font-face` CSS; clients need no third-party font request. Configured weights are
400, 500, and 600 with swap behavior.

Source: [Albert Sans authors](https://github.com/usted/Albert-Sans), distributed
through [Bunny Fonts](https://fonts.bunny.net/family/albert-sans). The SIL Open Font
License is retained in `docs/licenses/Albert-Sans-OFL.txt`, sourced from
[Google Fonts](https://github.com/google/fonts/blob/main/ofl/albertsans/OFL.txt).

The wordmark is live text. Small interface icons are original geometric SVG paths
in `StoreIcon.vue`, with a consistent stroke; no external icon package is used.

The configurable Game Night Kit page and catalogue card reuse the existing `kit`
WebP scene and the three component product photographs. No additional raster
assets were generated or downloaded for this change; their provenance and demo
limitations remain as recorded above.

Filament administration introduces no new product photography. Its bundled Inter
font, Heroicons and compiled CSS/JavaScript are dependency assets published locally
by `filament:upgrade`; storefront typography and icons remain unchanged. Admin
uploads are user-provided JPEG/PNG/WebP files, stored under randomized public disk
keys with administrator-supplied descriptions. The original upload is served until
background processing finishes. Stage 7 generates versioned 480/960px WebP
derivatives through PHP GD without upscaling, retaining source orientation, aspect
ratio and alpha. Both originals and replaced versions are retained for receipts.
PHPUnit fake upload fixtures are test-only and are not shipping catalogue assets.

Coupon controls reuse existing catalogue photographs and the storefront icon
system; no additional raster assets were generated.
