# Stage 9 — release images in CI

Implemented on `feat/stage9-release-ci` and proposed for `main` through
[PR #1](https://github.com/Cherygo/tabletop-supply/pull/1). Check its current CI
results before merging. Stage 8 remains the local release runbook; this stage
adds automated verification, not deployment.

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
release check; they do not also retain a duplicate image. It builds the final
`linux/amd64` image once with Buildx, and loads it into Docker without publishing.
GitHub's build cache reuses layers, while the commit SHA labels the resulting image. The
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
CI database, mail hosts other than Mailpit, and mismatched application URLs. The
browser configuration runs this guard before any shopping mutations and uses
only the expected loopback port. Test accounts/data are fictional
and removed with the CI volumes.

## Tested image artifact

Only after all runtime/browser checks pass, `scripts/ci/export-image.sh` verifies
that web, worker and scheduler use the built image, and its revision matches the
checked-out commit. It saves that image, loads the archive back into Docker and
checks its identity again. This is an archive round trip, not a rebuild.

The `release-image-<commit>-<run>-<attempt>` artifact contains exactly:

- `image.tar.gz`: the Docker image, without runtime volumes or configuration.
- `image.json`: source commit, image tag/ID, portable configuration digest,
  platform, event and workflow URL.
- `SHA256SUMS`: checksums of the archive and metadata.

Image artifacts expire after **3 days** to bound storage while learning. Failure
logs/traces expire after **7 days**. Download an image before expiry if retaining
it longer; the later ECR milestone provides registry-based retention. There is
no registry push in Stage 9. Images target `linux/amd64`; a future ARM server
requires a separately built/tested artifact. Build attestations are disabled for
this Docker archive workflow; these checksums/metadata are not signed provenance.

The `main` push run identifies the actual commit on `main`. Pull-request runs check
GitHub's temporary merge commit (the proposed combination with `main`), so their
image SHA can differ from the feature branch's head SHA. The metadata records the
commit actually built. A merge into `main` will trigger its own CI run.

To inspect a downloaded artifact without rebuilding:

```sh
sha256sum --check SHA256SUMS
cat image.json
python3 /path/to/store-devops/scripts/release/verify-image.py .
```

The verifier loads the archive and compares its checksums, revision, platform
and configuration digest before use with the Stage 8 release commands. It needs
Python 3.11+ and temporary disk space for one uncompressed image save. The archive
carries code/dependencies/assets; runtime secrets, `APP_KEY`, PostgreSQL and
uploads remain separate.

The Docker image ID, archive checksum and GitHub artifact digest identify
different things. `image_id` records CI's engine identity. Classic Docker and
Docker Desktop's containerd store exposed different IDs after our import even
though the raw image configuration was identical. `image_config_digest` hashes
that configuration (including its filesystem-layer identities), and the verifier
compares it with the loaded image's actual saved configuration. Checksums cover
the saved files. A registry manifest digest will be recorded
when publishing to ECR in the later AWS milestone.

## Reproduce locally

Use a clean checkout with Docker/Compose, Node and the Playwright browser runtime.
Choose an unused project name/ports. These commands create only disposable CI
data; the last command removes that project's database/uploads.

```sh
export RELEASE_PROJECT="tabletop-release-ci-local-$(date +%s)"
export RELEASE_IMAGE="tabletop-supply:$(git rev-parse HEAD)"
export RELEASE_HTTP_PORT=18080
export RELEASE_MAIL_PORT=18026
docker build --provenance=false --build-arg RELEASE_SHA="$(git rev-parse HEAD)" -t "$RELEASE_IMAGE" .
npm ci
npx playwright install chromium
./scripts/ci/release.sh start
./scripts/ci/release.sh verify
npx playwright test --config playwright.release.config.js
./scripts/ci/export-image.sh
./scripts/ci/release.sh logs
./scripts/ci/release.sh stop
```

If a check fails, collect logs before stopping. Generated environments/evidence
live under ignored `.release/ci/`, image archives under `.release/artifacts/`.
Do not upload environment files or treat the disposable database as a backup of
your development/release data. The ordinary host browser configuration still
resets `tabletop_supply_test`; never run it alongside PHPUnit.

## Read CI and review the PR

The PR's **Commits** tab shows the incremental work; **Files changed** shows the
combined proposed change; **Checks** shows its current results. Opening a PR
does not copy the code into `main`. A merge adds the approved changes to `main`.
Keeping the individual commits with a merge commit makes this first exercise's
delivery history visible; a squash merge would combine them into one commit.
The PR is left open for the user's review, with no automatic merge.

Use the release workflow run's **Artifacts** section to download the image or
failure diagnostics. The job summary records the source/image identity.
Superseded checks can be cancelled when another commit arrives; cancellation is
not a successful check. A final passing run is required before stage completion.

- Build failures: inspect the build step; no container logs exist before startup.
- Migration/readiness failures: inspect `containers.log` and `readiness.json`.
- Browser failures: inspect the HTML report, error context and retained trace.
- Background failures: inspect `background.json`, worker/scheduler logs and the
  test's assertion (scheduler discovery, SMTP delivery, WebP output or duplicate work).
- Archive failures: inspect export/load output and the revision/identity checks.

Local verification covered all five release Playwright checks, runtime readiness
and upload protection, archive save/load and checksum verification, fresh-cache
Pint, and refusal of non-CI projects, an existing CI environment and a mismatched
URL. CI additionally runs the existing PHPUnit, migration and host browser suite.
An imported CI image also passed configuration-digest verification on Docker
Desktop despite its different engine ID. Corrupt metadata and an incorrect
configuration digest were rejected before Docker import.
This is a focused smoke suite: exhaustive admin UI coverage, image security
scanning/signing, public HTTPS and cloud delivery are outside Stage 9.

Action versions were checked on 19 October 2026 against the official
[checkout](https://github.com/actions/checkout),
[setup-node](https://github.com/actions/setup-node) and
[upload-artifact](https://github.com/actions/upload-artifact) repositories. Build
configuration follows the official [build action](https://github.com/docker/build-push-action)
and [cache guidance](https://docs.docker.com/build/ci/github-actions/cache/).
