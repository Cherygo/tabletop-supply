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
  account-field:
    backgroundColor: "{colors.store-paper}"
    textColor: "{colors.store-ink}"
    rounded: "{rounded.rectangle}"
    padding: "10px 12px"
    height: "48px"
  cart-row:
    backgroundColor: "transparent"
    textColor: "{colors.store-ink}"
    rounded: "{rounded.rectangle}"
    padding: "24px 0"
  cart-summary:
    backgroundColor: "{colors.store-surface}"
    textColor: "{colors.store-ink}"
    rounded: "{rounded.rectangle}"
    padding: "24px"
  card-cart-action:
    backgroundColor: "transparent"
    textColor: "{colors.store-accent}"
    rounded: "{rounded.rectangle}"
    size: "44px"
  purchase-disabled:
    backgroundColor: "{colors.store-line}"
    textColor: "{colors.store-muted}"
    rounded: "{rounded.rectangle}"
  checkout-field:
    backgroundColor: "transparent"
    textColor: "{colors.store-ink}"
    rounded: "{rounded.rectangle}"
    padding: "10px 12px"
    height: "48px"
  checkout-summary:
    backgroundColor: "{colors.store-surface}"
    textColor: "{colors.store-ink}"
    rounded: "{rounded.rectangle}"
    padding: "28px"
  receipt-row:
    backgroundColor: "transparent"
    textColor: "{colors.store-ink}"
    rounded: "{rounded.rectangle}"
    padding: "24px 0"
---

# Design System: Tabletop Supply — Studio Supply

## Overview

**Creative North Star: "Studio Supply"**

Studio Supply treats tabletop accessories as considered physical objects. Light mineral surfaces, charcoal sans typography, and restrained clay-red actions give material photography room to carry the identity. Walnut, ivory, felt, and slate textures belong to the objects rather than decorative interface surfaces.

The interface is quiet and spacious, with clear labels and ordinary controls. Photography supplies richness; the surrounding system supplies orientation. Fictional products, imagery, and prices remain visibly identified as demo content. This document captures the implemented shared storefront; individual page compositions belong in their surface briefs.

**Key Characteristics:**

- Light mineral ground with charcoal text and one clay-red action family.
- One locally served sans family with restrained weights and distinct type roles.
- Rectangular photography, flat controls, and subtly outlined product cards.
- Material depth in images; deliberate, limited interaction motion.
- Visible keyboard focus and explicit demo disclosure.

## Colors

The palette is warm and quiet, leaving the photographs' walnut, ivory, and slate tones as content rather than additional interface accents. Frontmatter values are normative and retain the source CSS names where named properties exist.

### Primary

- **Clay red** (`store-accent`): primary buttons, product-name hover/focus underlines, selected controls, text actions, keyboard focus, caret, and text selection.
- **Deep clay** (`store-accent-hover`): the hover response for filled buttons.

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

Prices use tabular numerals and exactly two decimals throughout the storefront, cart, checkout, and order records. Display EUR with its symbol and no “From” prefix; catalogue cards show the selected variant price, initially the first active variant in admin order. Supporting text is smaller than product labels; demo disclosure remains normal readable copy rather than a decorative eyebrow.

## Layout

Shared content uses a centered container capped at 1680px, with the fluid gutter token. At 1023px and below, gutters become 24px. Reused spacing values in frontmatter describe observed gaps and padding; the implementation does not enforce a single mathematical spacing scale.

The homepage and related-product grids use four equal columns with a 24px gap, narrowing to an 18px gap at 1100px and below. At 1023px and below they become two columns with 28px row and 16px column gaps. Product-card photographs change from a 1.2 aspect ratio to square. These are reusable product-display patterns, not a prescribed composition for every page.

The catalogue pairs a 210px filter column with a three-column result grid, separated by 44px. Result cards use 32px row and 24px column gaps. At 1200px and below, filters narrow to 190px, the separating gap becomes 30px, and results use two columns. At 760px and below, filters move above the two-column grid: search spans the width, category and sort share a row, and minimum/maximum price share the next row. Pagination follows the results.

Dedicated product pages pair a square gallery with product information in a 1.15:1 column ratio and a 56px gap, reducing to 36px at 1200px and below. At 760px and below, the gallery precedes the information in one column. Breadcrumbs wrap above the pair; related products sit below it. Specifications use ruled label/value rows that allow text wrapping.

Wide photographic features position copy in the photograph's open space on desktop. At 1023px and below, copy occupies a mineral panel before the image; the photograph crops toward the right. Small-screen image height settles at 210px. Navigation changes from inline desktop links to an explicit menu control and divided vertical links at the same breakpoint.

Products open on dedicated pages. The homepage kit banner opens the dedicated configurable kit page; component photographs and links appear there. Footer groups stack and wrap below the desktop navigation breakpoint. Text/image order and readable names are preserved across layouts.

Account forms remain centered in a single readable column; cart and account pages use the shared container. Desktop cart rows pair a 120px square photograph with flexible information and a separate line total; the list sits beside a 300px summary with a 64px gap. The gap reduces to 32px at 1100px. At 1023px and below, the summary is 270px wide with a 24px gap, photographs become 88px, and line totals move beneath the information. At 760px and below, the summary follows the list, page headings reduce from 36px to 30px, form gaps tighten from 24px to 20px, and row names reduce from 18px to 16px. At 380px and below, row photographs become 72px, row gaps 14px, and quantity controls wrap with an 8px gap. These are observed account/cart adaptations within the incumbent world.

Checkout and receipts reuse the shared container with a flexible detail column beside a 380px summary and a 72px gap. At 1023px and below, the summary becomes 320px with a 32px gap; at 760px and below, it follows the details in one column with a 36px gap. Checkout details have a 600px maximum measure on wider screens. Contact and delivery fieldsets use a 36px separation; city/postal fields share two columns with a 20px gap, tightening to 14px on small screens. Summary padding steps from 28px to 24px to 20px at these breakpoints. Checkout/order headings reduce from 36px to 30px on small screens. Receipt rows use 88px photographs and 20px gaps; on small screens they use 64px photographs, 14px gaps, and move line totals below the item information. Order-history rows move from four columns to two at 760px and below, preserving number, date, status, total, and receipt link.

## Elevation & Depth

Product cards remain flat at rest. At the user’s request, fine-pointer hover adds a subtle `0 4px 12px rgb(36 39 37 / .08)` shadow over 160ms with the existing store easing. The fixed confirmation toast uses `0 8px 32px rgb(36 39 37 / .2)` to separate feedback from underlying content. Thin boundaries and spacing otherwise establish storefront separation; material photography supplies the substantial depth. Reduced motion retains the existing .01ms transition override.

### Named Rules

**The Object Depth Rule.** Let material photographs carry depth; keep surrounding controls and product cards flat.

## Shapes

Controls, fields, photographs, and content panels have square corners. Thin neutral borders describe secondary controls and separation without enclosing every content block.

Interface icons are original inline SVG geometry with rounded stroke ends and joins (1.5 stroke width in a 24-unit viewBox). Default icons are 22px. Icon-only controls retain a minimum 44px target even when the glyph is smaller. Product names retain the hover/focus inspection cue; a separate cart SVG identifies purchase actions on cards and the product page.

## Components

### Buttons

Direct, rectangular actions with room for a contextual SVG.

- **Primary:** clay fill, white text, square corners, minimum height (48px), and the frontmatter padding. Inline arrows identify navigation; cart SVGs identify product purchase actions and share the text color.
- **Secondary:** transparent fill, charcoal text, and a stone-line border (1px). Hover uses the mineral surface.
- **Hover / Focus:** filled actions deepen their clay color. Background and color transition over 180ms using the shared easing. Keyboard focus uses a clay outline (2px) offset outside the control (5px).
- **Icon-only:** transparent, square control with minimum width and height (44px), compact padding, and mineral-surface hover over 160ms.
- **Text action:** clay text, no enclosing border, minimum height (44px), and an underline on hover with a 5px offset.
- **Disabled:** the shared button rule lowers opacity to .5 and uses a not-allowed cursor. Filter submission and quantity controls use this state while requests run or quantity reaches a limit.
- **Purchase disabled:** available-product Add to cart disables during submission or variant updates with stone-line fill/border, muted text, full opacity, and a not-allowed cursor. Disabled checkout submission uses the same neutral treatment. Unavailable variants use the notification action instead.

### Cards / Containers

Physical objects first, with labels directly underneath.

- **Corner Style:** square rectangular photography; no rounded card shell.
- **Background:** transparent card; mineral surface behind image loading/failure content.
- **Shadow Strategy:** flat at rest; product cards use only the subtle fine-pointer hover shadow. The separate fixed confirmation toast uses the feedback shadow described above.
- **Border:** a subtle 1px stone-line outline encloses each card.
- **Internal Padding:** photographs meet the outer border. Metadata and purchase controls have 12px horizontal insets; controls leave 12px below them. Metadata begins below the image (14px on desktop; 12px on stacked layouts).
- **States:** the entire product image/name/price region is one link to the dedicated product page. Its accessible name includes the product name, two-decimal price, and out-of-stock status when applicable. Hover gently enlarges only the photo (`scale(1.035)`) over 500ms. Hover and keyboard focus turn the product name clay and draw a clay underline (1px thick, 5px offset); focus also retains the shared outline around the full link.
- **Purchase action:** a separate square cart-SVG target (44px) sits below the metadata beside a labelled option dropdown or “Add to cart” hint. Multiple active variants are selected on the card and its cart button adds the selection directly; a single available variant adds one item. Product links retain the chosen variant. The target uses clay text, a stone-line border, and mineral hover with a clay border. Processing disables direct addition; server failures appear as clay alerts beneath the actions.
- **Unavailable:** fade only the image to .45 opacity with .65 grayscale, keeping product text readable. Muted “Out of stock” text shares the price row. A selected unavailable variant replaces the cart target with compact “Notify”, or “Cancel alert” for an active request, with full accessible labels. Wholly unavailable products also default to their first variant, with Notify immediately available. The image/metadata link remains available for inspection; purchase controls align at the card bottom.

### Inputs / Fields

Plain, labelled fields and rectangular controls on the paper ground.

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

Variants are compact native radio choices with a 44px minimum target, arranged on one line when they fit and wrapping at narrow widths. Each choice displays its name and EUR price. Sold-out choices remain selectable, with muted stone text, mineral fill, a 2px grey border and screen-reader stock text; the visible availability status follows the choices. Selected unavailable choices retain the same grey border and use the checked radio to indicate selection; available selections retain the clay border and radio accent. Selecting a variant updates the URL and obtains its price, SKU, options, and stock from the server. During the request, the fieldset disables and status text reads “Updating selection…”.

Availability appears as readable status text with the available count or a semibold clay “Out of stock”. Quantity is a bordered group with labelled numeric input and 44px decrease/increase buttons. It appears only for an in-stock variant, clamps to one through the allowed quantity limit, and resets to one on variant changes. The upper limit is the smaller of 99 and current displayed stock. The quantity label and control align together on the left with a 16px gap. “Add to cart” uses a cart SVG for available selections; the header cart icon provides cart navigation. Unavailable variants replace it with “Notify when available”, which sends guests through sign-in. Active requests expose “Cancel notification”. Subscription success appears in a dismissible bottom-right live-status toast without shifting page content. While adding, the action reads “Adding…” and disables alongside variant and quantity controls. Quantity or variant failures appear in clay alert text below the action; successful additions reset quantity to one and announce confirmation in the shared status strip. Server validation determines the accepted quantity and current price; adding does not reserve stock.

### Navigation

The live-text wordmark anchors a quiet desktop header with three grid columns: equal flexible side columns and a central “Catalog” link. The link stays centered in the page regardless of the width of the right-hand account actions. At the mobile breakpoint the header returns to its compact flex layout and Catalog remains in the menu. The header stays at the top during scrolling, with an opaque paper background; anchor targets leave space below it, and the skip link remains above it when focused. The homepage-kit banner is no longer linked from the header or mobile menu. Links turn clay red on hover over 160ms. The responsive menu uses 48px-high link rows, stone dividers, and right-aligned SVG arrows. Search and menu controls expose their open state; Escape closes them, and search manages input/opener focus. Desktop header search remains on the homepage and product pages; it submits to the catalogue, where the filter form supplies search instead. Header “Sign in” becomes “Account” for an authenticated customer. A cart SVG and its tabular item count remain visible on every screen, with a count-bearing accessible name and a minimum 44px target. Desktop header actions appear in Cart / Orders / Account order; Orders appears only for signed-in customers. At 1023px and below, Orders and Account/Sign in move into the mobile menu and header search is hidden; Cart stays beside the menu control. The catalogue remains the search path on small screens. Breadcrumbs link back to all accessories and the product's category. The footer repeats small links and an SVG back-to-top action without a second visual navigation language. The short top demo notice is the retained disclosure; decorative taglines, the footer disclaimer paragraph, and the banner price have been removed.

### Account Forms and Details

Sign-in, registration, reset-link request, and new-password forms share a centered single column (maximum 460px), medium-weight heading, visible labels, and a full-width clay primary action. Fields reuse the catalogue's square paper-ground controls with a taller target (minimum 48px) and readable input text (16px). Name appears on registration; email appears on all forms; registration and new-password forms include password confirmation and a plain password requirement hint. Sign-in pairs a clay-accented “Remember me” checkbox with the reset path. Alternate sign-in/registration links and return/request-new-link paths are underlined clay text below the form.

Field failures use the shared clay text and invalid-field border, associate the message with its input, and focus the first invalid field after a response. Password fields clear after success or failure. While submitting, the primary action disables and reads “Please wait…”. Reset-token failures use a clay alert. Successful reset requests and other account/cart confirmations appear in the shared mineral status strip (14px text, 16px vertical padding, status role).

Account details show Name and Email in plain ruled label/value rows (maximum 640px), with wrapping email text. A clay “View your cart” link and bordered “Order history” and “Sign out” actions follow; sign-out disables and reads “Signing out…” while submitting. This surface shares the storefront header and footer rather than introducing a dashboard shell.

### Cart Rows and Summary

The cart heading pairs “Your cart” with a readable total item count. A populated cart uses a ruled list of square product photographs, linked product names where available, variant names, current EUR unit prices, labelled quantity inputs with automatic saving, clay “Remove” actions, and tabular line totals. Product names use the same clay underline cue on hover/focus as other inline product links. The server supplies current prices and quantities; these are cart values, not order snapshots.

Quantity accepts one through the smaller of 99 and available stock. The native quantity arrows save immediately; typed edits save on change or form submission. Unchanged and invalid values are not submitted. The input disables while either row request runs, with a polite “Updating…” / “Quantity updated.” status; remove reads “Removing…”. Rejected quantity edits retain the attempted value, show an associated clay alert, and focus that row's input. Stock changes and unavailable or inactive selections remain visible with an explicit issue. Lines with no available quantity show their retained quantity as text and keep Remove available; the layout never hides them as if removal had succeeded.

The mineral summary panel contains a plain “Summary” heading and ruled Subtotal row, followed by issue feedback when needed. Supporting text names €5.00 shipping within Bulgaria and explains that stock is checked when placing the demo order. A primary “Continue to checkout” action appears for account holders; guests see the sign-in explanation and “Sign in to checkout”. Carts with issues retain a disabled “Checkout unavailable” action. Everyone has “Continue shopping”. The cart shows its subtotal rather than a checkout grand total. The empty cart replaces rows and summary with a readable heading, brief explanation, and “Browse accessories” recovery action. Guest/account persistence and login/registration merging retain these same controls and visual states.

### Demo Checkout

The conventional single-page form continues the existing Studio Supply system. A clear demo disclosure states that no payment is taken, nothing is shipped, and fictional details should be used. The form contains Contact and Delivery address fieldsets; “Use example details” supplies a fictional identity and Sofia address. Country is the ordinary single-option Bulgaria select. There is no payment-choice section. The summary retains the explicit demo acknowledgement. After placement, purchased lines are cleared and encrypted browser history is invalidated so returning to the cart retrieves current server data.

Fields have visible labels (14px), square stone-line boundaries, transparent fill, charcoal text, 48px height, and 10px/12px insets. Clay invalid borders and associated error text identify problems. Native inputs and selects retain visible keyboard focus; fieldsets disable while placing the order. A clay-bordered “Review your checkout” alert provides recovery copy and a return-to-cart link for cart issues; failed submissions focus the first invalid field or the alert.

The mineral “Your order” panel shows square product thumbnails (56px), names, variants, quantities, line totals, and a ruled Subtotal / Shipping · Bulgaria / Total breakdown. A larger total (20px) is separated with a neutral rule. A labelled demo-acknowledgement checkbox precedes the full-width “Place demo order” action with its two-decimal EUR total; submission reads “Placing order…” and disables. “Edit cart” remains the recovery path. Declines and invalid details return actionable feedback within this same form.

### Order Receipts and History

Receipts show the order number, date, a neutral bordered status label, immutable item details, SKU/unit price/quantity/line totals, and the saved contact/delivery address. Their mineral summary repeats the saved subtotal, shipping, and total. Placed receipts reiterate the simulation; cancelled receipts state that stock was restored and the record remains.

Eligible receipts expose “Cancel demo order” as an inline text action. It opens a native modal dialog with an order-specific cancellation message, secondary “Keep order” action, and primary “Confirm cancellation” action. The dialog has a paper surface, stone border, 28px padding, and a dim charcoal backdrop; it stays within the viewport. Native modal behavior traps focus and makes the background inert. Initial focus goes to Keep order, Escape dismisses it, and dismissing restores focus to the opener. Submitting reads “Cancelling…” and disables the confirmation controls; failures use the existing clay alert treatment. “Continue shopping” follows the summary.

Order history uses ruled rows with an underlined order-number link, date, readable status, tabular total, and “View order” action. Its empty state uses a plain heading, brief guidance, and “Browse accessories”; longer histories reuse the established pagination treatment. No new dashboard chrome, palette, or motion language is introduced.

### Configurable Game Night Kit

The homepage hero action reads “View accessories”. The kit banner links to `/products/game-night-kit` without expanding homepage content. The kit page reuses the product gallery/information layout and existing kit photograph, followed by 88px component photographs and links. Three flat labelled selects choose eligible Aether dice, walnut tray, and lunar playmat variants. Each option names the variant and its EUR price; out-of-stock options are labelled and disabled. A live total sums component prices, and one cart action adds all selected items atomically as ordinary lines. Invalid selections leave the cart unchanged and show an actionable error.

Catalogue cards have a subtle 1px stone-line border with square corners and no resting shadow; fine-pointer hover adds the user-requested soft shadow. Photographs meet the top border; product metadata and purchase controls have 12px horizontal insets, with 12px space below the controls. Cards use labelled native variant selects, followed by an actual cart button. Multi-variant products initially select the first active variant in admin order (normally small/standard); the card's price and product link follow that selection and any subsequent change. Single-variant cards add directly. Kit cards expose one selector per component and preserve all choices in the destination URL. Controls sit outside the photograph/name link and disable during submission. Stock text shares the price row; purchase controls align at the bottom of each card. Sold-out imagery stays faded. Sold-out individual options remain selectable and show grey styling; their cart action becomes a compact Notify action with a full accessible label, or Cancel alert for an active request. On phones, standard card selectors occupy their own row and kit cards span the full grid width so component names and selections remain readable.

### Filament Administration

The `/admin` panel uses Filament 5’s compiled native component system, local Inter,
Heroicons and its generated clay-derived primary palette. Its rounded forms,
white/neutral surfaces, searchable tables, responsive sidebar, notifications and
confirmation dialogs remain independent of the Vue storefront’s square-cornered
Studio Supply components. Do not import storefront CSS into the panel.

Group navigation by Catalogue, Inventory and Orders. Use labelled EUR price fields,
signed stock adjustments with required reasons and visible field errors, upload
constraints beside the image control, and explicit eligible-option checkboxes for
kit components. Order details show saved snapshots and totals without edit fields;
confirmation dialogs guard fulfilment/cancellation. Refresh status and remove
completed transition actions immediately. On narrow screens the sidebar collapses,
forms stack, and wide tables scroll inside their container without page overflow.

### Coupons

Checkout adds a labelled coupon input with Apply and Remove in the existing quiet
summary. Errors appear beside the input, with a clear recovery action. A successful
application names the code and percentage; the totals show the negative discount
before shipping and the revised total. Receipt totals retain the saved code,
percentage and amount. The input's Enter key applies the code without placing an
order. Controls expose loading, disabled and validation states. Admin coupon forms
and read-only redemptions use native Filament conventions. No new color, font,
shadow or motion tokens are introduced.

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
- **Do** show EUR prices with exactly two decimals, keep purchase cart SVGs separate from product inspection links, and preserve explicit unavailable states.

### Don't:

- **Don't** add resting card shadows or raised shells; retain the requested subtle product-card hover shadow and the fixed confirmation toast's feedback shadow.
- **Don't** spread the wordmark's uppercase tracking into ordinary headings and action labels.
- **Don't** replace material photography with decorative interface texture.
- **Don't** add entrance animations or retain product-photo scaling for reduced-motion users.
- **Don't** treat this homepage's sequence as a mandatory layout for every future surface.
- **Don't** add a “From” prefix, omit the notification action for an unavailable variant, or collect real payment details in demo checkout.

Extraction sources: `resources/css/app.css`, `resources/js/components/storefront/`, `resources/js/pages/Welcome.vue`, `resources/js/pages/Catalogue.vue`, `resources/js/pages/Product.vue`, `resources/js/pages/auth/AuthForm.vue`, `resources/js/pages/Cart.vue`, `resources/js/pages/Account.vue`, `resources/js/pages/Checkout.vue`, `resources/js/pages/orders/`, `resources/js/utils/money.js`, `config/store.php`, `resources/views/errors/404.blade.php`, `vite.config.js`, and `resources/views/app.blade.php`. The original visual system remains grounded in the homepage review; stage-2 behavior and responsive layouts were checked against the final captures and `VERIFICATION.json` in `.impeccable/review/catalogue-stage2/`. Stage-3 account/cart behavior and responsive layouts are recorded against the final captures and `VERIFICATION.json` in `.impeccable/review/accounts-cart/`. Stage-4 checkout/order, price, cart-action, and unavailable patterns are derived from the shipped source and the ship verdict in `.impeccable/review/checkout-stage4/FINISH_REVIEW.md`, which records the 16 supplied captures; this documentation pass did not run a browser. Filament admin patterns are documented above. The later sold-out refinement follows the finished product/card/notification/toast source and all four inspected captures in `.impeccable/review/stock-refinement/`, with the ship verdict and capture context in `FINISH_REVIEW.md` and `VERIFICATION.md`. This extension preserves incumbent palette, fonts, spacing, typography, sidecar ramps, and image provenance. Pre-existing detector omissions and extraction limits remain reported in the review documentation rather than silently repaired. Synthetic dice limitations remain asset limitations, not system rules.
