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

- **Clay red** (`store-accent`): primary buttons, product-preview arrows, text actions, keyboard focus, caret, and text selection.
- **Deep clay** (`store-accent-hover`): the hover response for filled buttons and circular preview arrows.

### Neutral

- **Mineral paper** (`store-paper`): page ground and search-field surface.
- **Charcoal** (`store-ink`): headings, product names, navigation, and interface icons.
- **Muted stone** (`store-muted`): supporting copy, image failure text, and explanatory notices.
- **Stone line** (`store-line`): field boundaries, mobile navigation dividers, preview separators, and footer separation.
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
- **Body:** feature description baseline. Hero copy uses its own observed fluid size (`clamp(15px, 1.2vw, 18px)`) and leading (1.55); stacked feature copy is 16px. Product-preview descriptions use looser leading (1.65) and a maximum measure (65ch).
- **Label:** primary and secondary button lettering, in sentence case.
- **Navigation:** quiet links, small text actions, and related interface text.
- **Wordmark:** semibold uppercase identity. It reduces to 16px with `.13em` tracking below the desktop navigation breakpoint, then 13px with `.14em` tracking at 460px and below.

Prices use tabular numerals. Supporting text is smaller than product labels; demo disclosure remains normal readable copy rather than a decorative eyebrow.

## Layout

Shared content uses a centered container capped at 1680px, with the fluid gutter token. At 1023px and below, gutters become 24px. Reused spacing values in frontmatter describe observed gaps and padding; the implementation does not enforce a single mathematical spacing scale.

The current product grid uses four equal columns with a 24px gap, narrowing to an 18px gap at 1100px and below. At 1023px and below it becomes two columns with 28px row and 16px column gaps. Product photographs change from a 1.2 aspect ratio to square. These are extracted catalogue-display patterns, not a prescribed composition for every page.

Wide photographic features position copy in the photograph's open space on desktop. At 1023px and below, copy occupies a mineral panel before the image; the photograph crops toward the right. Small-screen image height settles at 210px. Navigation changes from inline desktop links to an explicit menu control and divided vertical links at the same breakpoint.

Product previews are inline, separated by a stone rule, with a compact image and description beside a close control. Their layout reduces from three columns to two below the desktop breakpoint, then stacks at 460px and below. Footer groups likewise stack and wrap. Text/image order and readable names are preserved across layouts.

## Elevation & Depth

The interface uses no box shadows. Light tonal differences, thin boundaries, and spacing establish UI separation. Perspective, sunlight, and texture inside the photographs supply the substantial depth. Product cards remain flat at rest and on hover.

### Named Rules

**The Object Depth Rule.** Let material photographs carry depth; keep surrounding controls and product cards flat.

## Shapes

Controls, fields, photographs, and content panels have square corners. The deliberate exception is the circular product-preview arrow. Thin neutral borders describe secondary controls and separation without enclosing every content block.

Interface icons are original inline SVG geometry with rounded stroke ends and joins (1.5 stroke width in a 24-unit viewBox). Default icons are 22px; product arrows use 18px icons, reducing to 15px on stacked layouts. Icon-only controls retain a minimum 44px target even when the glyph is smaller. The product arrow is decorative within the full clickable product card, rather than its own smaller hit target.

## Components

### Buttons

Direct, rectangular actions with enough room for an arrow.

- **Primary:** clay fill, white text, square corners, minimum height (48px), and the frontmatter padding. An inline arrow shares the text color.
- **Secondary:** transparent fill, charcoal text, and a stone-line border (1px). Hover uses the mineral surface.
- **Hover / Focus:** filled actions deepen their clay color. Background and color transition over 180ms using the shared easing. Keyboard focus uses a clay outline (2px) offset outside the control (5px).
- **Icon-only:** transparent, square control with minimum width and height (44px), compact padding, and mineral-surface hover over 160ms.
- **Text action:** clay text, no enclosing border, minimum height (44px), and an underline on hover with a 5px offset.
- **Disabled:** the shared button rule lowers opacity to .5 and uses a not-allowed cursor. No disabled commerce workflow is implemented.

### Cards / Containers

Physical objects first, with labels directly underneath.

- **Corner Style:** square rectangular photography; no rounded card shell.
- **Background:** transparent card; mineral surface behind image loading/failure content.
- **Shadow Strategy:** none; follow the Object Depth Rule.
- **Border:** no card enclosure.
- **Internal Padding:** no outer card padding. Metadata begins below the image (14px on desktop; 12px on stacked layouts).
- **States:** the entire product image/name/price/arrow region is one button with an accessible preview label and expanded state. Hover gently enlarges only the photo (`scale(1.035)`) over 500ms and deepens the circular arrow's clay fill. Opening a product reveals an inline preview, with focus moved into it and returned to its opener on close.

### Inputs / Fields

A plain, labelled search field on the paper ground.

- **Style:** stone-line border (1px), square corners, horizontal inset (14px), and an inline search SVG. The input has vertical padding (14px), charcoal text, muted placeholder text, and a clay caret.
- **Focus:** a focus-within clay outline (2px) with a 3px offset surrounds the whole field; the internal input does not draw a second ring.
- **Feedback:** search-result counts appear as status text; an empty result has a plain heading, explanation, and secondary recovery button. Validation-error styling is not implemented.

### Navigation

The live-text wordmark anchors a quiet inline navigation row with a search control. Links turn clay red on hover over 160ms. The responsive menu uses 48px-high link rows, stone dividers, and right-aligned SVG arrows. Search and menu controls expose their open state; Escape closes them, and search manages input/opener focus. The footer repeats small links and an SVG back-to-top action without a second visual navigation language.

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

Extraction sources: `resources/css/app.css`, `resources/js/components/storefront/`, `resources/js/pages/Welcome.vue`, `vite.config.js`, and `resources/views/app.blade.php`. Confirmed against the settled desktop and mobile captures and the SHIP finish review in `.impeccable/review/homepage/`. Unimplemented commerce, validation, chips, dialogs, and admin patterns are intentionally not specified. No reviewed visual defect is canonized; disclosed synthetic dice limitations remain asset limitations, not system rules.
