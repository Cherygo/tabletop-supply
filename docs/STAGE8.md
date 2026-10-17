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
