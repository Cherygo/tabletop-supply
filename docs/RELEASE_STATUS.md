# Release status and deliberate recovery

Stage 12 keeps the human AWS login and manual release trigger. GitHub Actions
builds/tests the application; it does not deploy it. This command inspects a
selected deployment and returns a local summary with a next action. It does not
restart services, edit settings, migrate, restore, roll back or remove a marker.

## Inspect the deployed release locally

From the reviewed checkout in WSL:

```sh
python3 scripts/release/status.py \
    --deployment-id release-42238677797-attempt-1 \
    --command ff2f819c-ce5a-467c-b0f5-2bb0e51130d7 \
    --verify-backup
```

- `--deployment-id` selects the private deployment journal on the server.
- `--command` is the original SSM deployment command ID. It is optional; when
  supplied, its status is reported separately from current server health. A
  successful SSM command alone does not prove that a release was deployed.
- `--verify-backup` rechecks backup file permissions, checksums, archive safety
  and its previous-image identity. This reads the private backup on EC2; it does
  not download its contents or prove an actual restore. Large backups take time.
- `--profile` defaults to the existing human profile `tabletop-supply`, which
  must resolve to account `988038089335`. The scoped ECR publisher profile has no
  server-administration permission and is not used here.

If the browser-backed login expired, use the existing `aws login` procedure in
[LOCAL_RELEASE.md](LOCAL_RELEASE.md). No new role, permanent key or OIDC setup is
needed.

The command submits a **read-only inspection** through `AWS-RunShellScript` to
the fixed EC2 instance. The inspection code travels in the request; it does not
need installing on the host. It opens the existing project lock read-only and
refuses to inspect a changing deployment if another operation holds the lock.
It checks the journal/marker, actual container images/revisions, named volume
mounts, private configuration consistency, application readiness and HTTPS.
Storage readiness may use the application's normal temporary write/read probes.
It creates no persistent server records or business data.

Only selected operational fields leave the server. Resolved environment values,
customer/order data, mail addresses, dumps, raw command output and private
diagnostics are excluded. Infrastructure containers report running/health/ID;
application containers also report their digest and source revision. The helper
does not load a missing backup, execute an old release or launch tools containers.

## Summary and uncertain outcomes

The inspection command ID is printed immediately to stderr and saved locally.
JSON stdout and a private `.release/status/INSPECTION_ID/summary.json` contain
the original command status, current report, observation time and recommended
action. These files are ignored by Git. Exit status is `0` only for `verified`;
other completed/pending states use `2`, and command/identity errors use `1`.

| State | Meaning and action |
| --- | --- |
| `verified` | The selected successful journal matches the current healthy release. Complete the shopping/background smoke checks. Backup verification is explicit in `report.backup.verified`. |
| `busy` | Another project operation holds the lock. Check later; do not resubmit a deployment. |
| `inspection-pending` | SSM has not returned the inspection result within the local wait. Resume the same inspection ID. |
| `refused` | Deployment failed before maintenance; the current server is healthy. Inspect private preflight diagnostics and correct the request using a new ID. |
| `recovery-required` | A marker or failed maintenance needs operator review. Preserve data, backups and evidence; never blindly restart or undo schema. |
| `superseded` | This journal succeeded previously, but another release is selected now. Inspect that release. |
| `unhealthy` | A successful journal does not match healthy live processes/readiness now. Investigate actual state. |
| `unknown` | No valid journal was found. SSM success is insufficient evidence of deployment. |
| `review-required` | Evidence conflicts, a running journal has no active lock owner, or requested checks are missing. Review before retrying. |
| `inspection-failed` | The inspection could not finish. Check access and its SSM result; no repair was attempted. |

The local wait is bounded to 90 seconds; the server inspection has a 180-second
SSM execution limit. A timeout, cancellation or lost connection is not success.
Resume without submitting another inspection:

```sh
python3 scripts/release/status.py \
    --deployment-id release-42238677797-attempt-1 \
    --command ff2f819c-ce5a-467c-b0f5-2bb0e51130d7 \
    --inspection-command INSPECTION_COMMAND_ID \
    --verify-backup
```

Use the ID printed by the first invocation. Resuming cannot add checks that the
original inspection omitted: if that inspection did not verify the backup, start
a fresh inspection with `--verify-backup`. Do not resubmit the deployment just
because the status command timed out. Local summaries are observations, not
immutable audit records; inspect fresh state before a recovery decision.

## Recovery decision procedure

1. Establish the original SSM result and current status. Confirm which instance,
   deployment ID, image and source revision were requested. A pending command may
   still be working; do not compete with it.
2. For preflight refusal, inspect its private `command-N.log` files and journal.
   The deployment command did not enter maintenance. Correct the actual reason
   (for example a stale current-image guard); use a new ID for a corrected request.
3. For failed/interrupted maintenance, inspect the marker, journal phase,
   cleanup flag, actual running processes/tools, migration table and pending or
   uncertain mail deliveries under the project lock. Keep public access and
   application writers closed while schema compatibility is uncertain. A cleanup
   flag is not a substitute for observing the running processes after a host fault.
4. Preserve the verified backup, key, private settings and all data volumes.
   Copy the backup off-instance privately as described in
   [SERVER_RECOVERY.md](SERVER_RECOVERY.md); never put dumps or secret-bearing
   diagnostics into GitHub/SSM output. No automatic backup retention is configured.
5. Choose a reviewed repair. Prefer a compatible forward fix. An application-image
   rollback is appropriate only after checking migration/schema and business-data
   compatibility; it never undoes a migration. Restore into a new isolated project
   to inspect a backup, not over the live database. Never use `migrate:rollback`
   or automatic data restore as a generic failed-release response.
6. After repairing and verifying the helper/settings/schema/process state under
   the project lock, archive/remove the marker deliberately and choose a new
   deployment ID. Never reuse a failed ID or delete its journal to make it pass.
   Reopen traffic only after readiness/HTTPS and smoke checks succeed.

The previous fixed image from Stage 11 (`eb9b289`) remains retained. Older
`b850c72b`/`202fd8c` images predate an authentication-history fix and must not be
served publicly. A retained image is not proof of schema compatibility.

## Verified guided guard exercise — 6 November 2026

The user submitted SSM command `d31ad60b-d795-44b1-a168-ed0f0ca2e3fd`; it
completed successfully. The exercise invoked the existing reviewed `deploy.py`
with these two requests:

1. Repeat successful ID `release-42238677797-attempt-1` with exactly its original
   image/revision/current-image arguments. It returned already deployed and
   verified, with no new migration, backup or restart.
2. Use new ID `guard-wrong-current-42238677797`, the same target image, and an
   intentionally incorrect `--expect-current` digest ending in 64 zeroes. It
   refused at the configured-image check before maintenance. This digest was a
   guard input, not an image selected or pulled for deployment.

The wrapper compared all six container IDs **and start times**, settings bytes/
ownership/permissions, PostgreSQL migration history, backup directory names and
the original success journal before/after. All were unchanged. The refusal
journal recorded `failed`/`preflight`, `maintenance_started: false`,
`migration_started: false` and successful cleanup. There was no incomplete marker
and HTTPS remained ready. Only the expected private refusal evidence was added.

Fresh independent inspections confirmed both outcomes:

| Inspection command | Selected journal | Result |
| --- | --- | --- |
| `fbb6c52b-86aa-4a4c-98c0-87d51ce3b0af` | Successful release | `verified`; all five check groups and the backup passed; container IDs matched the pre-exercise observation |
| `29147f55-62c5-491d-96ca-46f8665a3b62` | Incorrect-current request | `refused`; failed preflight flags confirmed, all five live check groups passed, no marker |

The refusal report's exit status `2` is expected. The overall verification SSM
command succeeded because it checked for that refusal explicitly. Raw SSM
results, request scripts and local summaries remain private in ignored
`.release/` paths; no dump, private setting or customer record is committed.

Actual migration failure, stopped writers/proxy, retained database/customer/upload/key,
persistent marker and retry refusal are exercised in the disposable release-CI
rehearsal. This also passed in merged-main CI
[42255004735](https://github.com/Cherygo/tabletop-supply/actions/runs/42255004735).
No deliberately failing migration was run on the live shop. These checks finish
the cloud verification for the revised manual-release scope. Required PR CI
still applies to the final documentation/evidence commit.

## Verification

Offline tests cover current/live failure differences, locks, markers, preflight
refusal, interrupted records, replaced releases, missing/invalid backups,
redaction, same-account access, pending/resumed/failed inspections, propagation
lag and mismatched IDs. The real compressed inspection also executes against a
disposable host adapter. A live read-only inspection on 6 November 2026 returned
`verified` with all five check groups and the private backup verified; its SSM ID
was `67ec7b56-20d8-4783-a4dc-a26c597f314a`.

```sh
python3 -m unittest discover -s tests/infrastructure -p 'test_release_status.py'
```
