# Tabletop Supply — agent instructions

## Product and purpose

Build a personal ecommerce demo for tabletop and gaming accessories: dice sets,
trays, playmats, sleeves, deck boxes, tokens, and organizers. “Tabletop Supply” is
a working name. The user selected this theme in T3 thread
`5dc58bc5-325a-483c-8532-664bd656a631`.

The primary learning goals are DevOps, AWS, CI/CD, containers, background jobs,
observability, and recovery. All purchases are simulated; use fictional customer
data and clearly label demo checkout. Read `PROJECT_PLAN.md` for the detailed
product roadmap, `docs/ARCHITECTURE.md` for stack decisions, and `README.md` for
the actual setup. The plan describes future work, not implemented features.

## Current foundation and intended stack

- Laravel 13, PHP 8.4+, Composer 2, PostgreSQL 16, PHPUnit, and Laravel Pint.
- Vite and Tailwind CSS; Node 24 LTS is the recommended build runtime.
- Vue 3 and Inertia 3 are installed for the storefront. The homepage renders
  `resources/js/pages/Welcome.vue`, implementing the responsive Punchboard
  homepage with reusable components in `resources/js/components/storefront`.
  `resources/views/app.blade.php` is the Inertia document shell. `/catalog`
  is the database-backed catalogue and `/products/{slug}` is a
  dedicated product page. Six categories, 12 individual products plus a configurable
  Game Night Kit, 23 SKU variants,
  and 14 product images are seeded in PostgreSQL; prices use EUR minor units.
  URL-based search/filter/sort, pagination, galleries, stock, and variant selection
  and card dropdown quick-add are implemented. The kit uses explicitly eligible
  component variants and atomic additions as ordinary cart lines. Session authentication, password reset, account navigation,
  PostgreSQL guest/account carts, and login/registration merging are implemented.
  Guest cart identifiers use an encrypted HttpOnly cookie lasting 30 days and a
  hashed database token; account carts persist independently of sessions. Carts
  use current server prices, validate quantity/stock and do not reserve inventory.
  Account-required simulated checkout, immutable order snapshots/history,
  atomic stock deductions, movement records and cancel-once restocking are
  implemented. Bulgaria is the chosen delivery region, with EUR and €5.00 flat
  shipping configured in `config/store.php`. SSR is disabled.
- Five unapproved desktop image mockups live in `.impeccable/mocks/decision/`,
  with a local comparison gallery in `public/designs/index.html`. These are
  exploration artifacts, not implemented storefronts. Read `PRODUCT.md` for the
  confirmed shopping-first brief. The earlier Studio Supply direction (mocks in
  `.impeccable/mocks/studio-supply/`) was replaced on 30 October 2026 by the
  user-chosen Punchboard redesign: chipboard sheet, die-cut product pieces with
  pop-out option tabs, Contents kit manifest, d20 roll, "Your box" cart drawer
  (optional `miniCart` Inertia prop), visual kit builder and view transitions.
  Preserve it using `DESIGN.md` and the direction contract in
  `.impeccable/surfaces/resources-js-pages-welcome-vue.md`; source and shipping
  image provenance is documented in `docs/ASSETS.md` (Sol 6.1 generated). Follow
  `docs/IMPLEMENTATION_PLAN.md` for delivery order and current cloud verification.
- Filament 5.10.2/Livewire 4.4.7 administration is installed at `/admin`, with
  customer/admin policies and a separate compiled frontend. Manage products,
  categories, variants, images, kit eligibility, inventory and order fulfilment.
  `php artisan demo:admin` explicitly creates the local `admin` / `admin` account;
  it is disabled in production and never resets an existing password. Customer
  password rules remain eight characters with a letter and number.
  New SKUs start at zero stock; only the audited `AdjustInventory` action changes
  inventory in the panel. Orders and movements remain immutable except valid
  order transitions. Uploaded images use the public disk and `storage:link`;
  seeded images use the catalogue disk. Preserve old files for receipt snapshots.
  Gallery uploads append automatically under a product row lock; edits preserve
  the existing position. Do not accept client-supplied image positions in admin.
  Do not roll back the adjustment schema after audit records exist; roll forward
  or restore a compatible backup.
- Stage 6 adds coupon management and read-only redemptions in Filament, and
  checkout Apply/Remove.
  DemoCouponSeeder creates NEXT10 (10%, minimum €30, no default expiry) without
  resetting existing rule edits. Coupon codes are normalized uppercase. Discount
  arithmetic uses integer cents, half-up rounding on product subtotal, excluding
  shipping. Rules are active/unexpired/minimum-based, with one coupon per order
  and no per-user/global usage limits. Checkout locks the coupon for a shared read,
  includes its rule in the quote fingerprint and snapshots code/percentage/discount.
  Redemptions are unique per order and immutable, retained on cancellation. Declines
  consume no redemption; retries after expiry still return the original order.
  Coupon-schema rollback refuses discounted history. The wishlist was removed at
  the user’s request; Stage 7 implements targeted one-time restock notifications.
- Stage 7 uses database queues, a durable email-delivery ledger, after-commit
  dispatch, one-time account/variant restock subscriptions, and versioned GD/WebP
  image jobs. Interrupted email sends are uncertain and require admin review before
  retry; normal duplicate jobs skip completed work. Filament CSV imports update
  variants by SKU under existing individual products, preserve stock/options and
  start new SKUs at zero. Validate each row in a PostgreSQL savepoint and recheck
  admin access when it executes. See `docs/STAGE7.md` for recovery and limits.
  Local `composer run dev` includes the scheduler. Browser smoke tests use compiled
  assets and reset only `tabletop_supply_test`; never run them alongside PHPUnit.
- Stage 8 packages a non-root PHP/Apache release image with compiled assets.
  `compose.release.yaml` runs isolated web, worker, scheduler, PostgreSQL and local
  Mailpit services using persistent volumes, separate from host development.
  Use `scripts/release/*` and `docs/STAGE8.md` for builds, serialized migrations,
  readiness, graceful replacement, private backups and new-project-only restores.
  Restores preserve APP_KEY and leave worker/scheduler stopped for pending-work
  review. Do not delete release volumes or restore over development. The local
  release is HTTP on loopback; AWS/HTTPS remain future work.
- Stage 9 adds release-image CI for PRs and pushes to `main`, after existing
  application checks. It builds once, runs the packaged shopping journey and
  actual scheduler/worker mail/WebP checks, then saves/loads and retains the
  tested image with commit/image identity, a portable image-configuration digest
  and checksums. Use `scripts/release/verify-image.py` to verify downloaded images
  across Docker image stores; engine image IDs can differ after import. Images
  expire after three days; failure logs/traces after seven. See `docs/STAGE9.md`. Only
  `tabletop-release-ci-*` projects and their private `.release/ci/` configuration
  permit automated disposable volume cleanup. Release browser tests require the
  isolated `tabletop_supply_ci` database, Mailpit and matching loopback URL; they
  never start the host browser server. No registry push or deployment occurs.
- Stage 10 preparation is in `docs/STAGE10.md` and `docs/aws/`. The user has a
  Free-plan project in `eu-north-1`, private ECR repository and temporary CLI
  profile `tabletop-supply`. Its managed owner role handles human access. Scoped
  publisher/runtime policies, EC2 instance profile and seven-day untagged-image
  cleanup were applied manually and verified. The publisher role is actually
  named `TabbleSupplyPublisher`; its assumption/repository read passed. The
  USD 25 monthly budget and 80%/100% actual alerts are verified; the user confirmed
  email verification and the saved charge-type filter excludes Credit/Refund.
  Keep tagged current/rollback images and use a temporary hostname initially. Do not launch
  EC2 during configuration preparation. See `docs/STAGE10.md` for verified
  prerequisites.
- Stage 11 part 1 adds standalone `compose.server.yaml`, private `.env.server`
  initialization/validation and a Caddy HTTPS proxy. Only the proxy publishes
  ports; web and proxy have distinct fixed ingress IPs so startup order cannot
  consume the trusted proxy address. Application processes use one ECR digest, with exact private proxy trust
  and secure cookies. Local/CI rehearsal uses isolated disposable server-test
  volumes and an explicitly trusted internal CA. `docs/STAGE11.md` records the
  later release/backup/recovery procedures and limits. No server is provisioned,
  no image is pushed and no public certificate is issued by this step.
- Stage 11 manual cloud deployment is live at
  `https://tabletop-13-62-106-196.sslip.io` on EC2 `i-0cbc6b61ba83481fc`.
  Stage 11 ended on `eb9b289`, including Punchboard and the auth-history
  privacy fix; the subsequent current Stage 12 source is `b6d4c99`, with exact
  digest/evidence in `docs/STAGE12.md` and resource inventory in `docs/STAGE11.md`. Cloud
  shopping/admin, queued mail/WebP, repeat imports, instance restart, real
  off-instance isolated restore and compatible image rollback are verified.
  The rollback used `b850c72b` only with the public proxy stopped, before deploying
  the fixed current image. Do not serve the older unfixed images publicly.
  The user confirmed deployed-redesign shopping and sign-out/Back privacy checks;
  the new order and one queued email capture were independently verified.
  Stage 11 cloud verification is complete; Stage 12 is deliberately triggered CD.
  Continue guided manual cloud changes and read-only SSM verification; no automatic
  deployment is configured. Preserve the server's
  private settings, data volumes, retained EBS and Elastic IP.
- Stage 12 part 1 adds `scripts/server/deploy.py`: cached approved ECR digest,
  expected current image/revision and deployment ID; one host lock, private
  backup, atomic image-only settings edit, migration once, web/worker/scheduler
  replacement and HTTPS checks. Repeats verify successful requests without
  mutation. An incomplete marker blocks further deploys/backups pending review;
  failures never reverse schema or automatically reopen old code. Local/CI
  rehearsal uses only generated test projects and controlled fixture migrations.
  See `docs/STAGE12.md`. Installation and the user-triggered SSM cloud deployment
  were subsequently verified on 6 November 2026. GitHub-hosted deployment is deferred.
- The user chose to retain the AWS Free Plan and manual releases. GitHub OIDC and
  hosted deployment are deferred; PR #13 is draft preparation, not merged.
  Do not upgrade/activate advanced features or introduce permanent credentials.
  Stage 12 step 3 uses `scripts/release/publish.py prepare|publish --run ID`:
  successful-main artifact provenance/digests, local verification, and explicit
  ECR publication with the existing `tabletop-supply-publisher` profile. It never
  deploys EC2. Real publication for main `b6d4c99` is verified in ECR; see
  `docs/LOCAL_RELEASE.md`. `prepare-server-tools.py` generates a bounded SSM
  installation request without AWS calls. Its guarded installer checks existing
  configuration, preserves original helpers/settings, shares the project lock
  and blocks incomplete operations. Guided installation and deployment succeeded;
  see `docs/SERVER_TOOLS.md` and `docs/STAGE12.md`. The user confirmed fulfilled
  order `TS-3RB8PROHYHQM`; one sent email/capture and empty queues were verified.
- `scripts/release/status.py` submits a read-only inspection through the existing
  human profile and saves a private local summary. It checks the actual release,
  journal/marker, processes, volumes, readiness/HTTPS and optionally the backup;
  SSM success alone is insufficient. Busy/pending/refused/interrupted/superseded
  states never trigger repair, service replacement or schema rollback. See
  `docs/RELEASE_STATUS.md`. The live repeat/incorrect-current guard exercise passed
  on 6 November 2026 with no container restart, key/settings/migration/backup change
  or incomplete marker. Fresh inspections confirmed `verified` and `refused`
  respectively; merged-main CI `42255004735` passed. Revised Stage 12 behaviour
  is implemented and cloud-verified; final evidence uses normal PR/CI gates.
  The user assigned signed-out URL/address cleanup to another agent; do not
  change authentication or frontend behavior as part of Stage 12.
- One application and one PostgreSQL database per environment. Start with database-backed
  sessions, cache, and queues; local file storage and log mail need no AWS account.
- `compose.yaml` provides PostgreSQL and optional Mailpit; PHP, the queue worker,
  and Vite currently run on the host. It is local infrastructure, not an AWS
  release configuration. A native PostgreSQL helper is available when Docker is
  unavailable.

Inspect `composer.lock` and `package-lock.json` before relying on package APIs.
Install reproducibly with `composer install` and `npm ci`. Do not introduce a
separate API backend, microservices, or an SSR process without a concrete need.

## Delivery scope

Develop one complete shopping journey with 12 products before expanding to about
75 products and 150–250 variants. Target categories and quantities are demo
content goals, not infrastructure limits.

First release: catalogue search/filter/sort, variant selection, guest/account
carts with login merging, account-required simulated checkout, order history,
variant inventory, admin fulfilment, a game-night kit builder, and one
percentage coupon per order. Kits use explicit eligible variants and ordinary
cart lines. Begin with one currency, one delivery region, and fixed shipping.

Later: reviews, comparisons, saved/shared kits, payment-provider test mode, and
advanced AWS exercises. Real sales, multi-vendor commerce, multiple warehouses,
subscriptions, many currencies, and Kubernetes are outside the initial scope.

## Business rules

- A product is a marketing page; a variant is a purchasable SKU with its own
  price, options, and stock. Enforce unique SKUs and one cart line per variant.
- Present EUR prices with exactly two decimals and no “From” prefix. Catalogue
  cards select the first active variant in admin order (normally small/standard)
  by default and show its price; users can choose another option before addition. Use a cart glyph for purchase actions, fade unavailable
  card imagery while preserving text contrast, and replace an unavailable product’s
  Add to cart action with Notify when available; keep sold-out options selectable
  with a visibly grey treatment for restock requests.
- Store money in integer minor units. Recalculate prices, discounts, shipping,
  eligibility, and stock on the server; never trust client totals.
- Carts do not reserve or decrement stock. Deduct on successful simulated
  checkout; declines consume nothing. A future reservation feature would require
  expiry and reliable release of abandoned reservations.
- Checkout must atomically validate/lock inventory, create immutable order-item
  and address snapshots, record stock movements, and decrement stock.
- Use a unique checkout key scoped to the customer. Retries must return the same
  order without consuming stock twice. Lock competing variants in a stable order.
- Cancellation restores stock once and permits only valid order transitions.
  PostgreSQL triggers protect order snapshots, order-item and stock-movement
  updates; recreate trigger functions with `CREATE OR REPLACE` because Laravel
  `migrate:fresh` drops tables but leaves PostgreSQL functions. Keep migration
  rollback order valid. Test checkout and cancellation races with committed
  fixtures and independent PostgreSQL connections.
- Declined simulated purchases create no placed order and consume no stock.
- Validate every kit slot before adding any kit lines; report the unavailable
  selection without partially adding the kit.
- Enforce ownership and admin permissions with policies and server-side checks.
- Dispatch transaction-dependent jobs after commit. Retried imports, emails,
  and image processing must be idempotent; imports update existing SKUs.

## Implementation conventions

Use existing Laravel structure: Eloquent models and relationships, migrations,
factories/seeders, Form Requests, policies, thin controllers, and explicit
application actions/services for checkout, inventory, kits, and imports.
Create files with the relevant `php artisan make:*` command when available.
Use PHP parameter/return types, descriptive names, named routes, and pagination.

Keep relational ownership and uniqueness in PostgreSQL constraints. Product
specifications may use JSONB; promote frequently queried fields to indexed
columns when measurements justify it. Persist object keys rather than file blobs
or environment-specific absolute URLs. Keep infrastructure access behind
Laravel's storage, queue, and mail interfaces.

For the Vue storefront, use Inertia with Laravel routing, authentication,
validation, and authorization. Keep filter state in URLs and business rules in
PHP. Build reusable accessible components with keyboard support and clear stock,
validation, loading, empty, and failure states. Optimize catalogue images and
document asset provenance. Keep Filament's own frontend independent.

## Verification and local commands

```sh
composer install
npm ci
docker compose up -d postgres              # requires Compose v2 and a daemon
php artisan migrate --no-interaction
php artisan db:seed --no-interaction        # local fictional catalogue
php artisan storage:link --no-interaction   # local admin uploads
php artisan demo:admin                    # explicit local-only demo account
composer run dev                          # web server, queue, logs, and Vite
composer test
vendor/bin/pint
npm run build
```

If Docker is unavailable, use `./scripts/local-postgres.sh start`; read its
local-only credentials and stop/start instructions in `README.md`. Both methods
default to port 55432 and must not run simultaneously.

Tests use the dedicated `tabletop_supply_test` database; PHPUnit forces its name
and clears `DB_URL` to prevent migrations from touching the development database.
Use real PostgreSQL for database tests, never SQLite as a substitute for locking,
JSONB, constraints, or concurrency. `php artisan migrate --env=testing` does not
read PHPUnit's overrides: specify the test database explicitly outside PHPUnit.

Add tests for changed business behavior, especially stock races, retry safety,
price snapshots, cancellation, ownership, coupons, and all-or-nothing kits. Use
factories and Laravel fakes for external services. Run the affected tests, Pint,
and asset build as appropriate; report checks that could not run. The example
tests are smoke tests. Catalogue tests cover publication, search,
filters, pagination, variant ownership/selection, seed repeatability, JSONB,
and database constraints. Account/cart tests cover login/reset, ownership,
merging, quantity limits, and simultaneous additions on separate PostgreSQL
connections. Checkout/order tests cover server quotes, snapshots, ownership,
last-unit races, simultaneous retries and cancel-once restocking.

## DevOps and AWS direction

Build locally first. Start cloud learning with one small EC2 instance, a release
container, persistent PostgreSQL storage, a supervised queue worker, HTTPS, and
backups. Build assets and dependencies in CI, never on the demo instance.

Incrementally add ECR releases, GitHub Actions OIDC, S3 images, SQS imports, SES
sandbox mail, and CloudWatch logs/alarms. Later use Terraform and short RDS/ECS
experiments. Use IAM instance/task roles for runtime access and narrow deployment
roles; do not commit credentials, `.env`, Terraform state, or database dumps.

Deploy the same immutable image tested in CI. Serialize releases, run migrations
once, verify readiness, and keep the prior image for rollback. Preserve the
application key across releases, use backward-compatible migrations, restart
workers, and run the scheduler once per minute. Image rollback does not undo a
database migration. `/up` is the scaffold's application health check, not proof
of database/storage/queue readiness.

AWS Free Tier is a temporary learning budget, not a promise of perpetual free
hosting. Verify current eligibility/pricing before provisioning. Track actual
credit usage, log/image/backup retention, and teardown instructions; budget alerts
alone do not stop resources. Cloud provisioning is a future task; this scaffold
creates no AWS resources.

## Working approach

Use the persistent local `agenttest` customer (`agenttest@example.test`) for
storefront feature testing and `agentadmin` for admin-panel testing, as requested
by the user. Customer login uses the email address; admin login accepts the
username. Their local credentials are in the ignored
`storage/app/private/agent-testing-accounts.json`; never commit that file or
reset existing credentials. Keep test activity visible under these accounts.
Automated tests continue to use isolated fixtures in `tabletop_supply_test`.

After completing and verifying changes, commit and push them to the connected
GitHub repository. Use Conventional Commits, such as
`feat(storefront): build the homepage` or `fix(cart): preserve item quantities`.
Break milestones into small, working parts and commit/push each verified part
before moving to the next. Group related file changes into one cohesive commit;
keep unrelated changes in separate commits. Include implementation, affected tests, assets, and supporting
documentation for a change together. Review the diff before committing, respect
the active branch, and never force-push without explicit authorization.

After every push, track the GitHub Actions CI run for that exact commit SHA.
Independent work on the next part may continue while CI runs. Check results at
part boundaries; if a run fails, finish the necessary current work, inspect and
repair the failure, and report its cause and fix. Ordinary branch CI may cancel
superseded runs; record that honestly and verify the replacement. Wait for the
final stage commit's CI to pass before reporting the whole stage complete. If any job
fails, notify the user immediately with the failing job/step, the exact cause,
the file and code fragment responsible, and the intended fix. Inspect the logs,
apply the fix, run the affected checks locally, commit/push it with Conventional
Commits, and wait for the replacement run. Continue until CI passes; do not claim
a cancelled, pending, or failed run succeeded. Report external blockers candidly.
Use a fresh Pint cache for the final formatting check so cached results cannot
hide a CI style failure. `pint --repair` fixes formatting but returns exit status
1 when it changed files; follow it with `pint --test` on a fresh cache.

Keep changes scoped to the current milestone and complete the user's authorized
work without repeatedly asking for routine implementation approval. Document
meaningful decisions and update setup instructions when commands change. Never
claim roadmap features, a container build, a deployment, or CI success without
having implemented or verified them.

Run setup, development, and verification commands yourself when authorized;
report what ran and the outcome rather than handing commands to the user.
Development stays local for now. Keep GitHub Actions limited to CI checks until
the AWS deployment milestone; automatic deployment and AWS resources are later.
