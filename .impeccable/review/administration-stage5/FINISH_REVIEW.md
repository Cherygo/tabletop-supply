# Administration and product-card hover

Reviewed 16 October 2026. Independent visual review disposition: **ship**.
No material fixes required for this visual scope.

The initial review requested complete-page captures because ordinary viewport
shots clipped lower form actions, pagination and order totals. The replacement
captures show complete pages from the top. T3 exposes viewport screenshots, so
complete-page evidence uses extended heights at the same 1280px desktop and 390px
mobile widths. Normal 1280 × 800 and 390 × 844 behavior was checked separately.
Extended-height captures do not establish ordinary phone viewport behavior.

## Persistence

The native Filament Operate direction and independent frontend are recorded in
`.impeccable/surfaces/admin.md` and `DESIGN.md`. The approved hover exception is
recorded in the design sidecar. The reviewer edited no source files.

## Fidelity

| Element | Evidence |
| --- | --- |
| Desktop administration | Resource navigation, searchable table, readable columns and pagination. |
| Mobile product editor | Labels, specifications, switches and Save/Cancel controls fit the width. |
| Fulfilled order | Saved address, items, fulfilled status and complete EUR totals remain legible. |
| Storefront | Photography, hero → products → banner rhythm and footer preserved. |
| Card hover | Soft shadow preserves the border; fine-pointer condition and reduced-motion override retained. |

## Ceiling

Meets the intended native Filament Operate standard. No additional custom visual
identity is needed for administration.

## Material fixes

None required. The detector recorded 40 advisory palette/type documentation
findings and no nonadvisory findings. Existing drift remains outside this scope.

## Keep

Preserve native controls, independent admin assets, explicit action labels,
read-only order presentation, restrained hover, and the Studio Supply composition.

Functional checks, test counts and capture limitations are in `VERIFICATION.json`.
