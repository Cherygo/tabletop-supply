# Stage 12 — deliberately triggered deployments

## Part 1: reusable server command

`scripts/server/deploy.py` implements the server side of deployment. The first
part originally added local/CI verification only. It was subsequently installed
and exercised on EC2 through the guided human-triggered release recorded below.
The resource inventory remains in [STAGE11.md](STAGE11.md).

The revised route verifies/promotes a successful main CI artifact into ECR and
invokes this command using the existing human-authenticated SSM access. GitHub
OIDC is deferred under the retained Free Plan.
An operator must approve the source/artifact before invoking the command: cached
digest/revision checks alone do not prove that CI passed or that code is safe.

### Invocation after reviewed installation

The existing server has the reviewed `deploy.py`, `recovery.py`, `config.py`,
`compose.server.yaml` and proxy configuration together; installation was verified
on 6 November 2026. The command shape is:

```sh
cd /opt/tabletop-supply
sudo python3 scripts/server/deploy.py \
    --image ECR_REPOSITORY_AT_SHA256_DIGEST \
    --revision FULL_SOURCE_COMMIT \
    --expect-current CURRENT_ECR_REPOSITORY_AT_SHA256_DIGEST \
    --deployment-id UNIQUE_RELEASE_ID
```

The uppercase values are placeholders, not literal commands to run now.

- `sudo` permits Docker access and reading private server settings/backups.
- `--image` selects a **cached** digest from this project's ECR repository; tags,
  another repository and an absent image are rejected. Pull/authentication comes
  before this command in later parts.
- `--revision` must be the full 40-character source commit matching the target's
  OCI revision label. Platform must be Linux amd64.
- `--expect-current` is the expected current digest. If another release happened
  first, the command refuses the stale request before stopping services.
- `--deployment-id` identifies one request, for example `release-123-attempt-1`.
  Reuse it with identical arguments only to verify a successful deployment.

`SERVER_PROJECT` defaults to `tabletop-server`; `SERVER_ENV_FILE` defaults to
the checkout's `.env.server`. Only dedicated `tabletop-server[-NAME]` projects
are accepted. The production CLI has no Compose-overlay or insecure-TLS option.
The script ignores ambient application/database/Compose/proxy variables, using
the private settings file. Docker client connection settings remain available.

### What runs, in order

1. Take the same host `flock` used by backups. Refuse an incomplete deployment or
   a reused ID with different arguments. An already successful request performs
   live revision/readiness/HTTPS checks and returns without restarting, migrating
   or backing up again. It cannot silently redeploy a release since replaced.
2. Validate production configuration, cached target identity, existing application
   images/settings, infrastructure health and named data-volume mounts. Refuse
   running tools containers and changed/removed historical migration files.
   New migrations are allowed; their compatibility still requires code review.
3. Persist an incomplete-operation marker, close the proxy, and gracefully stop
   web/worker/scheduler. The database and private inbox stay running.
4. Take and verify a consistent PostgreSQL/uploads/settings backup under the same
   lock. Because all application writers were already stopped, the backup helper
   does not resume them between the backup and migration.
5. Atomically change only the `RELEASE_IMAGE` line, preserving other settings,
   mode 600 and ownership. Refuse settings edited during the operation.
6. Run `php artisan migrate --force --no-interaction` once in a named, temporary
   tools container. Start healthy web, run `release:check`, restart worker and
   scheduler, and verify all three actual image IDs/revisions/settings/mounts.
7. Start the proxy and verify HTTPS `/ready` with normal certificate validation.
   Persist current/previous image records and success, then remove the marker.

This procedure has a maintenance outage. It does not build images, seed the
database, restore a backup, reverse migrations, change infrastructure images or
delete volumes. It requires an existing, healthy initialized server, not a first
deployment or a general repair command.

### Records and failures

Private records live under `.release/deployments/PROJECT/`:

- `ID.json`: requested image/revision/current-image guard, timestamps, phase,
  backup directory and success/failure/cleanup status.
- `ID/command-N.log`: command diagnostics. Successful configuration/inspection
  JSON is kept in memory; errors can contain private data and stay in mode 600
  files. Do not upload these files indiscriminately to GitHub/SSM logs.
- `incomplete.json`: an operation entered maintenance and has not completed.

The existing `.release/PROJECT.current-image`, `.previous-image` and
`.last-image-change` records are updated only after the new release passes.
If a write fails, inspect both the journal and actual containers/settings; no
multi-file transaction is claimed for those summaries.

Preflight failure leaves application services unchanged. Failure or handled
interruption after maintenance begins attempts to stop proxy and application
writers; a surviving migration container is stopped too. The record distinguishes
failed cleanup from confirmed shutdown. Database, volumes, selected settings and
backup remain for inspection; there is **no automatic image/schema rollback**.

A crash/SIGKILL can leave `status: running`. The persistent incomplete marker
blocks another deployment and the backup CLI even after the process lock is
released. Do not blindly retry, remove the marker or restart services: inspect
the recorded phase, running tools, migration history, private diagnostics,
deliveries and actual image/settings first. A Docker/host failure can prevent
cleanup; the marker is a review gate, not proof that every process stopped.
It is enforced by these reviewed CLIs, not by raw Docker commands or older
installed script versions; operators must respect it during manual repairs too.

After a reviewed repair under the project lock, an operator may archive/remove
the marker and choose a new deployment ID. Reusing a failed ID is refused.
Reopening traffic requires compatible application/schema readiness. Retained
older images from Stage 11 predate a privacy fix and must not be exposed publicly.
Never substitute `migrate:rollback` for application-image recovery.

Backups created here are **on-instance only**, with no automatic retention or
off-instance upload. Keep a verified private off-instance copy before a
schema-changing release, using [SERVER_RECOVERY.md](SERVER_RECOVERY.md). Review
disk usage and retention; this command never prunes existing backups or images.
Off-instance automation, external mail and general observability remain later
work. HTTPS readiness does not itself prove that a new shopping journey or a
background job succeeded.

### Verification

```sh
python3 -m unittest discover -s tests/infrastructure -p 'test_*.py'
python3 -u scripts/server/rehearse-deploy.py LOCAL_TEST_IMAGE
```

The offline tests cover stale requests, invalid inputs, lock exclusion, changed
migrations/settings/volumes, private diagnostics, successful repeats and failures
before/after maintenance. The real rehearsal generates a new
`tabletop-server-test-deploy-*` project, fixture images, PostgreSQL and loopback
HTTPS on ports 18084/18444 with an explicitly trusted internal CA. Its internal
test adapter substitutes fixture tags and loopback TLS; these overrides are not
reachable through the production command.

The rehearsal adds a real migration, verifies the previous-image backup and
preserved customer/upload/key, repeats a successful request without replacing web
or changing migration history/backups, then runs a deliberately failing migration.
It verifies stopped writers/public access, a running database, a failure record
and refusal of a subsequent request. A tools-only read also verifies that the
customer/upload/key survived the failed migration. Only its own generated resources are removed.
Release CI runs this before exporting the tested application image.

## Free Plan direction and step 3

The user chose to keep the managed AWS Free Plan on 31 October 2026. GitHub OIDC
and the GitHub-hosted AWS deployment route are deferred; preparation remains in
draft PR #13 and is not merged. Do not upgrade or activate advanced account
features. This is an observed restriction of the current managed project, not a
general statement that CD is a paid-only concept.

Step 3 now uses [the local release command](LOCAL_RELEASE.md) to select a green
main CI artifact, verify its GitHub ZIP digest and image identity, and publish
through the existing scoped human-login profile. `prepare` makes no AWS calls;
`publish` explicitly changes ECR only. It does not deploy EC2 or require OIDC.

## Verified cloud release — 6 November 2026

| Item | Verified value |
| --- | --- |
| Main source / CI run | `b6d4c990d6ce26f94732bd8d298c53652f0c3346` / [42238677797](https://github.com/Cherygo/tabletop-supply/actions/runs/42238677797) |
| Current ECR digest | `sha256:efb254e68dca02746ecd801048cdc9622770f30fea062d9c85301a95739a7519` |
| Portable CI configuration digest | `sha256:2e0970fed0375201d97601335f44313734964066302eb7db1df720c4d74f86f8` |
| Previous fixed ECR digest | `sha256:1d7be3bcb33ecfd193cae758d36abb1dbf4fd1a94ce4851ce06114f3ce924ebf` (`eb9b289`) |
| Deployment ID | `release-42238677797-attempt-1` |
| User-submitted SSM command | `ff2f819c-ce5a-467c-b0f5-2bb0e51130d7` — Success |
| Independent read-only verification | `3f2614b6-b2d1-4bb1-8ca5-6d8418c0ea19` — Success |
| Verified private on-instance backup | `/opt/tabletop-supply/.release/server-backups/20261106T155323Z-fige8m_q` |

The user triggered the prepared SSM request locally using the existing human
profile. EC2 pulled the exact digest using its runtime role and temporary Docker
credentials. The deployment entered maintenance, took/verified a private backup,
changed only the image setting, ran the serialized migration command, replaced
web/worker/scheduler and reopened the proxy after HTTPS checks. Migration output
confirmed nothing was pending. No schema rollback, seeding, restore or data-volume
replacement occurred. This operation had a brief maintenance outage.

Independent verification matched all three application processes to the tested
revision/digest, checked named volume mounts, reverified the backup, compared
current settings byte-for-byte to the saved settings with only `RELEASE_IMAGE`
replaced, and checked mode 600. The success journal was complete, the marker was
absent, current/previous records matched and the exact temporary auth directory
was removed. PostgreSQL/Mailpit containers were retained. Raw records/logs and
backups remain private under ignored `.release/` paths.

The user placed `TS-3RB8PROHYHQM`, confirmed its email and marked it fulfilled in
admin. Read-only SSM check `b4802c9b-9445-43a5-94d9-408fb9adb91c` independently
verified fulfilled status, one order email sent in one attempt, one matching
Mailpit capture and zero pending/failed jobs. The user reported that signed-out
Back navigation showed sign-in without order details, while retaining the order
reference in the address bar. Redirect/address cleanup is assigned to another
agent and is outside Stage 12; no authentication/UI change is made here.

The backup above remains on-instance; no off-instance copy of this new backup or
scheduled backup/retention automation is claimed. The earlier Stage 11 actual
off-instance restore remains recorded separately.

## Final live guard verification

The user-triggered exercise `d31ad60b-d795-44b1-a168-ed0f0ca2e3fd` passed:
the successful deployment repeated without mutation, and a new request with an
intentionally incorrect current-image guard refused before maintenance. Container
IDs/start times, private settings/key, migration history, backup directories and
the original success record were unchanged. The refusal retained its private
failed-preflight record; no incomplete marker remained and HTTPS stayed ready.

Independent status inspections returned `verified` for the live release
(`fbb6c52b-86aa-4a4c-98c0-87d51ce3b0af`, including backup verification) and
`refused` for `guard-wrong-current-42238677797`
(`29147f55-62c5-491d-96ca-46f8665a3b62`, with all live checks healthy).
See [the status/recovery runbook](RELEASE_STATUS.md#verified-guided-guard-exercise--6-november-2026)
for the checks, expected exit status and evidence boundaries.

## Delivery status under the revised manual-release approach

1. Complete: reusable server command and isolated deployment/migration-failure
   rehearsal, enforced by release CI.
2. Deferred: GitHub OIDC access; keep the Free Plan and existing human login.
3. Complete: local successful-main preparation/publication, exercised on run
   `42238677797`; the ECR digest/configuration were independently verified.
4. Complete: [guarded installation](SERVER_TOOLS.md) and user-triggered local
   SSM invocation deployed the selected image; independent checks passed.
5. Complete: [status summaries and recovery decisions](RELEASE_STATUS.md) are implemented,
   tested offline and exercised read-only against EC2. No automatic repair occurs.
6. Complete: happy-path release/shopping/email, live repeat/incorrect-current
   guard checks, independent current-health/refusal reports and the recovery
   runbook. Actual migration failure/recovery gates passed in disposable release
   CI, including merged-main run `42255004735` on `616e806`.

This is the implemented and cloud-verified scope of revised Stage 12. The final
evidence PR follows the normal required CI/review gates; it changes documentation
only and does not replace the deployed `b6d4c99` image. Unattended GitHub-hosted
AWS deployment, automatic rollback, scheduled off-instance backups, external mail
and broader observability are not added by this stage. The user keeps the Free
Plan; no account activation/upgrade or permanent AWS credential was introduced.

Docker's [`compose up` reference](https://docs.docker.com/reference/cli/docker/compose/up/)
documents recreation/wait/pull behavior; Python's
[`subprocess` reference](https://docs.python.org/3/library/subprocess.html)
documents argument-list execution and timeouts.
