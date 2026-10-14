---
name: Tabletop Supply — Studio Supply
description: A light, material-led storefront for considered tabletop accessories.
colors:
  store-accent: "#a63f2c"
  store-accent-hover: "#863222"
  store-paper: "#f7f7f3"
  store-ink: "#242725"
  store-muted: "#5a5d58"
  store-line: "#d5d6cf"
  store-surface: "#ecece5"
  object-copy: "#363b35"
  action-text: "#fff"
typography:
  display:
    fontFamily: "Albert Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(44px, 4.4vw, 72px)"
    fontWeight: 500
    lineHeight: 1.04
    letterSpacing: "-.035em"
  headline:
    fontFamily: "Albert Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(33px, 3.2vw, 51px)"
    fontWeight: 500
    lineHeight: 1.08
    letterSpacing: "-.03em"
  section-title:
    fontFamily: "Albert Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(21px, 1.8vw, 28px)"
    fontWeight: 500
    lineHeight: 1.2
    letterSpacing: "-.025em"
  title:
    fontFamily: "Albert Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "16px"
    fontWeight: 500
    lineHeight: 1.3
  body:
    fontFamily: "Albert Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "15px"
    fontWeight: 400
    lineHeight: 1.6
  label:
    fontFamily: "Albert Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "15px"
    fontWeight: 500
    lineHeight: "22px"
  navigation:
    fontFamily: "Albert Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "14px"
    fontWeight: 400
  wordmark:
    fontFamily: "Albert Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "19px"
    fontWeight: 600
    lineHeight: 1.3
    letterSpacing: ".16em"
rounded:
  rectangle: "0px"
  circle: "50%"
spacing:
  compact: "8px"
  inline: "12px"
  small: "16px"
  medium: "20px"
  standard: "24px"
  generous: "28px"
  section: "32px"
  wide: "36px"
  gutter: "clamp(24px, 5.35vw, 88px)"
components:
  button-primary:
    backgroundColor: "{colors.store-accent}"
    textColor: "{colors.action-text}"
    typography: "{typography.label}"
    rounded: "{rounded.rectangle}"
    padding: "13px 21px"
  button-primary-hover:
    backgroundColor: "{colors.store-accent-hover}"
  button-secondary:
    backgroundColor: "transparent"
    textColor: "{colors.store-ink}"
    typography: "{typography.label}"
    rounded: "{rounded.rectangle}"
    padding: "13px 21px"
  button-secondary-hover:
    backgroundColor: "{colors.store-surface}"
  icon-button:
    backgroundColor: "transparent"
    textColor: "{colors.store-ink}"
    rounded: "{rounded.rectangle}"
    padding: "10px"
  text-button:
    backgroundColor: "transparent"
    textColor: "{colors.store-accent}"
    typography: "{typography.navigation}"
    padding: "12px 0"
  search-field:
    backgroundColor: "{colors.store-paper}"
    textColor: "{colors.store-ink}"
    rounded: "{rounded.rectangle}"
    padding: "0 14px"
  navigation:
    textColor: "{colors.store-ink}"
    typography: "{typography.navigation}"
  product-card:
    backgroundColor: "transparent"
    textColor: "{colors.store-ink}"
    rounded: "{rounded.rectangle}"
    padding: "0"
  product-arrow:
    backgroundColor: "{colors.store-accent}"
    textColor: "{colors.action-text}"
    rounded: "{rounded.circle}"
    size: "36px"
---

# Design System: Tabletop Supply — Studio Supply

## Overview

**Creative North Star: "Studio Supply"**

Studio Supply treats tabletop accessories as considered physical objects. Light mineral surfaces, charcoal sans typography, and restrained clay-red actions give material photography room to carry the identity. Walnut, ivory, felt, and slate textures belong to the objects rather than decorative interface surfaces.

The interface is quiet and spacious, with clear labels and ordinary controls. Photography supplies richness; the surrounding system supplies orientation. Fictional products, imagery, and prices remain visibly identified as demo content. This document captures the implemented shared storefront; individual page compositions belong in their surface briefs.

**Key Characteristics:**

- Light mineral ground with charcoal text and one clay-red action family.
- One locally served sans family with restrained weights and distinct type roles.
- Rectangular photography, flat controls, and borderless product cards.
- Material depth in images; deliberate, limited interaction motion.
- Visible keyboard focus and explicit demo disclosure.

## Colors

The palette is warm and quiet, leaving the photographs' walnut, ivory, and slate tones as content rather than additional interface accents. Frontmatter values are normative and retain the source CSS names where named properties exist.

### Primary

- **Clay red** (`store-accent`): primary buttons, product-link arrows, selected controls, text actions, keyboard focus, caret, and text selection.
- **Deep clay** (`store-accent-hover`): the hover response for filled buttons and circular product-link arrows.

### Neutral

- **Mineral paper** (`store-paper`): page ground and search-field surface.
- **Charcoal** (`store-ink`): headings, product names, navigation, and interface icons.
- **Muted stone** (`store-muted`): supporting copy, image failure text, and explanatory notices.
- **Stone line** (`store-line`): field boundaries, mobile navigation dividers, variant and specification rows, and footer separation.
- **Mineral surface** (`store-surface`): image fallback ground, icon/secondary-button hover, and mobile feature-copy panels.
- **Object copy** (`object-copy`): descriptive paragraphs beside material photography.
- **White action text** (`action-text`): text and SVG strokes on filled clay controls.

### Named Rules

**The Clay Action Rule.** Use clay red for actions and visible interaction states; let the neutral field and photography occupy the larger surfaces.

## Typography

**Display Font:** Albert Sans, with ui-sans-serif, system-ui, sans-serif fallback.

**Body Font:** The same Albert Sans stack. The build serves font files locally through Laravel Vite; configured weights are regular, medium, and semibold (400, 500, 600).

**Character:** Open, contemporary sans lettering keeps the shop approachable. Medium-weight headings use tight tracking and compact leading; body copy stays looser. The uppercase, tracked wordmark is an identity treatment, not a general label style.

### Hierarchy

- **Display:** large feature heading; balanced wrapping. The desktop token narrows at the intermediate breakpoint, becomes fluid for stacked layouts, and settles to a fixed small-screen size (44px).
- **Headline:** secondary photographic feature heading; below the main display role. Stacked layouts use a separate responsive range (`clamp(36px, 7vw, 48px)`).
- **Section title:** medium-weight section headings; stacked layouts use a fixed size (24px).
- **Title:** product names and kit-item names. Product labels step down on narrower screens (15px at 1100px and below; 14px at 1023px and below).
- **Body:** supporting descriptions and explanatory copy. The homepage's decorative description paragraphs and inline product-preview descriptions have been removed; product-page descriptions are specified with the product-information component below.
- **Label:** primary and secondary button lettering, in sentence case.
- **Navigation:** quiet links, small text actions, and related interface text.
- **Wordmark:** semibold uppercase identity. It reduces to 16px with `.13em` tracking below the desktop navigation breakpoint, then 13px with `.14em` tracking at 460px and below.

Prices use tabular numerals. Supporting text is smaller than product labels; demo disclosure remains normal readable copy rather than a decorative eyebrow.

## Layout

Shared content uses a centered container capped at 1680px, with the fluid gutter token. At 1023px and below, gutters become 24px. Reused spacing values in frontmatter describe observed gaps and padding; the implementation does not enforce a single mathematical spacing scale.

The homepage and related-product grids use four equal columns with a 24px gap, narrowing to an 18px gap at 1100px and below. At 1023px and below they become two columns with 28px row and 16px column gaps. Product-card photographs change from a 1.2 aspect ratio to square. These are reusable product-display patterns, not a prescribed composition for every page.

The catalogue pairs a 210px filter column with a three-column result grid, separated by 44px. Result cards use 32px row and 24px column gaps. At 1200px and below, filters narrow to 190px, the separating gap becomes 30px, and results use two columns. At 760px and below, filters move above the two-column grid: search spans the width, category and sort share a row, and minimum/maximum price share the next row. Pagination follows the results.

Dedicated product pages pair a square gallery with product information in a 1.15:1 column ratio and a 56px gap, reducing to 36px at 1200px and below. At 760px and below, the gallery precedes the information in one column. Breadcrumbs wrap above the pair; related products sit below it. Specifications use ruled label/value rows that allow text wrapping.

Wide photographic features position copy in the photograph's open space on desktop. At 1023px and below, copy occupies a mineral panel before the image; the photograph crops toward the right. Small-screen image height settles at 210px. Navigation changes from inline desktop links to an explicit menu control and divided vertical links at the same breakpoint.

Products open on dedicated pages. The homepage retains expandable kit contents as a list of individual product links; this list changes from a horizontal row to a vertical list at 1100px and below. Footer groups stack and wrap below the desktop navigation breakpoint. Text/image order and readable names are preserved across layouts.

## Elevation & Depth

The interface uses no box shadows. Light tonal differences, thin boundaries, and spacing establish UI separation. Perspective, sunlight, and texture inside the photographs supply the substantial depth. Product cards remain flat at rest and on hover.

### Named Rules

**The Object Depth Rule.** Let material photographs carry depth; keep surrounding controls and product cards flat.

## Shapes

Controls, fields, photographs, and content panels have square corners. The deliberate exception is the circular product-link arrow. Thin neutral borders describe secondary controls and separation without enclosing every content block.

Interface icons are original inline SVG geometry with rounded stroke ends and joins (1.5 stroke width in a 24-unit viewBox). Default icons are 22px; product arrows use 18px icons, reducing to 15px on stacked layouts. Icon-only controls retain a minimum 44px target even when the glyph is smaller. The product arrow is decorative within the full clickable product card, rather than its own smaller hit target.

## Components

### Buttons

Direct, rectangular actions with enough room for an arrow.

- **Primary:** clay fill, white text, square corners, minimum height (48px), and the frontmatter padding. An inline arrow shares the text color.
- **Secondary:** transparent fill, charcoal text, and a stone-line border (1px). Hover uses the mineral surface.
- **Hover / Focus:** filled actions deepen their clay color. Background and color transition over 180ms using the shared easing. Keyboard focus uses a clay outline (2px) offset outside the control (5px).
- **Icon-only:** transparent, square control with minimum width and height (44px), compact padding, and mineral-surface hover over 160ms.
- **Text action:** clay text, no enclosing border, minimum height (44px), and an underline on hover with a 5px offset.
- **Disabled:** the shared button rule lowers opacity to .5 and uses a not-allowed cursor. Filter submission and quantity controls use this state while requests run or quantity reaches a limit.

### Cards / Containers

Physical objects first, with labels directly underneath.

- **Corner Style:** square rectangular photography; no rounded card shell.
- **Background:** transparent card; mineral surface behind image loading/failure content.
- **Shadow Strategy:** none; follow the Object Depth Rule.
- **Border:** no card enclosure.
- **Internal Padding:** no outer card padding. Metadata begins below the image (14px on desktop; 12px on stacked layouts).
- **States:** the entire product image/name/price/arrow region is one link to the dedicated product page. Its accessible name includes the product name, price, “from” for products with multiple variants, and out-of-stock status when applicable. Stock text is also visible below the metadata. Hover gently enlarges only the photo (`scale(1.035)`) over 500ms and deepens the circular arrow's clay fill. The arrow is decorative within the link.

### Inputs / Fields

A plain, labelled search field and rectangular catalogue controls on the paper ground.

- **Style:** stone-line border (1px), square corners, horizontal inset (14px), and an inline search SVG. The input has vertical padding (14px), charcoal text, muted placeholder text, and a clay caret.
- **Focus:** a focus-within clay outline (2px) with a 3px offset surrounds the whole field; the internal input does not draw a second ring.
- **Catalogue controls:** search, category, starting-price limits, and sort use visible labels, stone-line borders, square corners, and minimum 44px heights. Native selects remain ordinary controls. The price limits share a borderless fieldset with a visible legend.
- **Feedback:** validation uses clay error text and invalid-field borders. Submitting filters focuses the result count on success or the first invalid field on failure. While applying filters, the button reads “Applying…” and disables; the result region exposes its busy state and dims. Filters are submitted to the server and preserved in the URL.

### Pagination and Recovery

Pagination uses ordinary links with 44px minimum targets. The current page has a clay fill, white text, and a current-page accessibility state; unavailable previous/next positions are muted text. Page links retain the active filter and sort query. Empty results have a plain heading, explanation, and secondary “Clear filters” action. Missing product URLs show a quiet page-not-found heading and a primary link back to the catalogue.

### Product Gallery and Information

The square main photograph is followed by thumbnail buttons when more than one image exists. Thumbnails are 80px wide on desktop and 68px at 760px and below; the current image has a clay border and a pressed state. Buttons have descriptive image-position names. Gallery selection changes the photograph without navigating away.

Product information places the name, selected EUR price, and description before the variant controls. The price uses tabular numerals and a polite live region. Description text has loose leading (1.7) and a maximum measure (65ch). SKU text and ruled specification/selected-option rows follow availability and quantity.

### Variants, Stock, and Quantity

Variants are native radio choices in bordered rows with a minimum height (56px). Each row displays its name and EUR price; out-of-stock choices remain selectable for inspection and carry explicit stock text. Selected rows use a clay border and mineral fill, with a clay radio accent. Selecting a variant updates the URL and obtains its price, SKU, options, and stock from the server. During the request, the fieldset disables and status text reads “Updating selection…”.

Availability appears as readable status text with the available count or “Out of stock”. Quantity is a bordered group with labelled numeric input and 44px decrease/increase buttons. It appears only for an in-stock variant, clamps to one through the displayed stock count, and resets to one on variant changes. This is local selection only; carts and purchasing remain future work.

### Navigation

The live-text wordmark anchors a quiet inline navigation row with real catalogue and homepage-kit links. Links turn clay red on hover over 160ms. The responsive menu uses 48px-high link rows, stone dividers, and right-aligned SVG arrows. Search and menu controls expose their open state; Escape closes them, and search manages input/opener focus. Header search submits to the catalogue and is omitted on the catalogue page, where the filter form already supplies it. Breadcrumbs link back to all accessories and the product's category. The footer repeats small links and an SVG back-to-top action without a second visual navigation language. The short top demo notice is the retained disclosure; decorative taglines, the footer disclaimer paragraph, and the banner price have been removed.

### Expandable Kit Contents

The homepage kit action exposes its expanded state and controls a labelled contents section. Opening focuses the section; closing or pressing Escape returns focus to the action. Each list item has a small photograph, product name, illustrative price, and link to its dedicated page. The banner carries no price; this discovery component does not add a kit to a cart.

### Material Photography

Use the implemented responsive image pattern: defined dimensions, `srcset`, object-fit cover, descriptive alt text, and a readable “Image unavailable” fallback. Hero imagery is prioritized; the second feature is lazy loaded. Shipping WebP widths are 768/1536 for wide scenes and 480/960 for individual objects. Keep source and derivative provenance as recorded in `docs/ASSETS.md`; photography is illustrative demo content.

### Named Rules

**The Inspection Motion Rule.** Motion supports state changes and product-photo inspection; reduced motion removes the photo scale and smooth scrolling, with transition durations reduced to .01ms. Do not add entrance animations to this system.

## Do's and Don'ts

### Do:

- **Do** use the clay action family for controls, focus, and interaction feedback.
- **Do** keep photographs rectangular and product metadata plainly readable beneath them.
- **Do** use the same locally served Albert Sans family for display, body, and interface text.
- **Do** preserve visible keyboard focus, accessible expanded states, and reduced-motion behavior.
- **Do** visibly identify fictional products, imagery, and illustrative prices as demo content.

### Don't:

- **Don't** add shadows or raised shells around the flat product cards.
- **Don't** spread the wordmark's uppercase tracking into ordinary headings and action labels.
- **Don't** replace material photography with decorative interface texture.
- **Don't** add entrance animations or retain product-photo scaling for reduced-motion users.
- **Don't** treat this homepage's sequence as a mandatory layout for every future surface.

Extraction sources: `resources/css/app.css`, `resources/js/components/storefront/`, `resources/js/pages/Welcome.vue`, `resources/js/pages/Catalogue.vue`, `resources/js/pages/Product.vue`, `resources/views/errors/404.blade.php`, `vite.config.js`, and `resources/views/app.blade.php`. The original visual system remains grounded in the homepage review; stage-2 behavior and responsive layouts were checked against the final captures and `VERIFICATION.json` in `.impeccable/review/catalogue-stage2/`. Carts, checkout, dialogs, and admin patterns remain unspecified. This extension preserves incumbent frontmatter tokens and sidecar color/type/ramp values; pre-existing detector omissions are reported in `DOCUMENTATION.md` in that review directory rather than silently repaired. Synthetic dice limitations remain asset limitations, not system rules.
