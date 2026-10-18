# Stage 9 — release images in CI

Work is in progress on `feat/stage9-release-ci`. Stage 8 remains the local
release runbook; this stage adds automated verification, not deployment.

## Delivery and Git workflow

A branch records an independent line of commits. Small verified commits are
pushed to this feature branch. A pull request proposes merging those changes
into `main` and gathers the diff, discussion and CI checks in one place. It stays
draft while implementation is underway, then becomes ready for the user's
review. Opening a PR does not merge it or deploy the application.

1. Update CI actions and keep the existing application checks.
2. Build and boot the release image with isolated services.
3. Exercise shopping and background work against the packaged runtime.
4. Retain the tested image and failure diagnostics.
5. Verify the final CI run and finish this runbook and the PR description.

## CI foundation

The existing backend/frontend jobs use Ubuntu 24.04 explicitly, time limits,
current Node 24-based GitHub actions pinned to their release commit SHAs, and a
fresh Pint cache. Checkout does not retain credentials. Push/PR checks keep their
existing cancellation behavior; there are no deployment permissions or AWS
credentials in these jobs.

## Isolated runtime

The release job runs for pull requests and pushes to `main`, after the existing
jobs. Feature-branch pushes keep the application checks and update the PR's
release check; they do not also retain a duplicate image. It builds the final `linux/amd64` image
once with Buildx, and loads it into Docker without publishing. GitHub's build
cache reuses layers, while the commit SHA labels the resulting image. The
runtime uses the existing release Compose configuration and migration/readiness
scripts. There is no source bind mount or host PHP runtime.

`scripts/ci/release.sh` requires a unique `tabletop-release-ci-*` project. Its
private environment is always under `.release/ci/`; it refuses an existing
configuration, container or volume before initializing or seeding. Only these
disposable CI projects permit automated volume cleanup. Development and Stage 8
release volumes are outside this namespace. PostgreSQL has no published port.

The job captures service status, bounded container logs and readiness results on
failure. The diagnostic upload names specific files in the CI evidence directory;
the private environment, database data and uploads are not included.

## Behavior against the packaged application

`playwright.release.config.js` runs the existing shopping scenarios at desktop
and mobile sizes against the already-running release. It never invokes the host
browser server or resets its test database. A following background project pauses
the worker and inserts pending restock/image fixtures in `tabletop_supply_ci`.
The scheduler must discover them within 90 seconds. Resuming the worker must
produce two browser-order emails, one restock email, and real 480/960-pixel WebP
files served by Apache. Redelivering completed jobs must leave mail attempts and
the inbox unchanged. There must be no failed jobs.

The PHP helper is piped into the container from the checkout; tests/scripts are
excluded from the release image. It refuses databases other than the disposable
CI database and mail hosts other than Mailpit. Test accounts/data are fictional
and removed with the CI volumes.

## Tested image artifact

Only after all runtime/browser checks pass, `scripts/ci/export-image.sh` verifies
that web, worker and scheduler use the built image, and its revision matches the
checked-out commit. It saves that image, loads the archive back into Docker and
checks its identity again. This is an archive round trip, not a rebuild.

The `release-image-<commit>-<run>-<attempt>` artifact contains exactly:

- `image.tar.gz`: the Docker image, without runtime volumes or configuration.
- `image.json`: source commit, image tag/ID, platform, event and workflow URL.
- `SHA256SUMS`: checksums of the archive and metadata.

Image artifacts expire after **3 days** to bound storage while learning. Failure
logs/traces expire after **7 days**. Download an image before expiry if retaining
it longer; the later ECR milestone provides registry-based retention. There is
no registry push in Stage 9. Images target `linux/amd64`; a future ARM server
requires a separately built/tested artifact. Build attestations are disabled for
this Docker archive workflow; these checksums/metadata are not signed provenance.

Push runs identify the actual branch commit. Pull-request runs normally check
GitHub's temporary merge commit (the proposed combination with `main`), so their
image SHA can differ from the feature branch's head SHA. The metadata records the
commit actually built. A merge into `main` will trigger its own CI run.

To inspect a downloaded artifact without rebuilding:

```sh
sha256sum --check SHA256SUMS
cat image.json
docker image load --input image.tar.gz
```

Compare the loaded image ID and revision with `image.json` before using it with
the Stage 8 release commands. The archive carries code/dependencies/assets;
runtime secrets, `APP_KEY`, PostgreSQL and uploads remain separate.

Action versions were checked on 19 October 2026 against the official
[checkout](https://github.com/actions/checkout),
[setup-node](https://github.com/actions/setup-node) and
[upload-artifact](https://github.com/actions/upload-artifact) repositories.
