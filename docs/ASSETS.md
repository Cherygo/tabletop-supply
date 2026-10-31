# Storefront asset provenance

The Punchboard redesign (October 2026) replaced every storefront photograph. Products
are photographed top-down resting on the darker inner ply of a punched chipboard
sheet; the page itself is a tiled chipboard texture. None of the images is a crop of
a website mockup, and all imagery and prices are identified as demo material.

| Asset | Subject | Source | Shipping files |
| --- | --- | --- | --- |
| aether-dice, aether-dice-detail | Ivory/gold polyhedral dice (set and close view) | 1024 × 1024 | 480, 960 |
| ember-dice, obsidian-dice | Amber resin dice; charcoal dice with gold numerals | 1024 × 1024 | 480, 960 |
| walnut-tray, walnut-tray-detail | Walnut tray with charcoal felt (empty; with three dice) | 1254 × 1254 | 480, 960 |
| fold-flat-tray, session-organizer | Charcoal suede tray; three-compartment walnut organizer | 1254 × 1254 | 480, 960 |
| lunar-playmat, atlas-playmat | Moon/mountain/lake mat; navy constellation mat | 1024 × 1024 | 480, 960 |
| slate-deck-box, clear-sleeves | Slate leatherette deck box; fanned clear sleeves | 1024 × 1024 | 480, 960 |
| walnut-token-box, brass-tokens | Six-compartment walnut box; brass counters | 1024 × 1024 | 480, 960 |
| kit | Walnut tray with dice beside the lunar playmat | 1536 × 1024 | 768, 1536 (8:3 crop) |
| aether-sheet | Aether dice, each seated in its own punched pocket | 1536 × 1024 | 768, 1536 |
| board | Seamless chipboard top-ply texture | 1024 × 1024 | 1024 |
| hole | Empty punched hole with crushed walls | 1536 × 1024 | source only; derives `deep-768` (image-loading ground), `floor-996` (seamless hole floor: shadow-free centre healed by a half-offset roll and centre blend per axis) and `rim-640` (9-slice wall) |

All sources were generated on 29–30 October 2026 with Codex GPT-6.1 Sol's native
image-generation tool. The exact prompt for each is in
`.impeccable/assets/punchboard/<name>.prompt.txt`, its PNG embeds the prompt, and
`<name>.png.json` records the tool, model, original output path and dimensions.
Earlier Studio Supply sources remain in `.impeccable/assets/{homepage,catalogue}`
for history; the shipping files under `public/images/storefront/` were replaced in
place, so database image records and receipt snapshots keep working paths.

`public/images/storefront/` contains WebP derivatives at quality 82 (84 for the rim)
with provenance JSON sidecars. Reproduce them with:

```sh
node scripts/optimize-storefront-images.mjs
```

The helper runs `sharp-cli@6.1.0` through npm's execution cache, with no added
application dependency.

Synthetic limitations: dice numerals are not physically reliable; the kit photo and
token counts are illustrative; the homepage Aether pocket sheet is a marketing scene,
not product packaging. These images are illustrative, not factual product documentation.

## Typography

Archivo (variable: width 62–125%, weight 100–900) is self-hosted from
`resources/fonts/archivo/archivo-latin-wdth-normal.woff2`, taken from the
`@fontsource-variable/archivo@5.3.0` package. Vite bundles and fingerprints it into
`public/build`, and the page shell preloads it through `Vite::asset()`. Display
text uses its black, condensed instances; body text uses normal width. No third-party
font request is made. Source: [Omnibus-Type/Archivo](https://github.com/Omnibus-Type/Archivo);
SIL Open Font License retained in `docs/licenses/Archivo-OFL.txt` and beside the font.
Albert Sans (the previous storefront face) is no longer shipped; its license file is
kept for history.

The wordmark is live text. Small interface icons are original geometric SVG paths
in `StoreIcon.vue`, with a consistent stroke; no external icon package is used.

The configurable Game Night Kit page and catalogue card reuse the `kit` scene and
the three component product photographs.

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
