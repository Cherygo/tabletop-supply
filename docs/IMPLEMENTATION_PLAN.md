# Tabletop Supply — implementation sequence

Updated 27 October 2026. This is the execution roadmap, not a report of finished
features. `PROJECT_PLAN.md` remains the detailed product and business-rule plan;
`README.md` describes what can actually run today.

## Starting point

- Laravel, PostgreSQL, Vue/Inertia, Vite, and Tailwind are installed.
- The private GitHub repository and CI workflow exist. CI checks formatting,
  PostgreSQL migrations, backend tests, and the frontend build. Deployment is not
  configured. Catalogue, account, cart and checkout/order tests cover stages 2–4,
  including separate-connection cart, last-unit checkout, retry and cancellation races.
- Local PostgreSQL can run through Compose or the native helper. PHP, Vite, and
  the queue worker currently run on the host; there is no release container yet.
- The Studio Supply homepage and shared Vue components were implemented (stage 1)
  and restyled as the Punchboard redesign on 30 October 2026,
  combining the original and photography-led references: hero, selected products,
  then a featured banner. Stage 2 adds five categories, 12 products, 23 variants,
  and 14 image records in PostgreSQL, URL search/filter/sort and pagination,
  and dedicated product pages with galleries/specifications/availability.
  Stage 3 adds session accounts, password reset, guest/account carts and login
  merging. Stage 4 adds Bulgaria/€5.00 demo checkout, immutable order snapshots,
  history, stock movements and cancellation. Stage 5 adds Filament catalogue/kit
  management, uploaded images, audited stock adjustments and fulfilment. Stage 6
  adds percentage coupons and immutable redemption records.

The visual references are `public/designs/05-studio-supply.png` and
`public/designs/studio-object-led.png`. Preserve their light neutral surfaces,
charcoal sans typography, restrained clay-red actions, and material product
photography. Start the second banner with the game-night kit; its destination can
later be changed to a featured product or collection. A promotional placement
does not imply a discount, sale price, scarcity, or other invented claim.

## Local application development

### 1. Complete: build the storefront foundation and homepage

Replace the Laravel welcome page with a responsive Vue/Inertia storefront.
Establish the shared header/footer, spacing, type, colors, buttons, product cards,
and image treatments. Translate the selected desktop composition to mobile rather
than shrinking its screenshot. Build the hero → product section → featured banner
rhythm with fictional demo content and reusable components.

Generate/source actual image assets with documented provenance; the mockup is a
visual reference, not an image to display as the whole website. Record the final
implemented design system. Connect controls to their real destination as the
corresponding feature arrives; do not present a nonworking checkout as functional.

**Complete when:** the homepage matches the chosen direction at desktop/mobile
sizes, uses accessible controls, and builds successfully.

### 2. Complete: build the catalogue with 12 products

Create categories, products, variants, and product-image records using migrations,
factories, and seeders. Enforce unique SKUs, store prices as integer minor units,
and keep variant stock separate from the marketing product. Use optimized images
and fictional descriptions/specifications. EUR is the chosen demo currency.
The confirmed delivery region is Bulgaria, with €5.00 flat shipping.

Build the catalogue and product pages: pagination, URL-based search/filter/sort,
image galleries, specifications, variant selection, quantities, and availability.
Read featured homepage products from the same catalogue data.

**Complete when:** a visitor can find a product and select a purchasable variant,
including clear empty, unavailable, invalid-filter, and validation states.

### 3. Complete: add accounts and persistent carts

Implement Laravel session authentication through Inertia: registration, login,
logout, password reset, and account navigation. Guests can browse and build a
cart; checkout requires an account. Merge the guest cart on login. Enforce one
cart line per variant and server-side ownership, quantities, and pricing.

**Complete when:** cart changes persist, duplicate variants combine correctly,
guest/account merging works, and another user cannot access the cart.

### 4. Complete: implement simulated checkout, inventory, and orders

Build contact/address entry, server-calculated totals, fixed shipping, confirmation,
and order history. Clearly label the demo purchase and use fictional customer data.
The simulator can confirm or decline; declined attempts consume no stock.

Use a transaction to lock variants in stable order, validate stock, create immutable
order/address/item snapshots, record stock movements, and decrement inventory.
Scope a unique checkout key to the customer so retries return the existing order.
Cancellation restores stock once and follows valid order transitions.

**Complete when:** a complete purchase works and PostgreSQL tests prove ownership,
last-unit races, retry safety, snapshots, declined purchases, and cancellation.

### 5. Complete: add administration

Filament 5.10.2/Livewire 4.4.7 support the locked Laravel 13/PHP 8.4 stack.
Protected `/admin` resources manage products, categories, variants, images, explicit
kit options and homepage feature flags. New stock uses reasoned, retry-safe audited
adjustments. Admins inspect immutable orders and fulfil/cancel them through locked
actions; customer access is denied by middleware and policies. The explicit local
`demo:admin` command creates the requested `admin` / `admin` login.

**Complete when:** an administrator can manage catalogue/inventory and fulfil a
demo order; customers cannot access administrative operations.

### 6. Complete: add kits and coupons

The user requested the game-night kit before administration. It is implemented
with explicit eligible variants, ordinary cart lines, a configurable product page,
and catalogue quick-add. All slots and existing quantities are validated before
any additions; unavailable selections leave the cart unchanged. Checkout applies
one percentage coupon to product subtotal, checks active/expiry/minimum rules, rounds integer cents half up and saves
immutable order/redemption snapshots. Admins manage codes and inspect redemptions.
PostgreSQL races cover retries, last-unit purchases and concurrent rule deactivation.
NEXT10 is the repeatable local example: 10% off a minimum €30 product subtotal.

**Complete when:** a kit can pass through checkout; all-or-nothing kit addition,
discount rules, immutable snapshots and redemptions have meaningful tests.

### 7. Complete: add background work and finish the local release

Implemented after-commit order confirmations, versioned GD/WebP image processing,
Filament CSV variant imports under existing products, and one-time restock alerts.
Database queues, local storage and log mail/Mailpit require no AWS resources.
Delivery and import progress, failed rows, image retry and uncertain-email review
are exposed in admin. A real database-worker failure/retry is covered by tests.
See `docs/STAGE7.md` for scope, recovery, limits and manual walkthrough.

Restock controls are available on unavailable product variants. Jobs recheck
publication, stock and subscription cancellation; notifications reserve no stock.
SMTP interruptions are flagged for review rather than automatically resent.

Review the complete customer and admin journeys: keyboard/mobile use, validation,
loading, empty/error states, image sizes, and query performance. Add a browser smoke
test for browse → select variant → cart → demo checkout. Expand toward 75 products
only after the 12-product journey works; expansion is not required to test hosting.

**Complete when:** the local demo is convincing, critical rules are tested, jobs
recover safely, and CI checks the meaningful application behavior.

## Release preparation, still local

### 8. Complete: package and test the release container

Resolve local Docker/WSL availability, then build a separate production release
image/configuration. Include PHP dependencies and compiled Vite assets. Run the
web app, a supervised queue worker, and the scheduler; use persistent PostgreSQL
and file storage. Keep development Compose separate from the release configuration.
No Vite dev server, `artisan serve`, or source bind mount belongs in the release.

Exercise migrations, readiness, graceful worker restart, database backup/restore,
and swapping between application releases locally. Preserve `APP_KEY`, secrets,
uploads, and database data across replacements. Keep migrations compatible with
adjacent releases; changing an image does not undo database changes.

**Complete when:** the packaged app works locally without host PHP/Node, and a
container replacement leaves persistent data intact.

Implemented with a multi-stage non-root PHP/Apache image, separate release
Compose services/volumes, readiness checks, serialized migration/replacement
scripts, private backups and guarded isolated restores. Local exercises verified
the shopping journey, queued mail/WebP, graceful worker shutdown, dependency
failure, data/file/key persistence, backup restoration and compatible image
rollback. See `docs/STAGE8.md` for exact commands and verification limits.

### 9. Complete: validate release artifacts in CI

Keep the existing checks and browser smoke tests, update action runtimes as
maintenance, and add the container build and checks against the final runtime image. Retain the
tested image/artifact identified by commit SHA/digest. Production dependencies and
assets are built here, not on the future EC2 instance.

At this point GitHub Actions still performs CI only. Image publishing needs the AWS
account/ECR setup in the next stage. Keep ordinary CI's cancellation behavior;
release deployment later needs a separate serialized workflow without cancelling
an in-progress deployment.

**Complete when:** a green run produces an identifiable, deployable release image
whose runtime was checked. We will publish/deploy that artifact without rebuilding.

Merged through PR #1 and verified on main commit `3937b7e`. The release job builds
the final image, checks runtime/readiness/upload protections, runs desktop/mobile
shopping and actual scheduler/worker mail/WebP scenarios, then round-trips and
retains its image archive with source/image identity and checksums. Failure
diagnostics and a local reproduction guide are in `docs/STAGE9.md`. Check the
current run results before using an artifact; no automatic deployment is configured.

## First AWS deployment

### 10. Complete: set up the AWS account and deployment prerequisites

This is the first point that needs the user's AWS account and billing decisions.
Verify current plan/credit eligibility and price the selected region, instance,
storage, address, registry, logs, and backups before provisioning. Configure MFA,
routine administrative access, budget alerts, retention, and teardown instructions.
Alerts report usage; they are not an automatic spending cap.

Create the ECR repository and narrow IAM roles for runtime access and publishing/
deployment. Select the region and, for trusted public HTTPS, arrange a hostname and
DNS access. Credentials stay outside the repository and chat.

**Complete when:** the account, cost boundary, roles, registry, and hostname plan
are ready. No cloud resources are required during earlier milestones.

The user created a Free-plan AWS project and private ECR repository in Stockholm.
Browser-based CLI access and repository settings are verified. `docs/STAGE10.md`
records regional prices and the manually applied scoped IAM roles, EC2 instance
profile and untagged-image cleanup rule. Publisher role `TabbleSupplyPublisher`
was assumed successfully and could read the repository. Runtime policies/profile
and active cleanup are verified. The USD 25 monthly budget has actual alerts at
80% and 100%; the user confirmed email verification and the saved charge-type
filter excludes credits/refunds. A temporary HTTPS hostname is selected
as the initial approach, to be verified during Stage 11.

### 11. Complete: deploy the first cloud release deliberately

Provision one small EC2 instance with persistent EBS-backed PostgreSQL storage,
restricted network access, and HTTPS. Configure runtime secrets, the stable
application key, web/worker/scheduler processes, logs, and off-instance backups.
Keep PostgreSQL off the public network. Prefer Systems Manager access when its
instance permissions and connectivity are configured.

Publish the already tested release image to ECR and deploy that exact digest.
Run migrations once, check application/database readiness, run a demo purchase,
and verify email/job processing. Restore a backup into an isolated database and
practise returning to the previous compatible application image.

**Complete when:** the demo is reachable over HTTPS, survives process/instance
restart, and has demonstrated backup restore and application rollback.

Part 1 prepares standalone server Compose, digest-only application settings,
private stable secrets, exact proxy trust and Caddy HTTPS with persistent TLS
state. Offline safety checks and a local/CI internal-CA rehearsal exercise
redirects, secure cookies, readiness and container replacement. See
`docs/STAGE11.md` for prepared operations/recovery instructions and the remaining
cloud checks. No EC2 instance, public hostname/certificate or ECR image has been
created by this part.

A manual EC2 release is now live at
`https://tabletop-13-62-106-196.sslip.io`. The tested main image `b850c72b` was
published/pulled by digest and initialized once. Network fix `a326b85` recovered
the first proxy startup. Public HTTPS/readiness, basic route responses and
scheduler invocation are verified. Subsequent cloud customer/admin, queued
email/WebP, repeat-import and container/instance restart checks passed.
[Server backup/recovery tooling](SERVER_RECOVERY.md) is implemented separately;
a real production backup has now been copied off-instance and restored locally,
with order/admin/inventory/import/image/key checks passing. Compatible image
rollback has now passed on EC2 with public access stopped and all three
application processes verified on the original image. The current release is
`eb9b289`, containing Punchboard and the authentication-history privacy fix;
business rows/uploads/APP_KEY survived both changes. The user confirmed the
deployed redesign's shopping and sign-out/Back privacy checks. The resulting
€188.60 order, stock deductions and single queued email were independently
verified, with no pending/failed jobs.
Exact identity, evidence, limits and teardown inventory are in `docs/STAGE11.md`.

### 12. Add continuous deployment

Connect GitHub Actions to AWS using OIDC and narrowly scoped temporary credentials.
Begin with an explicit release/manual trigger so deployments are deliberate while
learning. Serialize releases, publish/promote the tested artifact, deploy its
digest, run migrations once, restart workers, and verify readiness/smoke checks.
Record the deployed commit and retain the previous image for rollback.

**Complete when:** a selected release deploys through GitHub Actions, and a failed
release is detected with a documented recovery path.

**Revised completion criterion after the Free Plan decision:** a human-triggered
local release uses a successful main CI artifact, verified immutable ECR image
and guarded SSM deployment, with current-state/failure reporting and exercised
recovery boundaries. GitHub-hosted deployment/OIDC are deferred rather than
required for this revised stage.

Part 1 implements the reusable server command and isolated deployment/failure
rehearsal. It validates cached digest/revision and current state, takes a verified
backup under the host lock, migrates once, replaces application processes and
checks HTTPS. Successful request IDs are repeatable without mutation; incomplete
maintenance blocks new operations pending review. No cloud files or permissions
are changed by this part. See [STAGE12.md](STAGE12.md) for the command, failure
boundaries and subsequent verified delivery status.

The user subsequently chose to keep the managed AWS Free Plan. GitHub OIDC and
hosted AWS deployment are deferred (draft PR #13). Step 3 is implemented as a
local artifact-verification/ECR-publishing command using the existing human login.
Real scoped publication for main `b6d4c99` was verified on 6 November 2026.
The guarded [server-tool installer](SERVER_TOOLS.md) was exercised on EC2, followed
by a user-triggered SSM deployment and independently verified shopping/email.
[Release summaries/recovery decisions](RELEASE_STATUS.md) are implemented and
live read-only inspection passed. The final live successful-repeat and
incorrect-current refusal exercise also passed, preserving container IDs/start
times, settings/key, migration history, backup directories and the original
journal. Fresh inspections confirmed the live release healthy and the test
request refused before maintenance. Merged-main CI `42255004735` passed, including
the disposable migration-failure rehearsal. The revised Stage 12 scope is
implemented and cloud-verified; the final evidence PR follows normal required
CI/review gates. See [STAGE12.md](STAGE12.md) and [LOCAL_RELEASE.md](LOCAL_RELEASE.md).

## After the first working AWS deployment

Add these as separate exercises, one at a time:

1. **S3:** move product images and backups to object storage with appropriate
   private/public access, retention, and upload/restore checks.
2. **SQS:** move selected background work to the queue service; retain Laravel
   workers and configure retry/visibility behavior.
3. **SES sandbox:** deliver order emails to verified test recipients.
4. **CloudWatch:** collect structured logs and establish useful alarms. Trigger a
   controlled failure and show how to diagnose it.
5. **Terraform:** encode the proven baseline, handle existing-resource adoption
   deliberately, protect remote state, and practise recreation/restore/teardown.
6. **Portfolio finish:** document the architecture, release pipeline, recovery
   evidence, cost usage, customer/admin walkthroughs, and optional catalogue growth.

RDS, ECS, load balancing, CloudFront, provider test payments, reviews, and saved kits
remain later, separately scoped exercises. They are not prerequisites for the first
complete demo or its first AWS deployment.

## Working cadence

Implement one milestone at a time. For each one, update documentation, run affected
tests/Pint/asset builds as appropriate, and commit a coherent working increment.
CI runs on pushes throughout; CD starts only at milestone 12. Recheck current
package compatibility and AWS details at implementation time. Completion gates
determine readiness; this plan makes no calendar or cost guarantees.

Stage 10 has verified the AWS account, budget thresholds, access roles, EC2
profile, ECR, cleanup and budget email/cost settings. Stage 11 part 1 prepares
the server configuration. EC2 and public HTTPS are now running; cloud journey,
background-job, persistence, off-instance restore and maintenance-only image
rollback checks passed. Deployed-redesign shopping/auth checks passed too. Stage 9
validates and retains release images in CI. Stage 8 packages and verifies the
application locally with
persistent volumes, backup/restore and compatible image rollback. Kits, coupons,
protected administration and Stage 7 background work are implemented. Checkout is
simulated, with Bulgaria/€5.00 shipping.
Carts do not reserve stock; successful checkout deducts inventory atomically,
and cancellation restores it once. AWS IAM/ECR prerequisites and budget alerts
are configured; a manually deployed cloud demo is live and Stage 11 cloud
verification is complete. Stage 12 adds deliberately triggered CD.

## Verified deployment references

- [AWS Free Tier FAQ](https://aws.amazon.com/free/free-tier-faqs/) — verify the
  account's actual eligibility and available learning window at setup.
- [ECR image publishing](https://docs.aws.amazon.com/AmazonECR/latest/userguide/docker-push-ecr-image.html).
- [GitHub Actions OIDC for AWS](https://docs.github.com/en/actions/how-tos/secure-your-work/security-harden-deployments/oidc-in-aws)
  — temporary credentials with repository/branch/environment-scoped trust.
- [Session Manager setup](https://docs.aws.amazon.com/systems-manager/latest/userguide/session-manager-getting-started.html)
  — instance permissions and connectivity must be configured before using it.

Deployment references checked 14 October 2026; provisioning is a future milestone.
