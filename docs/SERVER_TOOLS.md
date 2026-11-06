# Guided installation of the Stage 12 server tools

The image publication and server-tool installation are separate operations.
Publishing an ECR image does not copy host scripts onto EC2. The release image
deliberately excludes `scripts/`; Docker does not update the host checkout.

`prepare-server-tools.py` prepares a reviewable SSM request locally. It makes
GitHub reads and reads tracked source files from the selected commit. It makes
**no AWS calls**. An operator submits the request separately using the existing
browser-backed human AWS profile. No OIDC, permanent credentials, new role or
custom SSM document is required.

## Prepare locally, after the installer PR is reviewed and merged

Use the reviewed checkout containing these scripts. Fetch main so Git can read
the source files belonging to the selected successful main CI run:

```sh
cd /home/cherygo/store-devops-recovery
git fetch origin
python3 scripts/release/prepare-server-tools.py --run 42238677797
```

Run `42238677797` tested source `b6d4c990d6ce26f94732bd8d298c53652f0c3346`,
whose image was independently verified in ECR at
`sha256:efb254e68dca02746ecd801048cdc9622770f30fea062d9c85301a95739a7519`.
The helper source may use another explicitly selected successful main run. The
same repository/workflow/job/main-history/artifact-retention checks used by the
publisher apply. No image download or Docker operation is needed to prepare
host scripts. An expired run's artifact is refused; choose a retained green main
run if necessary.

The preparer reads seven fixed file paths from the selected commit. The
installation engine comes from this reviewed checkout; its separate checksum is
included in the manifest. Review both the checkout and selected source. The
private output directory `.release/server-tools/RUN-ATTEMPT/` contains:

- `manifest.json`: source/run/artifact identity, destination instance, source
  file hashes and installation-engine hash.
- `install-request.json`: the complete AWS SSM request, containing source code
  compressed into a bounded Python command. It contains no server secrets.

These are local operational files, ignored by Git. Re-running preparation
recreates the request from the selected source; it does not trust an old manifest.

## Submit from the local WSL terminal

If needed, refresh the human login first:

```sh
BROWSER=wslview aws login --profile tabletop-supply --region eu-north-1
```

After reviewing the generated manifest/request, run:

```sh
aws ssm send-command \
    --profile tabletop-supply \
    --region eu-north-1 \
    --cli-input-json file:///home/cherygo/store-devops-recovery/.release/server-tools/42238677797-1/install-request.json \
    --query Command.CommandId \
    --output text
```

- `send-command` asks SSM Agent on the existing EC2 instance to run the prepared
  installation command as its privileged host user.
- `--profile` uses the browser-backed human account. The publisher role remains
  limited to ECR and is not used for server administration.
- `--region` selects the instance's region.
- `--cli-input-json file://...` reads the exact prepared request from disk;
  replace the path/run/attempt if preparation returned a different path.
- `--query` and `--output text` display only the command ID. This is a submission
  receipt, **not proof that installation succeeded**.

Return that command ID for a read-only result/checksum check before continuing.
The agent can inspect it with `ssm get-command-invocation`, then independently
compare the installed hashes. A timeout or lost result is an uncertain outcome:
check the first invocation and private server records before submitting again.

## What the installer changes

The request is fixed to instance `i-0cbc6b61ba83481fc` and directory
`/opt/tabletop-supply`. It uses the existing `tabletop-server` project lock.

1. Require existing private settings and refuse symlinks, a busy project lock or
   an incomplete operation marker.
2. Require the existing Compose server file, Caddyfile, config validator and
   Compose wrapper to exactly match the reviewed source. These files are checked,
   **not overwritten**. Refuse an unexpected existing deployment/recovery helper.
   The supported older backup helpers are the original Stage 11 version and its
   portable-image fix; other local changes require review.
3. Validate Compose configuration with the existing config validator. This
   resolves/checks settings privately; it starts no service and pulls no image.
4. Save the previous helper files under the private installation record. Set the
   same persistent incomplete marker used by deployment and backup commands.
5. Atomically install `scripts/server/recovery.py`, `scripts/server/deploy.py`
   and `compose.recovery.yaml` as mode 644 files. Preserve existing ownership;
   new files use the server-directory owner. Install the backup helper first so
   its marker guard is active before the remaining replacements.
6. Recheck every source/configuration hash and unchanged settings bytes,
   permissions and ownership; validate configuration again, record success and
   remove the marker.

The installer never edits `.env.server`, starts/stops containers, downloads an
image, migrates a database, restores data or changes a volume. The live
application remains on its current image. It creates private installation
records/backups and the temporary operation marker only.

Repeating a successful request verifies the installed files and configuration
without rewriting helpers or duplicating backups. A changed/reused ID or
superseded installation is refused.

## Verified installation

On 6 November 2026 the user submitted command
`c1aec788-5ada-45be-a5ef-36c9259213cb`, which returned `installed` for helper
source `b6d4c99`. The installation engine came from merged PR #15 (`e23c43e`);
its post-merge main CI run `42244612558` also passed.

Independent read-only command `5bbfd991-dbec-4256-b9c1-87f81dc86d69` matched all
seven source/configuration file hashes, successful record, absent marker, mode
600 settings and healthy existing containers/HTTPS on the unchanged `eb9b289`
application image. A separate, later user-triggered request deployed `b6d4c99`;
see [STAGE12.md](STAGE12.md). Installation itself did not replace the application.

## Failure and interruption

Private records and original helpers live under
`.release/tool-installs/tools-RUN-ATTEMPT[.json|/]`. Installation is a sequence of
atomic file replacements, not an atomic multi-file transaction. A failure after
the marker is created leaves it and the evidence in place; it does not silently
restore older executable code. The running application is not restarted.

Do not deploy, start another backup, remove the marker or blindly retry a failed
installation. Inspect the record, helper hashes, saved originals, configuration
and running processes under the project lock first. A reviewed repair must make
the whole helper set consistent before archiving/removing the marker. Older
installed CLIs and raw Docker commands can bypass the marker; operators must
respect it too. Preparation/SSM errors suppress raw diagnostics so private
configuration does not enter SSM output.

The on-instance originals are an installation aid, not an off-instance database
backup. Installation does not implement image pull, a local SSM deployment
orchestrator, automatic recovery, release reporting or the final cloud exercise.

## Verification

```sh
python3 -m unittest discover -s tests/infrastructure -p 'test_server_tool_install.py'
```

The tests execute the real compressed request in a disposable filesystem with a
substituted root and configuration checker. They cover preservation of settings
and original helpers, successful repeats, unknown configuration/helper refusal,
lock exclusion, symlink/path refusal, private records, concurrent settings edits
and a controlled partial write failure that keeps the marker. No tests contact
AWS or the live application.
