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
