# Tabletop Supply

A tabletop-accessories ecommerce demo for learning AWS and DevOps. Purchases will
be simulated. The product plan came from [the planning thread](t3-thread://v1/5dc58bc5-325a-483c-8532-664bd656a631).

Private repository: [Cherygo/tabletop-supply](https://github.com/Cherygo/tabletop-supply).

## What exists

Laravel 13, Vue 3/Inertia 3, PostgreSQL 16 configuration, database-backed
sessions/cache/queues, Vite/Tailwind, lockfiles, local database helpers, and a GitHub Actions
workflow for formatting, PostgreSQL migrations, tests, and asset builds.

The Studio Supply homepage reads its featured products from PostgreSQL. Browse
`/accessories` with search, category and starting-price filters, sorting, and
pagination. `/products/{slug}` provides galleries, specifications, variant prices,
stock, and quantity selection. The local seed contains six categories, 12 fictional
individual products plus the Game Night Kit, 23 variants, and 14 image records, with prices stored as EUR cents.
Registration, session login/logout, password reset, account navigation, and
PostgreSQL carts are implemented. Card dropdowns select variants for direct cart addition and carry the selection
into the product page;
quantities can be updated and items removed. Guest carts merge on registration
or login. Account-required simulated checkout, order receipts/history, stock
movements, and cancellation are implemented. Delivery is limited to Bulgaria with
€5.00 flat shipping. Administration and AWS deployment remain future milestones.
SSR is disabled;
Alpine and Filament are not installed.

- [Agent instructions](AGENTS.md)
- [Detailed product and DevOps plan](PROJECT_PLAN.md)
- [Step-by-step implementation sequence](docs/IMPLEMENTATION_PLAN.md)
- [Frontend comparison and AWS architecture](docs/ARCHITECTURE.md)
- [Storefront asset provenance and image regeneration](docs/ASSETS.md)

## Design explorations

Five image-only homepage concepts are available in the local review gallery at
`http://localhost:8000/designs/index.html`: After Hours, Moss & Paper, The Vault,
Play Club, and Studio Supply. It includes larger previews and an actual-size view.
All images, products, and prices are fictional design material. These are desktop
compositions used to select a direction; they are separate from the Vue homepage.

Original images and generation prompts are retained under
`.impeccable/mocks/decision/`; `PRODUCT.md` records the confirmed shopping-first
brief. The user selected Studio Supply, combining the original and photography-led
compositions. Stage 1 implements that direction at `/`; its production tokens and
reusable components are recorded in `DESIGN.md`, with asset provenance in
`docs/ASSETS.md`.

Compare the original Studio Supply
with its photography-led and catalogue-led variations at
`http://localhost:8000/designs/studio-supply.html`. New images, prompts, and review
notes live under `.impeccable/mocks/studio-supply/`. Options 1 and 2 are the selected
visual references; these screenshots remain exploration artifacts.

## Requirements

- PHP 8.4+ with Laravel's usual extensions and `pdo_pgsql`.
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
login/reset requests are rate-limited. Authentication uses Laravel's session
guard and password broker rather than adding a separate API authentication stack.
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
Checkout uses current server prices and checks stock again; coupons come later.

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
data rather than showing the purchased items again. Fulfilment administration is the next milestone.
Tests include real separate-process PostgreSQL last-unit, checkout-retry and
cancellation races. Keep using the dedicated `tabletop_supply_test` database.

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
connections. The concurrency test uses `tests/Support/cart-writer.php` and
committed test records; it requires `proc_open` in the PHP test runtime. Checkout, concurrent inventory changes, kit eligibility and all-or-nothing kit
additions are also covered. The connected private repository runs this workflow on pushes and pull requests.

`/up` checks Laravel boots, not database/storage/queue readiness. Add a separate
readiness check when building deployment automation.

## Local development and GitHub Actions

Use basic CI from the start, develop the app locally, and add deployment at the
AWS milestone. GitHub Actions reads `.github/workflows/ci.yml` when code is pushed
to a GitHub repository or a pull request changes. It creates temporary runners
that install locked dependencies and run these checks:

- Backend: PHP formatting, migrations against disposable PostgreSQL, and tests.
- Frontend: npm dependency installation and the production Vue asset build.

The test database belongs to the runner; Actions does not connect to the local
machine or its data. Passing CI produces check results in GitHub, not a deployed
website. The workflow needs no AWS credentials and includes no deployment job.
The private GitHub repository is connected as `origin`. Pushes and pull requests
trigger these checks; inspect their current results in the repository's Actions
tab. Application development and runtime stay local until the AWS milestone.

As features arrive, add meaningful tests to the existing checks. Once the core
shopping journey works, introduce a tested release image and AWS deployment with
OIDC, migration/readiness checks, and rollback. Avoid building the whole deployment
pipeline before there is an application release to deploy.

Reference: [GitHub Actions overview](https://docs.github.com/en/actions/get-started/understand-github-actions).

## Next milestone

Stages 1–4 provide the storefront, catalogue, accounts/carts and complete simulated
checkout with orders/inventory. Stage 5 adds protected administration and order
fulfilment. Development remains local; follow the sequence and completion gates
in `docs/IMPLEMENTATION_PLAN.md` before provisioning AWS.
