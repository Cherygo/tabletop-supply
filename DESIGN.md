---
name: Tabletop Supply — Punchboard
description: The storefront is one unpunched game component sheet; every product is a die-cut piece you pop into your box.
colors:
  teal: "#0d3c45"
  teal-press: "#072a31"
  mustard: "#e2a92c"
  tomato: "#c2452a"
  tomato-ink: "#7a2410"
  tomato-display: "#a8391f"
  board: "#c6bdae"
  board-light: "#dbd6cb"
  board-deep: "#8d7e6a"
  ink: "#1a1c1b"
  text-strong: "#1b1d1a"
  ink-soft: "#443d31"
  tab-ink: "#221a08"
  on-teal: "#f4ecd9"
  spent: "#a69d90"
  spent-text: "#5a5245"
  kerf: "rgb(52 42 30 / 0.5)"
typography:
  display:
    fontFamily: "Archivo, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(58px, 6.4vw, 98px)"
    fontWeight: 900
    lineHeight: 0.86
    letterSpacing: "-.025em"
    fontVariation: "'wdth' 76"
  headline:
    fontFamily: "Archivo, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(44px, 5vw, 76px)"
    fontWeight: 900
    lineHeight: 0.9
    letterSpacing: "-.015em"
    fontVariation: "'wdth' 74"
  section-title:
    fontFamily: "Archivo, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(34px, 3.6vw, 54px)"
    fontWeight: 900
    lineHeight: 0.95
    letterSpacing: "-.015em"
    fontVariation: "'wdth' 74"
  wordmark:
    fontFamily: "Archivo, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(28px, 3vw, 46px)"
    fontWeight: 900
    lineHeight: 1
    letterSpacing: "-.01em"
    fontVariation: "'wdth' 70"
  price:
    fontFamily: "Archivo, ui-sans-serif, system-ui, sans-serif"
    fontSize: "27px"
    fontWeight: 900
    lineHeight: 1
    fontFeature: "'tnum', 'lnum'"
    fontVariation: "'wdth' 80"
  title:
    fontFamily: "Archivo, ui-sans-serif, system-ui, sans-serif"
    fontSize: "21px"
    fontWeight: 800
    lineHeight: 1.05
    letterSpacing: "-.005em"
    fontVariation: "'wdth' 82"
  body:
    fontFamily: "Archivo, ui-sans-serif, system-ui, sans-serif"
    fontSize: "16px"
    fontWeight: 400
    lineHeight: 1.5
  label:
    fontFamily: "Archivo, ui-sans-serif, system-ui, sans-serif"
    fontSize: "15px"
    fontWeight: 800
    lineHeight: 1.35
rounded:
  notch: "16px"
  image: "3px"
  piece: "6px"
  field: "8px"
  button: "10px"
  pill: "999px"
spacing:
  gutter: "clamp(20px, 3.4vw, 56px)"
  sheet-column-gap: "clamp(16px, 1.6vw, 26px)"
  sheet-row-gap: "clamp(22px, 2.2vw, 34px)"
  grid-gap: "24px"
  rim: "14px"
  panel: "20px 18px"
  tab: "15px 18px 14px"
components:
  button-primary:
    backgroundColor: "{colors.teal}"
    textColor: "{colors.on-teal}"
    typography: "{typography.label}"
    rounded: "{rounded.button}"
    padding: "12px 22px"
    height: "48px"
  button-primary-hover:
    backgroundColor: "{colors.teal-press}"
    textColor: "{colors.on-teal}"
  button-mustard:
    backgroundColor: "{colors.mustard}"
    textColor: "{colors.tab-ink}"
    rounded: "{rounded.button}"
    padding: "12px 22px"
    height: "48px"
  button-secondary:
    backgroundColor: "transparent"
    textColor: "{colors.text-strong}"
    rounded: "{rounded.button}"
    padding: "12px 22px"
    height: "48px"
  button-disabled:
    backgroundColor: "{colors.spent}"
    textColor: "{colors.spent-text}"
    rounded: "{rounded.button}"
  piece-tab:
    backgroundColor: "{colors.mustard}"
    textColor: "{colors.tab-ink}"
    typography: "{typography.title}"
    padding: "{spacing.tab}"
  piece-tab-sold-out:
    backgroundColor: "{colors.spent}"
    textColor: "{colors.tab-ink}"
  option-tab:
    backgroundColor: "{colors.board-light}"
    textColor: "{colors.tab-ink}"
    rounded: "{rounded.field}"
    padding: "6px 12px"
    height: "40px"
  option-tab-selected:
    backgroundColor: "{colors.mustard}"
    textColor: "{colors.tab-ink}"
  input-field:
    backgroundColor: "{colors.board-light}"
    textColor: "{colors.ink}"
    rounded: "{rounded.field}"
    padding: "10px 12px"
    height: "46px"
  category-chit:
    backgroundColor: "{colors.board-light}"
    textColor: "{colors.text-strong}"
    rounded: "{rounded.pill}"
    padding: "8px 18px"
    height: "44px"
  category-chit-active:
    backgroundColor: "{colors.teal}"
    textColor: "{colors.on-teal}"
  contents-panel:
    backgroundColor: "{colors.board-light}"
    textColor: "{colors.ink}"
    padding: "{spacing.panel}"
  cart-count:
    backgroundColor: "{colors.teal}"
    textColor: "{colors.on-teal}"
    rounded: "{rounded.pill}"
    size: "30px"
  roll-token:
    backgroundColor: "{colors.tomato}"
    textColor: "{colors.on-teal}"
    rounded: "{rounded.pill}"
    size: "112px"
---

# Design System: Tabletop Supply — Punchboard

## Overview

**Creative North Star: "The Unpunched Sheet"**

The whole storefront is one printed game component sheet. The page ground is a tiled chipboard scan with visible fibre, held under a thin warm veil. Spot inks are printed onto that board at partial coverage, so the fibre always reads through the colour. Products are die-cut pieces seated in sockets punched into the sheet. A piece's printed tab carries its name, price, stock and cart action. Its photograph sits on a lighter top ply inside a crushed die-cut rim, with the darker inner ply showing at the edges. When a piece sells out, the socket shows the empty punched hole with the photograph ghosted into it.

The system is dense and tactile, not airy. A 24-column sheet packs pieces of different sizes edge to edge the way a real punchboard does: one hero piece, wide pieces, narrow pieces, standard pieces, and a back-of-box Contents manifest. Interaction is physical. On hover or focus a piece lifts and tilts out of its socket, and printed option tabs slide out from under it. A d20 token rolls. Pieces drop into the "Your box" drawer, which is a socket well of its own.

The world rejects the template of a hero headline above a row of equal cards. Size, seating and the empty hole carry the hierarchy.

**Key Characteristics:**
- Tiled chipboard ground (512px tile) under a light veil. No flat page colour.
- Spot inks (teal, mustard, tomato) printed over the board texture at partial opacity, never as flat fills on panels.
- Die-cut notched corners via clip-path on tabs, panels, drawer lines and dialogs.
- Product pieces seated in sockets framed by a raster 9-slice rim over a seamless floor from the same photograph.
- Lift-and-tilt hover with printed option tabs sliding out. Empty punched holes for sold-out products.
- Self-hosted Archivo variable font: black, condensed display; normal-width body.

## Colors

The palette has three spot inks on grey-brown chipboard. Colour is ink on board, so every large fill is a translucent ink layer over the board texture.

### Primary
- **Press Teal** (#0d3c45): The filled ink for actions and the footer. It is printed at 90% over the board for primary buttons, the current category chit and the footer, and used solid for the cart count, pagination, toasts and focus outlines. It is not a text colour on the board: as small text it read as muddy against the chipboard, so headings, prices, links and labels use Press Black. **Deep Press Teal** (#072a31) is its pressed state and the 2px board edge under primary buttons.

### Secondary
- **Tab Mustard** (#e2a92c): The colour of the printed piece tabs, the demo notice, flash status, selected option tabs, the selected gallery thumbnail, order status and the kit's "Build the kit" button. As a fill it is printed as `rgb(236 172 34 / .74)` over board, so the rendered tone shifts with the fibre. As a solid it marks the current nav underline, link underlines and the search field's focus-within outline.

### Tertiary
- **Tomato** (#c2452a): A rare accent. It colours the d20 roll token (90% ink over board), the cart-count bump flash, the input caret, nav hover underlines, invalid-field borders and the second line of the homepage headline. **Tomato Ink** (#7a2410) is the text-safe version for errors, "Out of stock" and discount rows (4.7:1 on board).

### Neutral
- **Chipboard** (#c6bdae): The top ply. It is the page, header and drawer ground, the piece body and the ring around the d20. It is always paired with the board texture tile.
- **Light Board** (#dbd6cb): Field and quantity-control backgrounds, the dialog ground and image placeholders inside pieces.
- **Deep Ply** (#8d7e6a): The darker inner ply seen through punched holes and the image-loading ground, paired with the deep texture. Hole floors use `floor-996.webp`, a seamless tile healed from the hole photograph, so they continue the rim instead of meeting a flat fill.
- **Ink** (#1a1c1b): Body text.
- **Press Black** (#1b1d1a): Headings, the wordmark, prices, navigation, links, labels, field rules, secondary-button rings and section rules on the board (about 9:1).
- **Soft Ink** (#443d31): Secondary text, notes, meta and dt labels (6.1:1 on board).
- **Tab Ink** (#221a08): Text printed on mustard tabs and option tabs (8.6:1 on mustard ink).
- **Cream on Teal** (#f4ecd9): Text on teal and tomato ink, and on hole floors.
- **Spent Board** (#a69d90) / **Spent Text** (#5a5245): Disabled buttons, sold-out tabs and unavailable option tabs. Spent board is printed at 82% over the texture.
- **Kerf** (rgb(52 42 30 / .5)): The cut line. It draws 1px insets on panels and pieces, header and drawer rules, and 2px dashed manifest dividers.

### Named Rules
**The Ink-On-Board Rule.** Any coloured surface larger than a badge is a translucent ink layer stacked over `board-1024.webp` at 512px. A flat opaque fill on a panel, tab or button breaks the material.

**The Teal Acts Rule.** Teal is the filled action ink; Press Black does the reading. Mustard marks a printed tab or a selection. Tomato is reserved for the d20, alerts and moments of emphasis, never for a primary action.

## Typography

**Display Font:** Archivo variable (wdth 62–125, wght 100–900), bundled by Vite from `resources/fonts/archivo/archivo-latin-wdth-normal.woff2` and preloaded in the app shell (with ui-sans-serif, system-ui fallback)
**Body Font:** Archivo at normal width

**Character:** One family, two voices. Display and prices are black and condensed, like a grotesk printed heavy on the board. Body, labels and meta stay at normal width, so reading text never looks squeezed.

### Hierarchy
- **Display** (900, clamp(58px, 6.4vw, 98px), 0.86, wdth 76): Homepage sheet headline only. Its second line is a block span in tomato display (#a8391f, 3.2:1 on the board for large text).
- **Headline** (900, clamp(44px, 5vw, 76px), 0.9, wdth 74): Page h1 on catalogue, product, kit, cart, checkout, account, orders and 404. The auth page uses clamp(36px, 3.6vw, 48px).
- **Section Title** (900, clamp(34px, 3.6vw, 54px), 0.95, wdth 74): Board section heads under a 2px Press Black rule. The Contents panel and drawer heads use the same voice (36–48px, wdth 74).
- **Wordmark** (900, clamp(28px, 3vw, 46px), wdth 70, uppercase, word-spacing .14em): Header and footer wordmark. 24px under 560px.
- **Price** (900, 27px, wdth 80, tabular lining numerals): Piece prices. The hero piece uses clamp(28px, 2.3vw, 36px) and the product page clamp(36px, 3.4vw, 52px).
- **Title** (800, 21px, 1.05, wdth 82): Piece names. The hero uses clamp(22px, 1.8vw, 28px) and mobile 18px.
- **Body** (400, 16px, 1.5): Running text. Product descriptions use 17px at 1.6 with a 62ch measure.
- **Label** (800, 14–15px): Field labels, legends and option text, in Press Black. Meta text is 500 weight at 14px.

### Named Rules
**The Two Widths Rule.** Only display text, section heads, the wordmark, piece names and prices get condensed (wdth 70–82). Everything a shopper reads in sentences stays at normal width.

**The Tabular Money Rule.** Every price uses `tabular-nums lining-nums`, does not wrap, and is formatted as EUR with exactly two decimals (en-IE). There is never a "From" prefix.

## Layout

The page is a `page-width` container capped at 1600px, with a fluid gutter of clamp(20px, 3.4vw, 56px). The homepage is a **24-column sheet** with a fluid column gap (clamp(16px, 1.6vw, 26px)) and row gap (clamp(22px, 2.2vw, 34px)). At desktop it has four zones. The intro (headline, lede, d20) takes columns 1–9. The hero piece takes 10–19. The Contents manifest takes 20–24. Below them sits a row with a wide piece (1–9), two narrow pieces (5 columns each) and a standard piece under the manifest (20–24), preferring a sold-out piece there. "More from the sheet" follows as a 3-up grid of full standard pieces (two rows of six).

Responsive behaviour:
- **1280px:** The intro takes 10 columns and the hero 14. Contents spans the full width as a three-part horizontal band. Row pieces take 12 columns each. Desktop navigation hides.
- **1023px:** The header collapses to wordmark, cart and menu, and the mobile menu holds the search. The intro and hero go full width. Contents stacks. Product, kit and cart layouts go single column.
- **760px:** Every sheet piece goes full width. Filters become a 2-column grid.
- **560px:** Product grids go 1-up and piece images use a 1.45 ratio. The cart label hides, leaving the count. The d20 shrinks to 92px.

Catalogue grids are 3-up beside a 230px sticky filter panel and drop to 2-up at 1100px. Generic product grids are 4-up, then 3, 2 and 1. The cart sits beside a 340px summary, and checkout beside a 400px summary.

## Elevation & Depth

Depth here is physical, not ambient. There are three planes. The **deep ply** is darker and shows through holes. The **board** is the sheet surface. A **lifted piece** has been popped out. Sockets sink by framing the deep ply in a raster rim. Pieces sit flush at rest with only a kerf ring and a 2–3px contact shadow. They earn a long, warm lift shadow only on hover, on focus, or once popped out (kit slots, product gallery).

### Shadow Vocabulary
- **Lift** (`box-shadow: 0 22px 28px -14px rgb(38 26 12 / .55), 0 3px 6px rgb(38 26 12 / .18)`): A piece lifted out of its socket on hover or focus, seated kit-slot pieces and the product gallery photo.
- **Seated contact** (`box-shadow: 0 0 0 1px var(--kerf), 0 2px 3px rgb(38 26 12 / .25)`): A piece at rest in its socket.
- **Tab drop** (`box-shadow: 0 6px 12px -6px rgb(38 26 12 / .6), inset 0 0 0 1px var(--kerf)`): Option tabs and kit slot labels sliding out from under a piece.
- **Board edge** (`box-shadow: 0 2px 1px #072a31`): The thickness of a printed button. It collapses to 0 with a 2px translateY on press.
- **Drawer and dialog** (`-20px 0 40px -18px rgb(38 26 12 / .55)`; `0 30px 60px -20px rgb(26 22 16 / .6)`): Overlays only.
- **Ringed token** (`0 0 0 6px var(--board), 0 0 0 7px var(--kerf), 0 8px 14px -6px rgb(38 26 12 / .5)`): A round token punched from the board (d20) and the gallery photo's board margin.

### Named Rules
**The Flush-Until-Touched Rule.** Pieces rest flush in their sockets. Lift and tilt appear only in response to hover, focus or seating, never as a resting decoration.

**The Hole Is Deeper Rule.** Anything that holds pieces (product sockets, the drawer well, cart lines, the kit table, the product gallery) is a hole floor framed by the rim, not a raised card.

## Shapes

There are two corner languages, and each has its own job. **Die-cut notches** (`--notch`, 16px chamfers on the two top corners via clip-path) shape everything printed on the board as a panel or tab. That covers piece tabs, the Contents manifest, filters, specifications, the kit manifest, cart and checkout summaries, account details, auth panels, order rows, cart and drawer lines, and confirmation dialogs. **Rounded die-cuts** shape the pieces you press: buttons (10px), fields and option tabs (8px), piece bodies (6px) and images inside them (3px). Chits, pills, the cart count, pagination and the d20 are fully round (999px / 50%).

Sockets are framed by `rim-640.webp`, a crushed die-cut wall crop, applied as a `border-image` 9-slice (slice 72, 50px image width over a 14px border, edges rounded so the tab nicks repeat instead of smearing). The wide slice carries the photograph's own floor shadow, which fades into the `floor-996.webp` padding box at 470px. Dividers inside manifests are 2px dashed kerf lines, like a fold or perforation. Section heads sit under a solid 2px Press Black rule.

## Components

### Buttons
Tactile, printed and slightly thick.
- **Shape:** Rounded die-cut (10px), minimum height 48px (44px in pieces, 56px for the main product and kit purchase).
- **Primary:** Cream text on teal ink printed over board, 12px × 22px padding, 800 weight at 16px, with a 2px deep-teal board edge. Hover deepens the ink to 94% deep teal. Active presses down 2px and the edge disappears.
- **Mustard:** Tab-ink text on mustard ink with an amber edge. Used for "Build the kit" in the Contents manifest.
- **Secondary:** Transparent with a 2px inset teal ring. Hover adds an 8% teal wash. Used for "View cart" and the compact Notify.
- **Disabled:** Spent board fill with spent text, no edge, not faded.
- **Text button:** Press Black, 700 weight, with a mustard 2px underline that turns black on hover.

### Chips
- **Category chits:** Pill-shaped (999px), light ink over board with a 2px Press Black inset ring, 800 weight at 15px. Hover pops them up 2px with the pop ease. The current chit inverts to teal ink with cream text.
- **Order status:** Mustard-ink pill with tab ink, capitalised.

### Cards / Containers
- **Pieces** (the product card) are a notched mustard tab stacked over a rim-framed socket. Tab: name (title) and price (price, Press Black) on the first row, meta under the name, then stock and cart action. The name link is stretched over the whole tab, so the entire printed tab opens the product (the ink deepens and the name underlines on hover); the cart, Notify and kit controls sit above it. Socket: the piece body is a 6px-rounded board plate, 7px padded, holding the photo.
- **Size variants:** `hero` (1.75 photo ratio, larger name and price, may use a feature plate photo), `wide` (1.9 ratio, socket fills a 240px minimum), `narrow` (price drops under the name, actions wrap), and `standard`.
- **Panels** (Contents, filters, specifications, summaries, account details) use light ink over board, a kerf inset ring, the notch clip and 18–22px padding. Rows are divided by 2px dashed kerf.
- **Wells** (cart lines, drawer well, kit table, gallery) use the hole floor inside the rim. Empty-state wells (`empty-products`, `cart-empty`) are 16–18px rounded hole-floor blocks with an inset shadow and cream text.

### Inputs / Fields
- **Style:** Light board fill, 2px solid Press Black border, 8px radius, 46px minimum height (50px in checkout and account), 16px text, tomato caret.
- **Focus:** A 3px solid teal outline offset 3px. The header search uses a mustard focus-within outline instead.
- **Error:** The border turns tomato. The message below is tomato ink at 14px, 700 weight.
- **Quantity control:** A 10px-rounded light-board bar with a teal inset ring and 46px minus/plus buttons on either side of a centred 56px number field.

### Navigation
- **Header:** Sticky and printed along the top of the sheet, on the same veiled board with a kerf bottom rule. A 28px mustard-ink demo notice runs above it. Order: Press Black uppercase condensed wordmark, "Catalog" link, search field (on every page, including the catalogue, where a search keeps the current filters), then Sign in / Account / Orders and the "Your box" cart (box glyph, label, teal count pill). The current link gets a 3px mustard underline offset 8px, and hover gets the same in tomato. The count pill bumps (scale 1.35, -6° rotation, tomato flash, 520ms pop ease) when a piece is added.
- **Mobile (≤1023px):** Wordmark, cart and a menu toggle. The menu holds the search plus a submit button, and 50px-tall links between dashed kerf rules, each with a trailing arrow.
- **Footer:** A teal-ink band over board with a cream wordmark and links, mustard hover underlines and a mustard focus outline.

### Option Tabs
Variant choice printed as tabs (radio inputs inside labels). On pieces, tabs hide behind the socket's right edge and slide out (opacity plus an 18px translateX, staggered 40ms) when the piece is hovered or focused. On touch devices (`hover: none` or `pointer: coarse`) they sit statically below the photo as wrapping rounded tabs. The selected tab is mustard ink, unavailable tabs are spent ink with "· Out of stock", and focus outlines the whole label in teal. Sold-out options stay selectable. On the product page, `variant-option` tabs use the same grammar with a Press Black inset ring, and the selected one lifts 3px with a -1° rotation.

### Sold-Out Piece
The tab switches to spent ink and the stock line reads "Out of stock" in a deeper tomato (#5e1a0a) that holds 4.5:1 on spent ink. The piece body drops its board plate and contact shadow, so the socket reads as an empty punched hole. The photo sits inside at 38% opacity with grayscale(.8) sepia(.25) and multiply blending. The cart action becomes Notify: a compact secondary button when restock is available, otherwise a disabled spent button.

### Contents Manifest
The back-of-box panel for the Game Night Kit. It has a large condensed "Contents" head with the kit name under it, then a list of 74px thumbnails, each with "qty × name" and the default variant (or "Currently unavailable"). A dashed-kerf "Together" total follows, with a note in place of the total when a slot is unavailable, then a full-width mustard "Build the kit" button. It reflows to a horizontal band at 1280px and stacks at 1023px.

### Roll for a Pick
A 112px round tomato-ink d20 token, ringed by the board and kerf, with a 30%-opacity d20 line glyph and a large tabular face number. Hover tilts it (-4px, -8°). Clicking hops and spins it (900ms) while the face cycles. It then settles on a random in-stock, non-kit product and announces "You rolled N: name price" in a live region. With reduced motion it settles at once.

### Your Box Drawer
A native `<dialog>` opened modally from the right (440px max, slides in over 380ms) with a warm 45% backdrop. Clicking the backdrop or pressing Escape closes it. The header shows "Your box" and the piece count. The body is a rim-framed hole-floor well holding notched board lines (64px image, name link, variant · qty × unit price, Remove text button, line total) that seat in with a staggered drop-and-rotate. Its contents come from the server through the optional `miniCart` Inertia prop, reloaded when the drawer opens, after an add and after a remove. The foot holds the subtotal, the demo checkout note and the actions: primary Checkout or "Sign in to check out" listed first, with secondary View cart.

### Kit Builder
A rim-framed kit table on a 2:1 grid. The first slot spans two rows. Each slot shows a seated board piece with a mustard slot label (name, variant, price) printed as a tab under the piece, never over the photograph. Empty slots ghost to 30% with grayscale, and seating a choice replays the seat-in pop. Beside it, a notched kit manifest holds the kit option tabs (`kit-tab`: light ink and Press Black ring, mustard when selected, spent when unavailable), a dashed-kerf total and a 56px primary purchase button.

### Motion
`--ease` (cubic-bezier(.16, 1, .3, 1)) handles settles, slides, fades and view transitions. `--ease-pop` (cubic-bezier(.34, 1.28, .64, 1)) handles physical overshoot: piece lift (420ms), option tabs (380ms), chits, thumbnails, the cart-count bump and seat-in. The card photo shares a `view-transition-name` (`product-{id}`) with the first product gallery image, so it morphs in 420ms. The root crossfades in 260ms. Under `prefers-reduced-motion`, all animations and transitions collapse to 0.01ms, piece lift and zoom are removed, view-transition animations are disabled and the d20 settles without rolling.

## Do's and Don'ts

### Do:
- **Do** print every coloured surface as an ink layer over `board-1024.webp` at 512px (`--teal-ink`, `--mustard-ink`, `--light-ink`, `--spent-ink`), so the fibre shows through.
- **Do** frame anything that holds pieces in the `rim-640.webp` 9-slice (`--rim`) over `--hole-floor`.
- **Do** clip printed panels and tabs with the 16px `--notch`, and keep pressed controls on the rounded die-cut radii (10px buttons, 8px fields and tabs).
- **Do** show prices in EUR with two decimals and tabular numerals, never prefixed with "From".
- **Do** show a sold-out product as an empty punched hole with the ghosted photo, keep sold-out options selectable, and replace the cart action with Notify.
- **Do** keep the mustard demo notice ("Demo store · Fictional products & prices") above the header on every page.
- **Do** use `--ease-pop` only for physical pops and seats and `--ease` for everything else, and honour reduced motion.
- **Do** keep text on board at 4.5:1 or better: Press Black, ink, soft ink, or tomato ink for small text. Never teal text on the board.

### Don't:
- **Don't** fill panels, tabs or buttons with flat opaque colour that hides the board.
- **Don't** give resting pieces a lift shadow. Lift is a hover, focus or seated state.
- **Don't** use tomato for primary actions or small text on board. Use tomato ink (#7a2410) for text-sized alerts.
- **Don't** condense body copy. Width below 100% is for display, heads, wordmark, piece names and prices only.
- **Don't** lay products out as a row of equal cards on the homepage. The sheet mixes hero, wide, narrow and standard pieces with the Contents manifest.
- **Don't** add small uppercase labels above headings. Headings stand alone on the board.
