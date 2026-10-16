# Checkout stage 4 verification

Final local checks, 16 October 2026:

- `composer test`: 80 tests, 763 assertions passed on PostgreSQL 16.
- `vendor/bin/pint --test --cache-file=/tmp/tabletop-pint-checkout-final-20261016b.cache`: passed with a fresh cache.
- `npm run build`: passed; assets remain generated/ignored.
- `git diff --check`: passed before commit.
- Native preview verified checkout approval, decline, checkbox validation, order history/receipt/cancellation, card options navigation, and a single-variant direct add. The direct-add temporary fixture was removed and its stock remained unchanged.
- Full-page captures include desktop 1440, user 1280, mobile 390, and narrow 320 layouts. See `evidence.json` for screenshot-tool normalization and state coverage.
- Impeccable detector ran once; advisory pre-existing palette/type documentation drift only. Its scoped findings were passed to the independent reviewer.
- Independent design finish review: `ship` (see `FINISH_REVIEW.md`). No new visual-world or comp obligations for this Operate extension.

New behavior tests cover current server quotes and forged totals, stale quotes,
address/region/demo validation, all-or-nothing stock changes, declined purchases,
owned immutable order snapshots/history, idempotent replay, unique customer keys,
cancellation/valid transitions, and database constraints. Separate committed
PostgreSQL connections prove last-unit competition, simultaneous retry and
simultaneous cancellation behavior. An additional catalogue test covers direct
cart action eligibility; order history pagination excludes foreign orders.

The initial catalogue action test fixture duplicated the name Standard within one
product, violating the existing product/variant-name uniqueness constraint. It was
fixed by naming the additional fixtures Archived and Large; affected and complete
suites then passed. This was a local verification failure, before the stage commit.

The earlier CI repair is commit `574ce44993b95c2d3f9693416a81e2db760a376d`,
verified by successful GitHub Actions run `38616778280`. That earlier backend
formatting failure was a missing space in CartMergeTest's
`assertDatabaseHas('cart_items', [...])` call. AGENTS.md now requires waiting on
CI for every exact pushed SHA and notifying/fixing failures before handoff.

The checkout commit's final CI result is reported in the delivery response; it
cannot be included in its own immutable commit without creating a new CI revision.
