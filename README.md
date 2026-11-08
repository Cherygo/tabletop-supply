# Tabletop Supply

A tabletop-accessories ecommerce demo for learning AWS and DevOps. Purchases will
be simulated. The product plan came from [the planning thread](t3-thread://v1/5dc58bc5-325a-483c-8532-664bd656a631).

Private repository: [Cherygo/tabletop-supply](https://github.com/Cherygo/tabletop-supply).

## What exists

Laravel 13, Vue 3/Inertia 3, PostgreSQL 16 configuration, database-backed
sessions/cache/queues, Vite/Tailwind, lockfiles, local database helpers, and a GitHub Actions
workflow for formatting, PostgreSQL migrations, tests, asset builds, and release
image/runtime verification with downloadable tested images.

The Punchboard homepage reads its featured products from PostgreSQL and lays them out as die-cut pieces on a chipboard sheet, with a d20 "Roll for a pick", a Contents panel for the Game Night Kit and a slide-out cart drawer. Browse
`/catalog` with search, category and starting-price filters, sorting, and
pagination. `/products/{slug}` provides galleries, specifications, variant prices,
stock, and quantity selection. The local seed contains six categories, 12 fictional
individual products plus the Game Night Kit, 23 variants, and 14 image records, with prices stored as EUR cents.
Registration, session login/logout, password reset, account navigation, and
PostgreSQL carts are implemented. Card dropdowns select variants for direct cart addition and carry the selection
into the product page;
quantities can be updated and items removed. Guest carts merge on registration
or login. Account-required simulated checkout, order receipts/history, stock
movements, and cancellation are implemented. Delivery is limited to Bulgaria with
€5.00 flat shipping. Filament 5 administration manages catalogue content, kit
components, inventory adjustments, and order fulfilment at `/admin`.
Stage 6 adds percentage coupons with immutable redemption history. Stage 7 adds
queued order confirmations, one-time restock subscriptions, responsive WebP
uploads, CSV variant imports and admin delivery/import recovery screens.
SSR is disabled. Filament uses its own Livewire/Alpine frontend; the storefront
remains Vue/Inertia. AWS deployment is a future milestone.

- [Agent instructions](AGENTS.md)
- [Detailed product and DevOps plan](PROJECT_PLAN.md)
- [Step-by-step implementation sequence](docs/IMPLEMENTATION_PLAN.md)
- [Frontend comparison and AWS architecture](docs/ARCHITECTURE.md)
- [Storefront asset provenance and image regeneration](docs/ASSETS.md)
- [Stage 7 local queues, imports, notifications and recovery](docs/STAGE7.md)
- [Stage 8 local release containers, verification and recovery](docs/STAGE8.md)
- [Stage 9 release CI, image downloads and branch/PR workflow](docs/STAGE9.md)
- [Stage 10 Stockholm costs, scoped IAM roles and registry retention](docs/STAGE10.md)
- [Stage 11 server configuration, HTTPS rehearsal and recovery plan](docs/STAGE11.md)
- [Server backup and isolated recovery](docs/SERVER_RECOVERY.md)
- [Stage 12 reusable server deployment command](docs/STAGE12.md)
- [Local CI-image selection and ECR publication](docs/LOCAL_RELEASE.md)
- [Guided server-tool installation](docs/SERVER_TOOLS.md)
- [Release status and recovery decisions](docs/RELEASE_STATUS.md)

## Design explorations

Five image-only homepage concepts are available in the local review gallery at
`http://localhost:8000/designs/index.html`: After Hours, Moss & Paper, The Vault,
Play Club, and Studio Supply. It includes larger previews and an actual-size view.
All images, products, and prices are fictional design material. These are desktop
compositions used to select a direction; they are separate from the Vue homepage.

Original images and generation prompts are retained under
`.impeccable/mocks/decision/`; `PRODUCT.md` records the confirmed shopping-first
brief. Studio Supply was implemented first; on 30 October 2026 the storefront was
redesigned as **Punchboard** (decision comps in `.impeccable/mocks/decision/redesign/`).
Its production tokens and reusable components are recorded in `DESIGN.md`, with asset
provenance in `docs/ASSETS.md`.

Historical: compare the original Studio Supply
with its photography-led and catalogue-led variations at
`http://localhost:8000/designs/studio-supply.html`. New images, prompts, and review
notes live under `.impeccable/mocks/studio-supply/`. Options 1 and 2 are the selected
visual references; these screenshots remain exploration artifacts.

## Requirements

- PHP 8.4+ with Laravel's usual extensions, `pdo_pgsql`, `intl`, `gd`, `zip`, and `exif`.
- Composer 2 and Node 24 LTS/npm. Node builds assets; it is not required as a
  production web server for the recommended initial architecture.
- Docker Engine/Desktop and Docker Compose v2, or PostgreSQL 16 server tools
  (`initdb`, `pg_ctl`, `psql`, `pg_config`) for the native Linux fallback.

## First setup

```sh
composer install
cp .env.example .env
php artisan key:generate --no-interaction
npm ci
docker compose up -d postgres
php artisan migrate --no-interaction
php artisan db:seed --no-interaction
php artisan storage:link --no-interaction
php artisan demo:admin
npm run build
composer run dev
```

Open `http://localhost:8000`. Laravel's development command starts the web server,
queue worker, log viewer, and Vite. Production will use a separate release image
and web server.

The local database is `tabletop_supply` at `127.0.0.1:55432`, with username
`tabletop_supply` and password `local_demo_only`. These are disposable development
credentials. PostgreSQL data persists in a Docker volume. The init script also
creates `tabletop_supply_test` on the volume's first startup. Changing `.env`
credentials does not change an already initialized volume.

If the volume predates that script, create the test database explicitly:

```sh
docker compose exec postgres sh -c 'createdb -U "$POSTGRES_USER" -O "$POSTGRES_USER" tabletop_supply_test'
```

`composer run setup` repeats installation, migrations, demo seeding, and the asset
build after the database is running. It preserves an existing application key.
Seeding is repeatable by category/product
slug and variant SKU, so it does not duplicate records. It resets the fictional
catalogue's prices, options, and stock: use it for local/demo setup, not as a
production inventory import. It creates no customer or administrator accounts.

Catalogue price ranges and sorting use each product's lowest active variant price,
including out-of-stock variants. Draft products and products without active SKUs
are hidden. Search matches product name, description, category, or active SKU;
`%` and `_` are treated as literal characters. Variant selection has an addressable
`?variant=<id>` URL; an unknown, inactive, or foreign variant returns 404.

## Without Docker

The initial workspace had no running Docker daemon or Compose v2 plugin. The app
was configured against a separate native PostgreSQL 16 cluster, without modifying
the system's default cluster:

```sh
./scripts/local-postgres.sh start
php artisan migrate --no-interaction
php artisan db:seed --no-interaction
composer run dev
```

The helper uses the same database names, credentials, and port as Compose. Data
lives under `${XDG_DATA_HOME:-$HOME/.local/share}/store-devops/postgres`, outside
the repository. It binds TCP to loopback and uses a private Unix socket directory.
Override `PG_BIN` if `pg_config` points at the wrong PostgreSQL installation.

```sh
./scripts/local-postgres.sh status
./scripts/local-postgres.sh stop
```

Stop the native cluster before starting the Compose database; both use port
55432. Switching methods changes the data store: export/import if you need to
carry records between them. Run the helper after a machine restart.

## Accounts and carts

Use `/register` to create a fictional demo account, `/login` to sign in,
`/account` to inspect it and sign out, and `/cart` to inspect your selections.
No account is pre-seeded. Passwords require at least 8 characters, a letter,
and a number. Emails are normalized to lowercase with a PostgreSQL unique index;
login/reset requests are rate-limited. Registration has a separate ten-attempt
per-minute IP counter, so other guest actions do not consume its allowance.
Authentication uses Laravel's session guard and password broker rather than adding a separate API authentication stack.
Login, registration and password-reset routes redirect signed-in users to their
account for both full-page requests and Inertia links. Successful registration,
login and logout also invalidate encrypted Inertia history, so browser Back
rechecks the server instead of restoring a form or account page from the previous
authentication state. Expired Inertia visits use a full sign-in navigation, keeping
`/login` in the address bar even after repeated Back presses through stale receipt
entries. The intended destination is retained for the next successful login;
visited URLs can still exist in the browser’s history.
Implementation follows the official [session authentication](https://github.com/laravel/docs/blob/13.x/authentication.md)
and [password reset](https://github.com/laravel/docs/blob/13.x/passwords.md) documentation.

Guest cart identity uses an encrypted HttpOnly, SameSite=Lax cookie lasting 30
days; the database stores its SHA-256 token hash. It survives an expired login
session while the cookie remains. Account carts belong to the user, so they return
on later sign-ins. Login/registration merges duplicate variants, caps combined
quantities at available stock and 99, and consumes the guest cart and its cookie
once. Unavailable selections stay visible for removal. Logout clears the session
and exposes an empty guest cart, preserving the private account cart.

Cart mutations use ownership policies, session blocking, PostgreSQL parent-cart
locks, and a unique cart/variant constraint. Prices and subtotals are read from
current server data; a cart is not a price snapshot or a stock reservation.
Out-of-stock, inactive, unpublished, or excessive additions are rejected without
partially changing the cart. Existing stock reductions are shown for correction. Quantity arrows save changes
automatically; typed quantities save when leaving the field or pressing Enter.
Checkout uses current server prices and checks stock and coupon eligibility again.

The Game Night Kit appears under Kits and at `/products/game-night-kit`. It combines
Aether Dice Set, Walnut Dice Tray, and Lunar Playmat. Choose their eligible SKU
options on the card or kit page; its cart action validates every slot and combined
existing quantity before writing any lines. It uses ordinary cart lines and the
sum of current component prices, with no separate kit stock or discount. Removing
one component does not remove the others. Stock is still deducted only at checkout.
The homepage banner opens this page. Existing catalogues can add the kit without
resetting component inventory with `php artisan db:seed --class=GameNightKitSeeder`.
Run migrations first; the ordinary catalogue seeder also seeds the kit.

Password-reset mail uses Laravel's log mailer locally. Request a link at
`/forgot-password` and inspect `storage/logs/laravel.log`, or enable Mailpit below.
The same confirmation appears for unknown emails. Reset tokens expire after 60
minutes and work once; reset rotates the remember token and removes existing
Laravel database sessions. Reset-link contents in logs are local development
material, not public application output.

## Simulated checkout, orders, and inventory

Add an accessory, open `/cart`, and continue to `/checkout`. Guests sign in first;
their cart merges into the account. Checkout has contact and delivery fields,
product totals, and a demo acknowledgement. **Use example details** fills fictional
information. Acknowledge the demo and place the order; no payment-choice section
is shown. No card data, payment or delivery is involved.

EUR, Bulgaria (`BG`), and €5.00 flat shipping are configured in `config/store.php`.
Amounts are integer cents in PostgreSQL and always display two decimals. Cards
show the lowest active SKU price without “From”; their cart icon opens options
when a product has several variants, or adds one when it has a single variant.
Sold-out cards fade their photograph and label availability; the product-page
Add to cart button stays visible, grey and disabled for an unavailable selection.

Successful checkout saves `orders`, `order_items`, and `stock_movements` in the
same PostgreSQL database as the catalogue and carts. Order items retain SKU,
name, options, quantity and prices; the order retains its contact/address and
shipping/total snapshots. Later catalogue changes do not rewrite these records.
PostgreSQL constraints/triggers protect totals, customer checkout-key uniqueness,
immutable snapshots, movement balance and valid status transitions.

Carts do **not** reserve stock: with ten units available, putting two in a cart
leaves ten. Approving checkout reduces stock to eight and logs a `-2` movement.
A decline leaves stock and the cart unchanged. Cancelling a placed order restores
ten and logs `+2` once. Deducting on cart addition would need expiring reservations
and a release process so abandoned carts do not permanently exhaust inventory.

The checkout action locks the customer and cart, then variants in ascending ID
order. It validates every line before writing anything. Server-issued checkout
keys make retries return the same order without deducting twice. A changed cart,
price or shipping quote requires reviewing the new totals. Stock itself is checked
under the lock, rather than treated as reserved by an earlier quote.

Receipts live at `/orders/{number}` and owned, paginated history at `/orders` (also
linked from Account and the signed-in header). A placed order can be cancelled
after confirmation in a keyboard-accessible popup;
its record remains in the database. Successful checkout clears purchased cart
lines and invalidates encrypted Inertia history, so Back reloads current server
data rather than showing the purchased items again. Administrators fulfil orders
through the protected panel described below.
Tests include real separate-process PostgreSQL last-unit, checkout-retry and
cancellation races. Keep using the dedicated `tabletop_supply_test` database.

## Administration

Open `http://localhost:8000/admin`. The local-only `php artisan demo:admin` command
creates the requested demo login: **username `admin`, password `admin`**
(`admin@example.test`). It preserves an existing admin's password on repeat runs,
refuses username/email collisions, and cannot run in production. Ordinary customer
registration/reset still requires at least eight characters, a letter, and a number.
Registration cannot grant administrator access. The default account is created
explicitly, never by migrations or catalogue seeding.
Admin sign-out ends the session and returns to the storefront homepage.

Filament **5.10.2** and Livewire **4.4.7** are locked with Laravel 13.36.0/PHP 8.4.
`composer install` publishes Filament's compiled assets through `filament:upgrade`;
these generated files are ignored by Git. The panel uses the existing session
guard, rate-limited login, persistent authorization middleware, and model policies.
Customers receive HTTP 403 for admin pages and Livewire operations.

- **Products/categories:** create and edit names, slugs, descriptions, specifications,
  sorting, publication and homepage feature flags. The homepage displays the first
  four eligible featured products. Unpublish products or deactivate SKUs to archive
  them; catalogue records cannot be deleted through the panel.
- **Variants & inventory:** enter prices in EUR (for example `24.95`), stored as
  integer cents. A new SKU starts with zero stock. Use **Adjust stock** with a signed
  quantity and reason to receive/remove units. Every change locks the variant and
  records its administrator, before/after balances and unique retry key. Stock cannot
  become negative; simultaneous checkout and adjustments use the same inventory lock.
- **Product images:** upload JPEG, PNG or WebP files up to 4 MB with an image
  description. New uploads use the `public` disk under
  `storage/app/public/products`; `storage:link` exposes them. Existing optimized
  images use the read-only catalogue convention at `public/images`. Replacing a
  photograph keeps the old file so immutable order receipts retain their image.
  Background jobs create responsive WebP versions; optimization state and retry
  controls appear in the table. Originals and old versions remain for receipts.
  New photographs append to the product gallery automatically; editing preserves
  their position and existing main-image order.
- **Kit components:** edit a kit product and scroll to its components. Select each
  component product, quantity and explicit eligible options. A product with its own
  SKU cannot also become a kit. Kits have no separate inventory.
- **Orders:** inspect saved contact/address, items/options and totals. **Mark fulfilled**
  changes a placed order's status without deducting stock again. **Cancel order**
  opens a confirmation and restores inventory once. Fulfilled/cancelled orders have
  no further transition actions; snapshots and stock movements are read-only.

The manual-inventory migration rolls back only when no manual adjustments exist:
the previous schema cannot represent their audit history. After real adjustments,
roll forward or restore a compatible backup instead of deleting audit records.
Never use `migrate:fresh` on data you need to retain.

## Coupons

The wishlist has been removed. Existing installs run the new forward migration
with `php artisan migrate --no-interaction`; it deletes saved wishlist entries
without changing coupons, carts or order history. Rolling it back recreates an
empty wishlist table; deleted saves are not restored. Restock subscriptions and
queued notifications now replace that feature; see [Stage 7](docs/STAGE7.md).

Enter a coupon in the checkout order summary and press **Apply**. Applying another
valid code replaces the previous one; **Remove coupon** returns to the ordinary
total. The local `DemoCouponSeeder` creates **NEXT10**: 10% off a product subtotal
of at least **€30.00**, with no expiry by default. It uses `firstOrCreate`, so
repeating the seed preserves an administrator's edits. On an existing checkout,
run `php artisan db:seed --class=DemoCouponSeeder --no-interaction` after migration;
new setup's normal database seed includes it.

Codes ignore letter case. A coupon must be active, unexpired and meet its minimum
product subtotal. All ordinary variants and kit component lines are eligible.
Only one percentage coupon applies per order, from 1% to 100%. Integer-cent
rounding is half up on the full product subtotal; shipping is excluded. For example,
€49.00 less 10% (€4.90), plus €5.00 shipping, gives **€49.10**. There are no global
or per-customer redemption limits in this first coupon type.

The quote and checkout action both validate the rule. An expired/inactive coupon
or a subtotal below its minimum must be removed or replaced; the interface does
not silently place the order at full price. Rule or price changes require reviewing
the new total. Checkout holds a shared coupon-row lock, records its code, percentage
and discount on the immutable order, and creates one immutable redemption in the
same transaction as inventory deduction. Retries return the original order even
if its coupon later expires. Declines record no order/redemption. Cancellation
restores inventory and retains the historical discount and redemption.

Administrators create/edit/deactivate codes under **Orders → Coupons**, specify
minimum subtotal and optional expiry (Bulgaria time), and inspect the read-only
redemption list. Past snapshots do not change when a rule or code changes. Default
coupon seeding does not reset admin changes. The coupon migration refuses rollback
after discounted orders exist; roll forward or restore a compatible backup.

## Mail and queues

Mail defaults to the log driver; inspect `storage/logs/laravel.log`. To use the
optional email catcher:

```sh
docker compose --profile mail up -d mailpit
```

Set `MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1`, and `MAIL_PORT=1025` in `.env`, then
run `php artisan config:clear`. Open `http://localhost:8025`. SES is a later step.

The database queue uses the scaffold's jobs/failed-jobs tables. Jobs dispatch
after transactions commit. `composer run dev` starts a worker; use
`php artisan queue:work --tries=3 --timeout=60` if starting processes separately.
Local `composer run dev` also starts `schedule:work`; run only one scheduler.
Restart an existing dev command to pick up that new process.

See [Stage 7 setup and recovery](docs/STAGE7.md) for delivery uncertainty, restock
subscriptions, image limits, imports, job retry instructions and external SES
checks. **Background work** in `/admin` shows email deliveries and CSV progress.
Use **Import variants** under **Variants & inventory**; stock is never imported.

## Checks

```sh
composer test
vendor/bin/pint
npm run build
```

PHPUnit forces PostgreSQL and `tabletop_supply_test`, and clears `DB_URL`. Host,
port, username, and password come from `.env` or the process environment. Never
point this test database at shared or production data. Database feature tests use
Laravel's `RefreshDatabase` trait on that isolated database, including PostgreSQL constraints and JSONB round trips.
Race and real-queue tests need committed rows, so they use `Tests\Support\CommittedDatabase`:
the schema is migrated once per run and emptied after each test, while
`MigrationRollbackTest` checks the full rollback/re-migration path. PHPUnit sets
`AUTH_TIMEBOX_DURATION=0` so failed sign-ins skip Laravel's 200 ms anti-enumeration
delay; never set it outside tests.

Verify migrations on the dedicated test database outside PHPUnit with:

```sh
DB_DATABASE=tabletop_supply_test DB_URL= php artisan migrate --env=testing --no-interaction
```

CI sets up PostgreSQL before backend testing and builds Vue assets in a separate
job. Tests cover catalogue filtering/search/sorting/pagination, publication,
product pages and variant selection, seed repeatability, JSONB, foreign keys,
unique SKUs, and nonnegative stock/prices. Account/cart coverage includes password
reset, rate limits, ownership, cookie persistence, merge-once behavior, server
pricing, stock validation, and simultaneous additions from separate PostgreSQL
connections. Race tests run `tests/Support/writer.php` in separate processes
through `Tests\Support\RunsConcurrentWriters`: one writer holds a row lock until
PostgreSQL reports the competing writer waiting for it, so each race genuinely
contends. They require `proc_open` in the PHP test runtime. Checkout, concurrent inventory changes, kit eligibility and all-or-nothing kit
additions are also covered. Admin tests cover role enforcement, uploads, EUR entry,
kit eligibility, immutable receipts, fulfil/cancel transitions, adjustment retries,
and separate-process adjustment/checkout and fulfil/cancel races. Coupon
coverage includes minimum/expiry rules,
half-up rounding, immutable discounts/redemptions, declines, retry safety, rollback
guards, last-unit coupon purchases and concurrent rule deactivation. The connected
private repository runs this workflow on pushes and pull requests.

`/up` checks Laravel boots. `/ready` checks database/schema, storage, compiled
assets, application key and production debug configuration. Worker/scheduler
progress is exercised separately by the release CI tests.

## Local development and GitHub Actions

Use basic CI from the start, develop the app locally, and add deployment at the
AWS milestone. GitHub Actions reads `.github/workflows/ci.yml` when code is pushed
to a GitHub repository or a pull request changes. It creates temporary runners
that install locked dependencies and run these checks:

- Backend: PHP formatting, migrations against disposable PostgreSQL, PHPUnit,
  and desktop/mobile shopping browser tests.
- Frontend: npm dependency installation and the production Vue asset build.
- Release (PRs and pushes to `main`, after those jobs): build the final image,
  start isolated PostgreSQL/Mailpit/web/worker/scheduler services, verify runtime
  readiness and security checks, exercise shopping and actual background work,
  then retain the tested image and checksums for three days. Failure logs/traces
  are retained for seven days. Feature-branch pushes also run application checks;
  the open PR supplies their release check without a duplicate image archive.

The test database belongs to the runner; Actions does not connect to the local
machine or its data. Passing release CI produces check results and a downloadable
Docker image. The workflow needs no AWS credentials and includes no deployment job.
The private GitHub repository is connected as `origin`. Pushes and pull requests
trigger these checks; inspect their current results in the repository's Actions
tab. Application development and runtime stay local until the AWS milestone.

See [Stage 9](docs/STAGE9.md) for image downloads, commit/image identities,
local reproduction and the branch/PR review workflow. The later AWS milestones
add registry publishing and deployment of the already-tested image.

Reference: [GitHub Actions overview](https://docs.github.com/en/actions/get-started/understand-github-actions).

## Local release rehearsal

Stage 8 provides a separate production-style image and Compose configuration.
Docker builds dependencies/assets; running the package requires no host PHP/Node.
It uses its own PostgreSQL database and persistent uploads, with web, worker and
scheduler processes sharing one image. Host development and its Mailtrap settings
are independent.

```sh
./scripts/release/preflight.sh
./scripts/release/build.sh tabletop-supply:local-release
./scripts/release/init.sh tabletop-supply:local-release
./scripts/release/deploy.sh tabletop-supply:local-release
./scripts/release/compose.sh exec -T web php artisan db:seed --force --no-interaction # first setup only
./scripts/release/verify.sh
```

Open `http://127.0.0.1:8080`; its local email inbox is `http://127.0.0.1:8026`.
Your usual development server stays on port 8000. The release runs compiled code;
source edits require building/deploying a new image. `.env.release`, backups and
recovery evidence are ignored by Git. Keep `APP_KEY`, database/upload volumes and
private backups across replacements. See [the Stage 8 runbook](docs/STAGE8.md)
for configuration, backup/isolated restore, image rollback and verification limits.
This is a local HTTP rehearsal; it is not exposed publicly or deployed to AWS.

## Delivery status

Stages 1–7 provide the storefront, catalogue, accounts/carts, simulated checkout,
protected administration, kits, percentage coupons, queued mail/restock alerts,
image optimization, CSV imports and desktop/mobile browser smoke tests. Stage 8
packages and verifies release containers, persistent storage, backup/restore and
compatible image replacement locally. Stage 9 adds release image/runtime checks
and retained image archives to CI. Stage 10 prepares the AWS account, budget,
roles, ECR and hostname plan. Stage 11 part 1 prepares separate server Compose,
private secrets, proxy trust and a local HTTPS rehearsal. A manual EC2 release
is now live at https://tabletop-13-62-106-196.sslip.io (fictional products and
simulated checkout). Public HTTPS/readiness, cloud shopping/admin, queued
email/WebP, repeat imports, restart persistence, a real off-instance backup
restore and an actual maintenance-only image rollback are verified. The deployed
image at Stage 11 completion was `eb9b289`, including Punchboard and the authentication-history fix.
The user confirmed shopping and sign-out/browser Back privacy checks on that
release; its new order and one queued confirmation were independently verified. See
`docs/STAGE11.md` for exact release identity, resource inventory and limits.
Development remains local and GitHub Actions remains CI-only; Stage 12 adds
deliberately triggered continuous deployment.

Stage 12 part 1 implements a reusable, locked server deployment command with a
verified backup, cached-digest/current-image checks, serialized migration,
application replacement, HTTPS readiness and private failure records. Its
isolated local/CI rehearsal covers successful deployment, repeat requests and a
failing migration. The reviewed tools are now installed on EC2 and a separate
user-triggered SSM request deployed tested main `b6d4c99`; see
[Stage 12](docs/STAGE12.md) for current digest, backup and cloud verification.
GitHub-hosted deployment/OIDC remain deferred.

The user chose to keep the AWS Free Plan; GitHub OIDC/deployment preparation is
deferred in draft PR #13. The revised step 3 provides local `prepare`/`publish`
commands using the existing human login and scoped publisher role. Preparation
verifies a successful main CI artifact without AWS calls; publication explicitly
pushes only that image to ECR, without deploying EC2. See [LOCAL_RELEASE.md](docs/LOCAL_RELEASE.md).

`scripts/release/status.py --deployment-id ID --command SSM_ID --verify-backup`
uses human-authenticated, read-only SSM inspection to compare the journal with
actual image/process/readiness/HTTPS and backup evidence. Its local summary
distinguishes busy, refused, interrupted, unhealthy and superseded releases;
it never repairs or retries a deployment. See [RELEASE_STATUS.md](docs/RELEASE_STATUS.md).

The final live guard exercise passed on 6 November 2026: repeating the successful
deployment caused no restart, migration, duplicate backup or settings change;
an incorrect current-image guard was refused before maintenance. Independent
inspections confirmed the current release healthy and the test request refused.
Together with shopping/email and disposable-CI migration-failure checks, this
verifies the revised Stage 12 manual-release scope. The final evidence PR uses
the usual CI/review gates. Later S3, SQS, SES, observability and infrastructure-as-code
exercises are listed in [the implementation plan](docs/IMPLEMENTATION_PLAN.md#after-the-first-working-aws-deployment).
