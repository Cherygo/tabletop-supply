# Stage 7 local verification

Built all authorized background features together. No AWS resources, external
mailboxes, SSR process, extra API backend or shipping catalogue rasters were added.

## Functional checks

- The final PostgreSQL suite passed 166 tests / 1634 assertions, including strict
  CSV scalar validation, image size bounds and after-commit rollback coverage.
  Fresh-cache Pint, Composer validation and the production asset build passed.
- Chromium desktop 1280 × 800 and mobile 390 × 844 passed the complete browse,
  variant selection, guest-cart addition, registration/merge and checkout journey,
  including an empty cart afterward and restock subscribe/cancel.
- Real database-worker tests cover after-commit dispatch, rollback, missing-image
  failure plus Laravel queue retry, and competing mail claims on separate
  committed PostgreSQL connections. Normal duplicates send once; interrupted
  transport sends require review and do not claim exactly-once SMTP delivery.
- Native browser admin upload: CSV column mapping auto-selected all six columns.
  Real workers processed three rows, accepted two and reported one invalid row.
  The history page and notification bell showed completion; policy/download tests
  cover revoked access and escaped spreadsheet formulas.
- Native browser image upload created both WebP derivatives. A deliberately
  missing original produced visible failed state; after repair, the admin retry
  and worker produced ready state. Original images remain available.
- Actual SMTP through Mailpit captured an order confirmation and a one-time
  restock message. A deliberately refused SMTP connection produced uncertain
  state; the admin confirmation/retry then captured its message. All three
  verification deliveries ended sent. The injected image failure retains its
  failed-job audit entry even after a new admin retry succeeds.
- Native signed cancellation GET displayed confirmation without mutation, POST
  cancelled it, and the product page allowed a fresh subscription cycle.
- Read-only local HTTP checks returned 200 with 8 homepage queries, 9 catalog
  queries and 12 product queries. Measured elapsed times were 117/37/21 ms in one
  local run, not a load benchmark. New mail ledger relations are eager loaded.
- No horizontal page overflow on the inspected storefront/admin surfaces. Wide
  Filament tables scroll within their container; mobile recovery captures are
  deliberately scrolled to the action columns. Mobile PNGs are DPR 2 (780 × 1688
  physical pixels for a 390 × 844 CSS viewport).

## Visual evidence

All PNGs here are native T3 browser captures of the isolated test server.
Required pairs: product, unsubscribe, imports, images, mail, and mail-retry,
each `-desktop.png` and `-mobile.png`. Product captures focus the unavailable
purchase and notification region rather than the page top. Images show failed
and ready states together before recovery; mail shows uncertain and sent states.
The retry modal explicitly explains the potential duplicate before confirmation.

The one manual detector scan found 40 existing advisory design-documentation
findings and zero non-advisory findings. No new palette/font/system is introduced.
The inspection fix batch spaced the signed-cancellation form and compacted the
mail ledger so desktop recovery controls fit. No second detector scan was run.
The fresh reviewer requested neutral wording for missing delivery timestamps.
The corrected desktop/mobile mail captures show “Not recorded”; the reviewer
scored that sole material fix resolved and returned `ship` at that fix's scope.

## External boundary

SES sender/domain verification, sandbox permissions/recipients, DNS authentication
and real mailbox acceptance remain untested. Local log/SMTP capture requires no
external account. The release container/AWS deployment are later milestones.
