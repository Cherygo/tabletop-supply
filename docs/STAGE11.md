# Stage 11 — first cloud release

This is the historical Stage 11 record. The subsequent current deployment is
`b6d4c99`, recorded in [Stage 12](STAGE12.md#verified-cloud-release--6-november-2026).

## Part 1: prepared configuration, no cloud deployment

Part 1 was prepared 28 October 2026 without provisioning resources. The user
subsequently completed the guided AWS and server setup. The cloud deployment
record below distinguishes verified results from the remaining Stage 11 checks.
Configuration files and CI themselves do not provision or deploy AWS resources.

Stage 10's final budget check passed: `tabletop-supply-monthly` uses a USD 25
monthly limit, UnblendedCost and `NOT RECORD_TYPE IN (Credit, Refund)`, with
actual-cost alerts at 80% and 100%. The user reports the email is verified.
Publisher role spelling remains `TabbleSupplyPublisher`. See [Stage 10](STAGE10.md).

## Architecture and files

`compose.server.yaml` is standalone. Do not combine it with `compose.yaml` or
`compose.release.yaml`, and do not use `scripts/release/deploy.sh` against it.
Those scripts assume local image IDs, HTTP ports and local restore settings.

- **proxy:** Caddy 2.11.7 terminates HTTPS and redirects HTTP. Only ports 80/TCP
  and 443/TCP are published; there is no public application, database, inbox or
  Caddy administration port. HTTP/3 UDP is not enabled for this exercise.
- **web, worker, scheduler:** the same tested Linux amd64 application image,
  referenced by ECR `repository@sha256:...`, without source mounts or server builds.
- **tools:** explicit, temporary CLI containers for migrations and inspection.
  It is under a Compose profile and is not a permanent application process.
- **postgres:** PostgreSQL 16 with a dedicated named data volume and no host port.
- **mailpit:** private initial demo mail capture, with no public inbox or SMTP
  port. Capture is ephemeral across container replacement; it is not a production
  mail delivery service. External SMTP/Mailtrap is configured deliberately later;
  SES and its IAM permissions remain a separate future exercise.

Supporting images are pinned by tag and registry digest. Refresh deliberately
and rerun checks; application images must come from the CI-tested artifact.
Container logs rotate at 10 MiB, three files per container. Rotation bounds
container stdout/stderr only, not database/uploads, Mailpit memory or backups.

The `ingress` Docker bridge joins proxy and web; `backend` joins application
processes, database and mail capture. The proxy's fixed private IP defaults to
`172.29.110.2` and web uses `172.29.110.3` in `172.29.110.0/28`. Both are
explicit: otherwise starting web first can consume the proxy's address. Laravel
trusts only the proxy address for forwarded client IP and HTTPS scheme. Forwarded Host/port/prefix are ignored. Caddy matches
the configured hostname and sanitizes forwarded client headers by default.

Check for subnet overlap with the eventual VPC, host routes and Docker networks
before starting. Change `SERVER_PROXY_SUBNET`, `SERVER_PROXY_IP` and
`SERVER_WEB_IP` together if needed. Both networks permit outbound connections (certificate issuance and
future SMTP); `backend` is not an Internet ingress boundary by itself. Instance
security groups, no published backend ports and host access restrictions remain
required. Do not expose port 8080 or attach untrusted containers to these networks.

Host development trusts no proxy by default. `config/trustedproxy.php` uses
Laravel's cached configuration, so injected settings survive `config:cache`.
Secure, HttpOnly, SameSite=Lax session cookies are explicit on the server; the
existing guest-cart middleware also derives its secure flag from the HTTPS request.

## Persistent storage and secrets

Use one dedicated `tabletop-server` Compose project on the eventual EC2 host.
The four named volumes contain:

| Volume | Contents | Recovery requirement |
| --- | --- | --- |
| postgres-data | Database, sessions, carts, orders, queues and delivery ledger | Consistent PostgreSQL dump, not a live directory copy |
| uploads | Public/private originals, processed images and import files | Archive while application writers are stopped |
| caddy-data | Certificates, renewal account material and TLS state | Protect and retain across replacements |
| caddy-config | Caddy runtime configuration state | Retain with the proxy configuration |

Named volumes live on the Docker host's disk. They survive container replacement,
not disk loss or instance termination with volume deletion. During part 2, verify
Docker's data root is on the intended encrypted persistent EBS storage and record
its deletion-on-termination setting. A volume on the same server is not a backup.

The private `.env.server` holds a new cloud application key and database password,
separate from development. Never regenerate them during deployment. PostgreSQL's
initialization password does not update an existing database user's password.
Intentional password rotation requires a coordinated database/configuration change.

Caddy receives the hostname only; Laravel tools, worker, scheduler and web receive
application secrets. The database receives its own initialization credentials.
No AWS access key belongs in `.env.server`. The host pulls ECR images using its
instance role; containers need no AWS credentials for the current application.
Do not grant containers metadata access merely to download their image.

## Future first setup, after server/image/hostname verification

The host needs Docker Engine, Docker Compose **2.24.4+**, Python 3, Bash, flock,
curl, tar and the AWS CLI. Install and verify these during the server part. Use
SSM administrative access; Docker access is privileged host access. Copy a reviewed
checkout or deployment bundle to a stable directory such as `/opt/tabletop-supply`.
No Composer, Node, source build or Vite server is required on EC2.

The commands below are operator instructions for later parts, not actions taken
by part 1. First publish/verify the CI artifact in ECR and verify hostname DNS.
Then initialize once with the actual registry digest and hostname:

```sh
python3 scripts/server/config.py init ECR_REPOSITORY_AT_SHA256_DIGEST VERIFIED_HOSTNAME
python3 scripts/server/config.py check
./scripts/server/compose.sh config --quiet
```

Replace the two uppercase arguments with real values. The initializer accepts
only the prepared ECR repository and a full SHA-256 digest. It writes mode 600
settings using exclusive creation and refuses to overwrite existing keys. Keep a
private, off-instance copy. It neither logs secrets nor starts Docker services.
The check resolves Compose internally without printing the secret-bearing JSON.
Do not paste `docker compose config`, environment files or container inspections
containing environment variables into chat, CI logs or Git.

`SERVER_ENV_FILE` can select another private file. `SERVER_PROJECT` must be
`tabletop-server` or `tabletop-server-*`. Keep the project name and deployment
path stable, since changing them can select different named volumes.

## Release and failure procedure for later parts

Prepare a deliberate maintenance window. The existing process has a short outage;
this is not a zero-downtime deployment. Before any schema-changing release, take
and verify a private off-instance backup and retain the previous tagged ECR digest.

1. Authenticate/pull the selected immutable ECR digest using the appropriate role;
   inspect its revision/platform against the tested artifact before stopping writers.
2. Take the same host `flock` for deploy and backup operations. Hold it for the
   entire operation, not separately for individual commands. Use a lock outside
   replaceable containers, for example `.release/locks/tabletop-server.lock`.
3. Stop worker, scheduler and web gracefully. Leave database and TLS state intact.
   Stop proxy too for a predictable outage; no requests may reach old application
   code while migrations run. Review any in-flight email interrupted by a failure.
4. Set the selected `RELEASE_IMAGE` digest in the private settings. Start healthy
   PostgreSQL/Mailpit, run `tools php artisan migrate --force --no-interaction`
   exactly once, then `tools php artisan release:check` through `compose.sh run`.
5. Start healthy web, worker and the single scheduler, then proxy. Verify HTTPS
   `/ready`, actual shopping behavior and real background progress. `/up` alone
   does not establish database/storage/queue readiness.
6. Record current/previous digests, source revision and migration outcome in a
   private release record. Keep the stable key, passwords and all four volumes.

If migration or readiness fails, keep the application writers/proxy stopped,
inspect logs privately and determine the schema state. There is no automatic
rollback. Only return to the previous tested image after checking compatibility;
repeat readiness and background checks. Never run `migrate:rollback` as an image
rollback. Later parts will implement/exercise this server release procedure;
part 1 supplies configuration, not an already verified EC2 deployment command.

## Backup, restore and teardown boundary

Use the same release lock and stop all application writers before taking a
PostgreSQL custom-format dump plus uploads archive. Retain private settings
(including APP_KEY), source/proxy configuration, current/previous ECR digests and
checksums together. Retain Caddy volumes privately as TLS state. Verify dump/archive
structure, resume only services that were previously running, then securely copy
or encrypt the bundle off-instance. Do not delete local copies until that copy is
verified. Choose retention and test actual restore during part 7; no automatic
backup schedule or cloud backup service is implemented by part 1.

Restore into a new isolated environment, never over development or the live
server. Use the archived application image and key; validate checksums first,
restore PostgreSQL transactionally and files with the correct ownership. Redirect
mail to private capture, set local HTTP/cookie/proxy settings appropriately, and
leave worker/scheduler stopped until pending jobs and uncertain deliveries are
reviewed. Use the server-specific [backup and isolated recovery tools](SERVER_RECOVERY.md),
not the Stage 8 local-release restore script. The real off-instance recovery
exercise is recorded below. A restored database lacks writes made after its backup.

Never use `down --volumes`, Docker volume pruning or a fresh database migration
on data to retain. Before eventual teardown, verify the off-instance restore and
record EC2, EBS and public-address identifiers. Retained disks/addresses, ECR
images and backups can continue to cost money after compute is stopped. Keep
budget alerts until cleanup and billing have been checked. Actual teardown
commands belong beside the resources created during part 2.

## Local and CI verification

```sh
python3 -m unittest discover -s tests/infrastructure -p 'test_*.py'
php artisan test --filter=TrustedProxyTest
./scripts/server/rehearse.sh LOCAL_TEST_IMAGE
```

The offline checks need Compose but no running daemon. They validate private
stable secret creation, digest-only images, port isolation, exact proxy trust,
project isolation and invalid configuration rejection. PHPUnit verifies HTTPS URL
and client-IP handling, spoofed headers and unchanged default local HTTP behavior.

The rehearsal uses a generated `tabletop-server-test-*` project, its own database
and volumes, and loopback ports 18082/18443. It uses the already-built application
image with a test-only override and Caddy's internal CA. curl trusts the generated
root explicitly; there is no skipped certificate verification. It starts
web/worker/scheduler before creating the proxy, matching the first deployment
sequence that exposed an automatic-address collision. It checks HTTP
redirects, HTTPS readiness, secure session cookies, forwarded-header handling and
web/proxy replacement with persistent certificate trust. Only volumes created for
that new test project are removed. Test environment files/cookies are removed;
failure logs remain private under ignored `.release/server-tests/`.

CI runs offline validation in backend and the real HTTPS rehearsal in release
before exporting the same tested image. Test overrides must never be used on
EC2. Success here does not prove public DNS, ACME certificate issuance, SSM,
instance restart recovery, external SMTP or off-instance restoration; those need
the actual later steps. No AWS write, registry push or deployment job is added.

Verified locally for part 1: all 176 PHPUnit tests / 1,697 assertions passed;
six offline configuration tests passed, including a CI-like environment with
pre-existing database/image variables. Fresh-cache Pint and shell syntax checks
passed. The application image built successfully (including production assets),
the production Caddyfile validated without network access, and the HTTPS
rehearsal passed. Final pushed-commit CI is tracked through the PR before this
part is reported complete.

## References checked for this preparation

- [Caddy Docker operation and persistent TLS storage](https://caddyserver.com/docs/running#docker-compose)
- [Caddy forwarded header behavior](https://caddyserver.com/docs/caddyfile/directives/reverse_proxy#headers)
- [Caddy automatic HTTPS prerequisites](https://caddyserver.com/docs/automatic-https)
- [Docker Compose networking](https://docs.docker.com/compose/how-tos/networking/)
- [Laravel trusted proxies](https://laravel.com/framework/docs/13.x/requests#configuring-trusted-proxies)

## Startup address collision recovery

The first EC2 attempt reached a healthy database and web/worker/scheduler, but
proxy startup failed with `Address already in use`. Network inspection showed
web had automatically taken `172.29.110.2`, reserved in configuration for proxy.
The fix gives web its own fixed ingress address (`172.29.110.3`), validates that
the two addresses are distinct, and rehearses web-before-proxy startup in CI.

For an already initialized deployment, update only the reviewed Compose and
configuration-validator files, holding the deployment lock. Stop worker and
scheduler, recreate web with its new address, then restart worker/scheduler and
start proxy. Verify readiness and HTTPS. Preserve the private environment and all
volumes; do not rerun initialization, migrations, seeding or `down --volumes`.
No application image rebuild or registry push is needed for this configuration fix.

## Verified cloud deployment — 29 October 2026

The user performed console changes, package installation, image publishing/pull,
file transfer, private configuration initialization and first startup. The agent
verified AWS configuration and executed read-only server checks through SSM.
Continue the guided manual workflow; no GitHub OIDC deployment is configured.

### Resource and release identity

- Region/account: `eu-north-1` / `988038089335`.
- EC2: `tabletop-supply-demo`, `i-0cbc6b61ba83481fc`, `t3.small`, Ubuntu 24.04
  x86_64, Standard CPU credits, IMDSv2 required with hop limit 1.
- Runtime instance profile: `TabletopSupplyRuntime`; SSM is online. The server's
  AWS CLI 2.35.21 uses the instance role, with no configured permanent access keys.
- Docker 29.9.2 / Compose 5.6.1; Docker enabled at boot. Deployment directory
  `/opt/tabletop-supply` belongs to `ssm-user:ssm-user` with mode 750.
- Root EBS: `vol-009395f16c821da71`, encrypted 30 GiB gp3, baseline 3,000 IOPS /
  125 MiB/s. DeleteOnTermination is false and instance termination protection is
  enabled. Retention does not replace off-instance backups.
- Security group `sg-0971ec2b111c43942` (`tabletop-supply-web`) allows incoming
  TCP 80/443 only; outbound access retains the default rule.
- Elastic IP `13.62.106.196`, allocation `eipalloc-048e3e88427dff63a`, association
  `eipassoc-01c3fc87bdbfec438`, replaces the initial ephemeral address.
- Temporary hostname: `tabletop-13-62-106-196.sslip.io`. DNS was checked both
  locally and on EC2. The third-party DNS service maps the embedded IP; no domain
  ownership or Route 53 hosted zone was established.
- Initial application source: main merge `b850c72b881035ac9b1fb3a3df5cfae1d112a7cb`,
  tested by [CI run 40676832328](https://github.com/Cherygo/tabletop-supply/actions/runs/40676832328).
- Initial image, retained for the maintenance-only rollback exercise:
  `988038089335.dkr.ecr.eu-north-1.amazonaws.com/tabletop-supply@sha256:fb47d6a71d192cb52c420a75f4e07158e716b4d4e20beda8d13ec7b564260186`.
  The registry configuration digest matches CI's
  `sha256:9b813c4d957b6a3cf94f553e3a9d155429ba982070a8850dc15067eccb6c78bb`.
  It was downloaded, verified, published and pulled without rebuilding on EC2.
- Server configuration includes network fix `a326b85` (PR #5, merged). Only
  Compose and the validator were patched on EC2; the application image stayed
  unchanged. The private `.env.server` was generated once with mode 600 and was
  not copied into Git, the image, deployment bundle or SSM command parameters.

### Observed behavior and remaining work

After the address-collision recovery, public HTTPS `/ready` returned 200 with
all checks true. HTTP redirects to HTTPS with 308. Public `/`, `/catalog` and
`/login` returned 200. Certificate hostname/chain validation passed with TLS 1.3;
the certificate observed at this check expires 27 January 2027. Future renewal
has not yet been exercised. Web uses ingress `.3` and proxy `.2`; only proxy has
published ports. PostgreSQL, mail capture, web, worker and scheduler are running.
The initial scheduler check showed a completed `background:dispatch` invocation.
The later cloud exercises below additionally verified actual queued work.

The initial migration and fictional catalogue/coupon seed completed before the
proxy failure. Recovery recreated web and resumed background processes/proxy,
without reseeding, migrating again or deleting volumes. Cached ECR credentials
were checked after logout: zero registry logins remained in the temporary Docker
configuration under `/run/tabletop-ecr-auth`.

On 29–30 October, guided cloud exercises and read-only SSM checks verified:

- Customer checkout placed order `TS-N6NBN0XIIMQY` (€29.00), emptied the account
  cart, deducted one unit and sent one queued confirmation into private Mailpit.
- A separately registered `agentadmin` account was explicitly granted admin
  access without changing its password. Admin orders and email ledger work.
- An audited inventory adjustment added one unit to `TT-AETHER-DICE-SET-2`
  (7 → 8), attributed to that administrator.
- A PNG upload and both generated WebP files exist; processing reached `ready`.
- Two completed CSV imports left one inactive zero-stock test SKU,
  `TT-STAGE11-IMPORT-TEST`.
- Web/worker/scheduler container replacement preserved those records/files.
- EC2 reboot changed the boot ID; Docker was enabled/active, all six services
  resumed automatically, HTTPS/readiness passed, and the scheduler resumed.
  The order/admin/SKU and uploaded original/derived files survived, with zero
  pending or failed jobs at the post-reboot check.

Private local evidence references include SSM commands
`0124beda-174e-422f-98bb-74112dd9f03b` (first import),
`5d9eeb92-9e2c-4b1d-879d-319d98a90870` (repeat import),
`42c25850-7758-4055-847f-9f19f19ba48a` (container replacement) and
`7a172f07-7f1e-4683-8c14-eec7bec47b7b` (instance reboot).

Server-specific backup and isolated recovery tooling is described in
[SERVER_RECOVERY.md](SERVER_RECOVERY.md). It is prepared/tested separately from
production execution.

The first production backup completed at `20261030T222911Z`, in
`.release/server-backups/20261030T222911Z-qs4vrz38` on EC2. Read-only verification
confirmed valid checksums, directory mode 700, file modes 600, resumed application
services and passing public HTTPS readiness. Its private transport archive was
copied through an authenticated SSM tunnel to the local recovery checkout. The
1,666,266-byte archive matched SHA-256
`6eef9b8dd90810f01e20f492478bdf209fdfe681abc25f8c51278c695828d330`.
The temporary SSM tunnel was terminated after download.

The first restore attempt safely refused before creating target resources:
Docker Desktop included null `OnBuild`/`Volumes` inspection fields that EC2's
classic engine omitted. Filesystem layers, platform and all other image settings
matched. The compatibility fix normalizes only those absent/null fields and
accepts existing format-1 fingerprint representations; meaningful image changes
remain rejected. The original backup/archive was not edited.

The real off-instance archive then restored into local project
`tabletop-recovery-stage11`, at `http://localhost:18081`. Readiness and direct
checks verified the €29.00 order (fulfilled at backup time), administrator access,
one inventory adjustment (SKU stock 8), two completed imports with one test SKU,
original PNG and both WebPs, preserved APP_KEY and sent-delivery history.
There were zero pending/failed jobs at that check. Only PostgreSQL, private
Mailpit, web and the loopback preview relay were running; no worker/scheduler.
The production image, settings and data volumes were unchanged by local restore.
Manual browser inspection of the restored copy remains available. The subsequent
compatible image rollback and current release are recorded below. No permanent
backup schedule exists. Email currently goes to private Mailpit, not an external
recipient. Current credit balance/expiry remains an account-console check before
further spending.

### Verified rollback and current release — 31 October 2026

The user published and deployed the exact CI-tested images, without rebuilding
on EC2. The agent independently checked ECR identity, running processes, public
routes and private evidence through read-only SSM commands.

| Release | Source commit | ECR manifest digest | Role |
| --- | --- | --- | --- |
| Initial | `b850c72b881035ac9b1fb3a3df5cfae1d112a7cb` | `sha256:fb47d6a71d192cb52c420a75f4e07158e716b4d4e20beda8d13ec7b564260186` | Retained; actual rollback tested with public proxy stopped |
| Intermediate | `202fd8c43de0e412aacfeb0731ac34d1ec12911f` | `sha256:bf3978b62fc5e02f79ad5d3868e0cda8fa91d7bf2566bd177194136b7820e43f` | Previous release recorded on EC2 |
| Current | `eb9b289148725b58e5875f509c6835e47d31e94f` | `sha256:1d7be3bcb33ecfd193cae758d36abb1dbf4fd1a94ce4851ce06114f3ce924ebf` | Punchboard redesign and authentication-history privacy fix |

All use repository
`988038089335.dkr.ecr.eu-north-1.amazonaws.com/tabletop-supply`.
The current release passed [main CI 41220341395](https://github.com/Cherygo/tabletop-supply/actions/runs/41220341395),
including the packaged runtime checks. ECR's image configuration digest matches
the tested artifact:
`sha256:3d142f939ebe48d0d50d8d61607fb75fbb2968b67ec73864679151e838d9d0a1`.
The deployed authentication fix clears Inertia history after login, registration
and logout; its browser and backend regressions passed in that CI run.

Before the final maintenance window, a new private backup of the intermediate
release was copied off-instance and unpacked/verified locally:

- Backup: `.release/server-backups/20261031T181013Z-h_tr4449` on EC2.
- Archive: `stage11-final-20261031T181013Z-h_tr4449.tar.gz`, 1,665,317 bytes.
- SHA-256: `a1cbb7cca2dca17c425295da4a1c7e90a69a105ddefdfedbb7bb41e5543b3e78`.

The earlier archive was the one used for the actual isolated restore; this latest
archive was copied and validated, not restored over that existing environment.
All private archives/settings stay outside Git. Transfer tunnels were closed.

Local restored-copy rehearsals first verified image changes in both directions.
The guided EC2 maintenance script then held the deployment lock, stopped public
proxy access and all application writers, and compared the migration files of
all three images: all 23 definitions matched. It captured hashes of business
database rows, public uploaded files and APP_KEY, excluding transient session,
cache and queue tables; pending/failed jobs had to be zero separately.

The script recreated web, worker and scheduler on the original `b850c72b` image,
verified all three actual revisions and internal readiness, and confirmed that
the public proxy was stopped. After stopping background writers again, its
business-data/upload/key snapshot matched the baseline. This proves an actual
cloud application-image rollback against the current database. It was an
internal maintenance check, not a public shopping journey on the older image.
No database rollback, restore, seeding or volume replacement occurred.

The script then selected `eb9b289`, ran the serialized migration command, started
healthy web, compared the same snapshot, restarted worker/scheduler and reopened
the proxy. The three snapshot hashes matched. Older releases predate the
authentication-history fix, so keep them for this controlled compatibility
exercise; do not reopen public traffic on them as a routine failure response.
For future failures, keep the proxy stopped until a compatible fixed image is
ready, or prepare a deliberate forward fix.

Read-only SSM check `7ee4366e-0059-4ad4-aae0-db6f343acc95` and independent HTTPS
requests confirmed:

- Current image/revision on all three application processes; web healthy.
- PostgreSQL and Mailpit healthy; proxy running; private settings still mode 600.
- Matching pre-change, rollback and redesign snapshots in private directory
  `/opt/tabletop-supply/.release/operations/stage11-final-20261031T181815Z`.
- Three retained orders, including fulfilled order `TS-QGE3CZPFIE9Q`; the requested
  customer account retained administrator access. Pending/failed jobs were zero.
- Public HTTPS `/ready`, `/`, `/catalog`, `/login` and `/admin/login` returned 200;
  the homepage's referenced compiled JavaScript/CSS assets were accessible.

The original deployment's customer/admin, background-job, persistence and real
off-instance restore checks, plus the actual cloud image rollback, have passed.
The user then confirmed a new purchase and the sign-out/browser Back privacy
check passed on the deployed redesign. Read-only SSM check
`832f219b-e17e-4435-9cf7-404585a21a75` verified order `TS-TAWVA0TR9LNE` was placed
for €188.60, with ten units and two stock deductions (-4 and -6). Its confirmation
delivery was sent in one attempt, with exactly one matching Mailpit capture;
pending/failed jobs were zero. Stage 11's cloud verification gates are complete.
No automatic deployment, scheduled backup, external mail, replacement-EC2 restore
or certificate-renewal exercise is claimed.

### Teardown inventory

Before teardown, verify the off-instance backup and retain APP_KEY, private
settings, uploads and image identities. Then disable termination protection and
terminate the intended instance only. Its root disk is deliberately retained;
remove `vol-009395f16c821da71` explicitly only after recovery/data-retention review.
Release Elastic IP allocation `eipalloc-048e3e88427dff63a` when the demo no longer
needs its address. Stopped compute does not release that address or its charges.
A released address also makes the IP-derived hostname unsafe to keep using.

Review ECR tags deliberately after confirming no current/rollback deployment
needs them; the untagged-only lifecycle rule does not delete tagged releases.
Review any later snapshots/backups separately. Keep budget alerts until resource
cleanup and subsequent billing have been checked. Do not delete the AWS-managed
owner role or shared/default VPC resources as part of this project's teardown.
