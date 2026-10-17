---
version: 1
slug: admin
primary_target: app/Providers/Filament/AdminPanelProvider.php
related_targets: [app/Filament]
---

# Administration
Mode: operate. Native Filament 5 controls, independent of the Vue storefront.

## Direction contract
THESIS: Make catalogue, inventory and fulfilment tasks explicit and auditable.
OWN-WORLD: Filament native neutral surfaces, local Inter, Heroicons, clay-derived actions.
STORY: Sign in as admin, find a resource, edit content or confirm a stock/order action.
FIRST VIEWPORT: Responsive sidebar beside a searchable resource table or labelled form.
FORM: Existing Filament component conventions; code-led implementation, no generated comp.
FINISH: unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance

Stock changes require signed quantity and reason. Order snapshots are read-only;
fulfil/cancel actions use confirmation dialogs and immediately refresh the status.
Customers cannot enter or invoke administrative operations. Product-card hover
is a separate narrow storefront change: preserve the border and add a soft shadow.

Gallery order is automatic: the image form exposes Product, Image description and
Image upload. Creation appends under the product lock, while editing retains the
current position. Helper text explains both states. The native Filament layout
and controls remain unchanged; desktop/mobile captures are recorded in
`.impeccable/review/automatic-gallery/`.
