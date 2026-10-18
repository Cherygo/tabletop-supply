# Stage 8 — local release operations

Build and exercise a production-style package locally, without AWS resources or
automatic deployment. `compose.yaml` remains host-development infrastructure.
The release uses a separate Compose project, database, volumes, and HTTP port;
it must never reset or restore over the host development database.

## 1. Container tooling

Run `./scripts/release/preflight.sh`. It checks the Docker client, Linux engine,
Compose plugin and the ability to pull/run/remove a small container. Docker
Desktop WSL integration works in this workspace; no second Docker daemon or
native PostgreSQL shutdown is needed.

## Delivery increments

Commit and push working parts: tooling; application image; release processes and
persistent storage; readiness and release lifecycle; runtime verification; backup
and isolated restore; final recovery evidence and documentation. Inspect CI at
part boundaries and wait for the final commit's run before completing the stage.

Runtime setup and recovery instructions will be added alongside verified parts.

## 2. Application image

`./scripts/release/build.sh [IMAGE_TAG]` builds PHP 8.4/Apache with PostgreSQL,
GD/WebP, Intl, ZIP, EXIF, PCNTL and OPcache support. Separate build stages use
locked Composer production dependencies and Node 24/npm assets. Node, Composer,
tests, host uploads, `.env` files and development hot-file markers are excluded
from the runtime. Build labels and `/var/www/html/RELEASE` identify the source;
uncommitted source is marked `-dirty`. Use a clean commit for a final release.

Apache serves only `public/` on port 8080 as `www-data`. Uploaded PHP-like files
are denied execution. Application caches are generated after runtime environment
injection, not baked with secrets. Local HTTP is bound to loopback; public HTTPS
and reverse-proxy configuration belong to the AWS deployment milestone.

Reference: [Laravel deployment](https://laravel.com/framework/docs/13.x/deployment),
[official PHP image](https://hub.docker.com/_/php).

## 3. Separate processes and persistent data

After building an image, `./scripts/release/init.sh IMAGE` creates a private,
ignored `.env.release` with a random application key and database password.
Existing configuration is preserved. Adjust ports before first startup if needed.
Use `./scripts/release/compose.sh ...` instead of invoking development Compose.
Its default project is `tabletop-release`; the host PostgreSQL database and the
host `composer run dev` environment are independent.

The release has web, worker and scheduler containers sharing one application
image, PostgreSQL 16, and a local Mailpit inbox. These are processes of the same
monolith, not microservices. Only web (8080) and Mailpit (8026) publish loopback
ports. PostgreSQL has no published port. `postgres-data` and `uploads` are named
volumes; uploads contains both public originals/derivatives and private files.
Container replacement keeps these volumes. **Never use `down --volumes` on data
you intend to keep.** The filesystem disk for seeded catalogue images stays in
the immutable application image.

`APP_ENV=production`, debug off, database sessions/cache/queues, stderr logs and
per-project session cookies are explicit. The default release inbox is
<http://127.0.0.1:8026>; the host Mailtrap settings are untouched. This is a local
HTTP rehearsal, not a configuration to expose directly to the public internet.

`GET /up` checks liveness. `GET /ready` and `php artisan release:check` check the
database, pending migrations, queue/session/cache tables, public/private storage
read/write, built assets and runtime configuration. Readiness uses no session and
returns 503 without connection details when dependencies fail. It does not prove
worker/scheduler progress or external mail delivery; exercise those separately.

Reference: [Compose dependency readiness](https://docs.docker.com/compose/how-tos/startup-order/).

## 4. Start, replace, and return to an image

```sh
./scripts/release/build.sh tabletop-supply:MY_RELEASE
./scripts/release/init.sh tabletop-supply:MY_RELEASE  # first setup only
./scripts/release/deploy.sh tabletop-supply:MY_RELEASE
./scripts/release/compose.sh exec -T web php artisan db:seed --force --no-interaction # first fictional catalogue only
./scripts/release/compose.sh ps
```

Use dedicated `agenttest` and `agentadmin` identities for manual release testing,
created explicitly in this separate database using the ignored local credentials.
The production environment intentionally refuses `demo:admin`; no production
image automatically seeds users or weak default passwords.

`deploy.sh` takes a per-project `flock` lock, validates the configuration/image,
starts a healthy database, stops queue/scheduler/web writers, runs migrations
**once** in a temporary tools container, checks readiness, then starts the new
web/worker/scheduler. Failure leaves application services stopped for inspection;
it does not automatically roll back a potentially changed schema. Take a backup
before a schema-changing release. This local procedure has a short outage.

On success `.env.release` stores the exact local image ID, with current/previous
IDs in `.release/`. An unchanged invocation restarts a stopped stack using the
same package. Supplying another image replaces application containers, not volumes.
The worker gets SIGTERM, a 90-second shutdown allowance, a 70-second default
job timeout, and a 120-second reservation retry interval; mail/image jobs have
60-second timeouts. PCNTL lets a worker finish its current job before exiting.
The single scheduler also handles SIGTERM and waits for active schedule runs.
Docker restart policies supervise these processes; there is no host worker.

After reviewing schema compatibility, return to the previously tested package:

```sh
./scripts/release/deploy.sh "$(cat .release/tabletop-release.previous-image)"
```

This runs the same readiness procedure and never invokes `migrate:rollback`.
Keep immutable image tags for the releases you need; do not prune them. Image
replacement changes code/assets; it does not reverse migrations or recover data.
There is no GitHub deployment automation in Stage 8. Existing CI remains unchanged;
image build/runtime CI is Stage 9, automatic deployments Stage 12.

## 5. Runtime verification

`./scripts/release/verify.sh` checks the running release's actual HTTP endpoints,
readiness, compiled storefront/Filament assets, non-root user, PHP extensions,
storage link, absence of development artifacts/tools, and PostgreSQL port isolation.
It prints the packaged revision and basic counts without exposing credentials.
It is a runtime smoke check, not a substitute for browser or business-rule tests.
It also writes/removes controlled upload probes: PHP-like files (including mixed
case and PATH_INFO variants) must return 403, and an uploaded `.htaccess` must
not override server configuration. Testing caught and corrected an Apache rule
that covered the filesystem target but missed the `public/storage` symlink.

During this stage, native-browser testing under `agenttest` placed demo order
`TS-SQRGSFEA5KAN` (€29.00), verified the emptied cart, and captured its one queued
confirmation in the release Mailpit inbox. Under `agentadmin`, uploading an Aether
dice gallery image appended position 2 and completed its versioned WebP job.
Scheduler logs showed the minute task and a controlled eight-second queued
closure finished after SIGTERM, followed by worker exit 0 (no OOM kill).
Concurrent release invocation was refused by the per-project lock.

A controlled PostgreSQL stop produced `/ready` 503 with database/schema false,
while `/up` remained 200. Recreating PostgreSQL, web, worker and scheduler with
`up --force-recreate` retained the named volumes. Compare before/after users,
orders, inventory quantities, stock movements, delivery ledger and SHA-256 hashes
of all registered uploaded originals/derivatives. A private encrypted probe must
still decrypt to verify the same `APP_KEY` was retained. Test snapshots belong in
ignored `.release/evidence/`, not the repository.

## 6. Backup and isolated restore

```sh
./scripts/release/backup.sh                     # default: ignored .release/backups/
./scripts/release/restore.sh BACKUP_DIRECTORY tabletop-restore-practice 8081 8027
RELEASE_PROJECT=tabletop-restore-practice \
RELEASE_ENV_FILE="$PWD/.release/restores/tabletop-restore-practice.env" \
./scripts/release/verify.sh
```

Backup shares the deployment lock, records which application services are running,
stops all three writers gracefully, takes a PostgreSQL custom-format dump and a
`storage/app` archive, and resumes the previously running services even on failure.
The dump/archive are checked for readable structure. A private, checksummed bundle
also contains runtime configuration (including `APP_KEY`), the exact image ID and
creation metadata. Files are mode 600 inside a private directory. These backups
contain secrets/customer data; keep them outside Git and copy them off-machine.
The local backup is not encrypted at rest by this script. Apply appropriate
encryption/access controls when moving it elsewhere.

Restore checks SHA-256 sums first and accepts only a **new** `tabletop-restore-*`
project with no existing containers, volumes or configuration. It creates separate
PostgreSQL/uploads volumes, restores the database in one transaction, restores
files, checks readiness against the archived image without migrating, and starts
web only. It preserves the application key but assigns separate HTTP/inbox ports
and a per-project session cookie. SMTP is redirected to the restore's Mailpit,
with source provider URL/credential overrides cleared. Worker and scheduler stay
stopped: restored pending jobs and uncertain email records need review before
explicitly starting them. Use only trusted backup bundles; checksums detect
accidental changes, not a malicious replacement of both archive and manifest.

The application image must still exist locally. Retain it separately with
`docker image save IMAGE -o IMAGE_ARCHIVE.tar` / `docker image load -i IMAGE_ARCHIVE.tar`
for off-machine recovery. Stage 9 supplies short-lived image downloads; Stage 10
introduces the ECR registry. Do not assume a database backup also archives the
image or that rebuilding a mutable tag
produces the same bytes. The PHP/Node/Composer base images are digest-pinned;
refresh those deliberately for security updates and re-test.

A restore is not an in-place rollback. New data written after the backup is absent
from it; the source stack is left intact. After review, an operator can deliberately
switch traffic to a restored environment. Migration rollback is never automatic.

Stop the isolated restore after inspection while keeping its volumes/config:

```sh
RELEASE_PROJECT=tabletop-restore-practice \
RELEASE_ENV_FILE="$PWD/.release/restores/tabletop-restore-practice.env" \
./scripts/release/compose.sh down
```

Reference: [PostgreSQL dump/restore](https://www.postgresql.org/docs/16/backup-dump.html).

## Verified results and limits

- Linux Docker Desktop/WSL pull/run check passed; release image boots Apache as
  UID 33 with the required PHP extensions, production vendor dependencies,
  compiled storefront/Filament assets and no host secrets or Node/Composer runtime.
- Native-browser customer checkout and admin upload passed. Order
  `TS-SQRGSFEA5KAN` and the appended gallery image remain visible in the release
  database. One confirmation was captured and the image job reached `ready`.
- Worker finished an in-flight diagnostic job after SIGTERM and exited 0;
  scheduler logs showed minute executions. Concurrent release operations refused.
- Database outage returned readiness 503 / liveness 200. Forced container
  replacement retained users, orders, inventory, delivery state, uploaded-file
  SHA-256 hashes and an encrypted probe decrypted with the unchanged application key.
- Custom-format database plus file/config backup restored into
  `tabletop-restore-stage8` with matching snapshots. Existing targets, the source
  project and corrupt checksums were rejected. The restore inbox remained empty
  and worker/scheduler were not started.
- Upgrade from the first rehearsal image to clean `stage8-r2`, return to the
  previous image, and redeployment all passed readiness with identical business
  snapshots. The final image is separately tagged with its clean Git commit SHA.
- Five focused readiness tests cover success, missing compiled files, database
  failure without leaked errors, pending migrations, and invalid encryption keys.
  The existing full PHP suite and CI browser checks remain required.
  Final local PHPUnit result: 173 tests / 1,691 assertions, all passed; fresh-cache
  Pint passed. Frontend production builds passed inside the image build.

This demonstrates compatible **application** rollback and isolated data recovery,
not arbitrary reversal of database migrations. The isolated restore may be shut
down after inspection; its named volumes and private configuration remain.
Stage 8 backup retention remains manual, on local storage. Stage 9 adds tested
image archives in CI; see `docs/STAGE9.md`. There is no AWS resource, public HTTPS,
automatic deployment or registry publishing yet.
