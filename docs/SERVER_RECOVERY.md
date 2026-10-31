# Server backup and isolated recovery

These tools belong to Stage 11. They do not deploy a new application image or
change the live server until the operator explicitly runs the backup command.
Backup does not change the selected application image. Actual cloud backup,
off-instance restore and maintenance-only image rollback evidence is recorded in
[STAGE11.md](STAGE11.md). Do not use the local `scripts/release/restore.sh` for a
server backup.

## What is saved

`python3 scripts/server/recovery.py backup` validates server configuration and
acquires the same project lock as manual release operations. It verifies that
the configured image matches the deployed web container, then gracefully stops
web, worker and scheduler. PostgreSQL stays running and Caddy briefly returns a
backend error while application writes are stopped.

The private backup directory contains:

- `database.dump`: PostgreSQL custom-format export, checked with `pg_restore --list`.
- `uploads.tar.gz`: all of `storage/app`, including originals, optimized images,
  private import files and other application-managed files.
- `runtime.env`: the original private server configuration, preserving APP_KEY,
  database credentials, hostname and release digest.
- `manifest.json`: source project, creation time, application/infrastructure image
  references and a portable application image-content fingerprint.
- `SHA256SUMS`: checksums of the other four files.

Application writers resume in a `finally` block, including if dumping, archiving
or validation fails. Only services running before the backup are resumed.
A backup is published by directory rename only after validation succeeds.
Do not edit server settings, run administrative tools or perform other writes
outside the stopped application while the backup is in progress.

Backups are **not encrypted at rest by this tool**. Directories are mode 700,
files mode 600. They contain credentials and customer data: keep them outside
Git, web roots, public buckets, CI artifacts and shared folders. Checksums detect
accidental corruption, not malicious replacement. Restore only trusted backups.
Use encrypted local storage for retained copies if required; do not confuse file
permissions with encryption.

The archive does not contain Docker images, operating-system configuration or
Caddy's certificate volumes. Retain the tagged ECR image and reviewed deployment
files separately. The live Caddy volumes remain untouched; recovering onto a new
server requires restoring networking/proxy configuration and obtaining a new
certificate. This is application-data recovery, not an EC2 disk image.

## Guided production backup

First install the reviewed tooling on the server using the existing controlled
file-transfer procedure; this does not require an application rebuild. Then in
Session Manager:

```sh
cd /opt/tabletop-supply
sudo python3 scripts/server/recovery.py backup
```

The command prints the completed backup directory. Substitute that actual path
for `BACKUP_DIRECTORY` below (the capitalized text is a placeholder):

```sh
sudo python3 scripts/server/recovery.py verify BACKUP_DIRECTORY
sudo python3 scripts/server/recovery.py pack BACKUP_DIRECTORY \
    /opt/tabletop-supply/.release/exports/server-backup.tar.gz
```

`verify` checks permissions, checksums and upload archive members without starting
services. `pack` creates a private transport archive and prints its SHA-256.
Existing output files are preserved; choose a new name for subsequent backups.
Do not paste `runtime.env` or archive contents into chat.

With the Stage 12 tooling installed, the backup CLI refuses an incomplete
deployment marker. Follow [the deployment recovery notes](STAGE12.md#records-and-failures)
before taking another backup; do not discard that marker to bypass the review.

Check the public `/ready` endpoint and normal shopping pages afterward. A backup
that exists only on the source instance does not provide disaster recovery.

## Copy off-instance using Session Manager

Use an authenticated SSM port-forwarding session, not a public download URL. This
needs the AWS Session Manager plugin on the local computer and the existing
human CLI profile. No inbound SSH or new security-group rule is needed.

In a Session Manager terminal on EC2, temporarily serve **only** the private
backup directory on loopback:

```sh
sudo python3 -m http.server 18090 --bind 127.0.0.1 \
    --directory /opt/tabletop-supply/.release/exports
```

This terminal stays occupied until Ctrl+C. In a local WSL terminal:

```sh
aws ssm start-session --profile tabletop-supply --region eu-north-1 \
    --target i-0cbc6b61ba83481fc \
    --document-name AWS-StartPortForwardingSession \
    --parameters '{"portNumber":["18090"],"localPortNumber":["18090"]}'
```

Keep that forwarding session open. In another local WSL terminal, from the
reviewed recovery checkout:

```sh
umask 077
mkdir -p .release/off-instance
curl --fail --silent --show-error --output .release/off-instance/server-backup.tar.gz \
    http://127.0.0.1:18090/server-backup.tar.gz
sha256sum .release/off-instance/server-backup.tar.gz
```

Compare the hash with `pack`'s server-side result before unpacking. The tunnel is
authenticated/encrypted by SSM; the downloaded file remains unencrypted at rest.
Stop the server and forwarding session with Ctrl+C after downloading. Never bind
this temporary file server to `0.0.0.0`; the export directory contains the private backup.
Do not repeat a download over an existing retained file without choosing a new
output path.

## Restore on the local computer

Use the reviewed scripts/Compose files with Docker available. The application
and infrastructure images referenced by the manifest must already be local;
restore never pulls or builds them. Pull the application digest from ECR using
the existing scoped publisher procedure if needed. A local alias is accepted
with `--image`, but its complete image configuration and filesystem identity
must match the archived image. Docker engines may omit or add null `OnBuild`
and `Volumes` inspection fields; identity normalizes only those absent/null
representations. Existing format-1 fingerprints remain accepted across that
conversion. Nonempty settings, every other configuration field, platform and
filesystem layers must still match.

```sh
python3 scripts/server/recovery.py unpack \
    .release/off-instance/server-backup.tar.gz .release/off-instance/backup
python3 scripts/server/recovery.py restore \
    .release/off-instance/backup tabletop-recovery-stage11 --port 18081
```

`unpack` accepts only the expected regular files, checks checksums/permissions,
and refuses an existing destination. `restore` requires a fresh
`tabletop-recovery-*` project, and refuses any existing target containers,
volumes, networks or configuration. A failed partial restore is preserved for
inspection; retry under a new name after diagnosing it, rather than overwriting.

Restore uses `compose.recovery.yaml`, independent of live server Compose:

- New PostgreSQL and upload volumes, with no source mounts or external volumes.
- Web access on `http://127.0.0.1:18081` only, HTTP-appropriate host-only cookies,
  no trusted proxy, and the preserved APP_KEY.
- Private Mailpit SMTP, with source SMTP URL/credentials overridden.
- An internal Docker network blocking external connections from the application
  and database. A separate Caddy HTTP relay publishes the loopback preview;
  it receives no application secrets or upload mounts. This supports Docker
  Desktop/WSL without giving the restored application an outbound route.
- **No worker or scheduler service**, and no automatic container restart policy.
  Queued jobs and email ledger records are preserved for review, not executed.
- No migrations, seeds or production writes. Readiness must match the archived
  image's schema; incompatible images fail instead of changing the database.

Open the restored storefront/admin and verify the test order, image, stock
movement and single imported SKU. Inspect pending deliveries/jobs before any
future decision to resume background processing. The source site's sessions do
not need to be reused; log in with the existing restored credentials.

The printed `.release/recoveries/PROJECT.env` is private. To inspect status or
explicitly stop the restored environment, use the exact project/file printed by
restore, for example:

```sh
docker compose --env-file .release/recoveries/tabletop-recovery-stage11.env \
    -p tabletop-recovery-stage11 -f compose.recovery.yaml ps
docker compose --env-file .release/recoveries/tabletop-recovery-stage11.env \
    -p tabletop-recovery-stage11 -f compose.recovery.yaml stop
```

`stop` preserves the recovered data. No production-volume cleanup is automated.
This local restore proves application-data recovery; replacement EC2 provisioning,
public DNS/TLS reconstruction, backup scheduling/retention and image rollback
are separate exercises.

## Verification

Offline tests run with:

```sh
python3 -m unittest discover -s tests/infrastructure -p 'test_*.py'
```

The release CI also runs `scripts/server/rehearse-recovery.py IMAGE` against the
already built image. It generates fresh disposable source/target project names,
migrates only the source fixture, backs up PostgreSQL and an uploaded file,
removes the fixture from the source, and restores the archived copy. It checks
APP_KEY preservation, private SMTP/loopback settings, pending-job preservation,
no worker/scheduler, and refusal to overwrite an existing restore. Only those
script-generated fixture projects/volumes are automatically removed.

SSM forwarding syntax and plugin prerequisite follow the [AWS Session Manager guide](https://docs.aws.amazon.com/systems-manager/latest/userguide/session-manager-working-with-sessions-start.html).
