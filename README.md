# Tabletop Supply

A tabletop-accessories ecommerce demo for learning AWS and DevOps. Purchases will
be simulated. The product plan came from [the planning thread](t3-thread://v1/5dc58bc5-325a-483c-8532-664bd656a631).

Private repository: [Cherygo/tabletop-supply](https://github.com/Cherygo/tabletop-supply).

## What exists

Laravel 13, Vue 3/Inertia 3, PostgreSQL 16 configuration, database-backed
sessions/cache/queues, Vite/Tailwind, lockfiles, local database helpers, and a GitHub Actions
workflow for formatting, PostgreSQL migrations, tests, and asset builds.

The homepage now implements the Studio Supply design in Vue/Inertia: a photographic
hero, four preview products, a featured kit banner, and a shared header/footer.
Navigation, mobile menu, preview-product search, inline product details, and kit
contents work locally. Product data is temporary display fixtures, not a database
catalogue. Accounts, inventory, cart, checkout, administration, and AWS deployment
remain future milestones. SSR is disabled; Alpine and Filament are not installed.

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

`composer run setup` repeats installation, migrations, and the asset build after
the database is running. It preserves an existing application key.

## Without Docker

The initial workspace had no running Docker daemon or Compose v2 plugin. The app
was configured against a separate native PostgreSQL 16 cluster, without modifying
the system's default cluster:

```sh
./scripts/local-postgres.sh start
php artisan migrate --no-interaction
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
point this test database at shared or production data. Future database tests
will run migrations/transactions through Laravel's database-testing traits.

Verify migrations on the dedicated test database outside PHPUnit with:

```sh
DB_DATABASE=tabletop_supply_test DB_URL= php artisan migrate --env=testing --no-interaction
```

CI sets up PostgreSQL before backend testing and builds Vue assets in a separate
job. Feature tests verify both the initial Inertia page and client page responses;
domain coverage arrives with features. The workflow is added locally
and requires a GitHub repository to run.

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

Stage 1 provides the responsive Studio Supply homepage and shared components.
Next, model the catalogue and seed 12 fictional products. Complete browsing,
accounts, variants, cart, and simulated checkout before provisioning AWS. Follow
the sequence and completion gates in `docs/IMPLEMENTATION_PLAN.md`.
