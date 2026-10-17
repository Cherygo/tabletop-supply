# Verification

- 166 PostgreSQL PHPUnit tests / 1645 assertions passed. Ownership tests verify
  customer-scoped active subscription IDs and confirmation flash data.
- Four Chromium checks passed across desktop 1280×800 and mobile 390×844,
  covering shopping, checkout, product/card subscriptions, dismissal/cancellation,
  selectable sold-out card options and guest sign-in routing.
- Final asset build and fresh-cache Pint passed; browser checks are repeated in CI.
- Native T3 captures: home-wide.png (1913×900), home-mobile.png (390×844 DPR2),
  product-desktop.png (1280×800), product-mobile.png (390×844 DPR2).
  Home captures scroll to selected products, matching the user's reported region.
  Product mobile focuses information below the sticky header. The product captures
  show a real subscription through an isolated test user/server with array mail.
- Wide four-card action baselines match at 617.84px; mobile first-row control
  regions match. Both desktop product options share the same top at 425.81px.
  No page overflow in the inspected states. All saved captures were opened.
- One detector scan: 40 existing advisory findings, zero non-advisory findings.
  Existing palette/type sidecar drift remains outside this refinement.
- Mailtrap instructions use the installed SMTP transport and official sandbox
  documentation. No credentials were supplied or changed; external Mailtrap
  acceptance is unverified. Local .env mail settings remain unchanged.
