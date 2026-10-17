# Background work and local release checks

Stage 7 adds order confirmations, one-time restock notifications, WebP image
processing, and CSV imports. It uses PostgreSQL queues and local storage. No AWS
account or external email delivery is needed for the local walkthrough.

## Start locally

Run the ordinary migrations and asset build, then `composer run dev`. In the local
environment this now starts the scheduler as well as the server, queue listener,
logs and Vite. Its local server wrapper applies 4 MB upload / 8 MB POST limits
from `docker/php/local/uploads.ini`, preserving the rest of the installed PHP
configuration. An already-running dev command needs restarting to gain its new
scheduler process. If running processes separately:

```sh
php artisan migrate --no-interaction
php artisan storage:link --no-interaction
php artisan queue:work --tries=3 --timeout=60
# In another terminal:
php artisan schedule:work
```

Use one scheduler process. Its once-per-minute `background:dispatch` command
recovers pending requests, processes older public uploads and finds eligible
restock subscriptions. It never automatically retries uncertain mail deliveries.
The command can also be run manually. Production supervision and cron belong to
the later container/deployment milestone.

For a visual local inbox:

```sh
docker compose --profile mail up -d mailpit
```

Set `MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`, and a fictional
`MAIL_FROM_ADDRESS` in `.env`. Run `php artisan config:clear` and restart persistent
queue workers after changing mail configuration. Open <http://localhost:8025>.
The default remains log mail when using the repository's `.env.example`.
Mailpit only captures locally; SES account/identity verification and real mailbox
acceptance remain unverified until the AWS milestone. This project does not yet
install the AWS SDK required by Laravel's SES transport.

### Mailtrap Sandbox instead of Mailpit

Open your Mailtrap sandbox → **Integration → SMTP**. Copy that sandbox's
username and password into the ignored local `.env` file:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_sandbox_username
MAIL_PASSWORD=your_sandbox_password
MAIL_FROM_ADDRESS=hello@example.test
MAIL_FROM_NAME="Tabletop Supply"
```

Leave `MAIL_URL` unset so it does not override these fields. This project reads
`MAIL_SCHEME`; a legacy `MAIL_ENCRYPTION` example is unnecessary. SMTP negotiates
STARTTLS when offered. No extra Laravel package is needed.

Run `php artisan config:clear` and restart `composer run dev` (or the separately
supervised queue worker) after changing credentials. Place a new demo order, then
check the Mailtrap sandbox inbox and **Admin → Email deliveries**. Sandbox messages
are captured in Mailtrap rather than delivered to customer inboxes. Previously
sent local messages are not resent automatically. This integration has not been
verified with account credentials. Keep credentials out of Git and chat.

Source: [Mailtrap Sandbox SMTP integration](https://docs.mailtrap.io/email-sandbox/setup/sandbox-smtp-integration).

## Order mail and delivery recovery

Successful checkout records one unique mail request in the same transaction as
the order, immutable receipt and stock movements. Dispatch happens after commit.
A declined or rolled-back checkout produces no confirmation. Checkout retries
reuse the order/request. The confirmation uses saved names, prices and totals,
and clearly identifies the fictional purchase.

**Admin → Background work → Email deliveries** shows pending/sending/sent/failed/
uncertain/cancelled state, attempts, timestamps and a recovery note. Concurrent
workers claim one request. Completed requests are skipped on duplicate jobs.
Template/preparation errors can retry safely. Once transport sending begins,
a timeout may mean that the provider accepted the message: such deliveries are
marked **uncertain**, not automatically resent. A worker killed while sending
is marked uncertain by the scheduler after five minutes. Review the provider or
Mailpit before using **Retry delivery** and its confirmation. SMTP does not offer
an exactly-once delivery guarantee across a network failure; a manual retry of
an uncertain delivery may duplicate a message. Stable Message-IDs aid inspection,
but are not a provider deduplication guarantee.

## Restock notifications

Choose an unavailable option on its product page or catalogue card. Sold-out
options remain selectable and visibly grey. Select **Notify when available**
(**Notify** on a card); guests sign in first. Confirmation appears at the bottom
right in a dismissible popup. The account email is used; clients cannot select another
owner or recipient. The request is unique per account/variant and sends once.
**Cancel notification** cancels a pending request. Delivered notifications contain
a signed cancellation link; opening it does not mutate state, and confirmation
requires POST. An old link cannot cancel a later subscription cycle.

An audited stock adjustment or cancellation can make stock available. Jobs
recheck stock, publication, active status, ownership cycle and cancellation before
sending. A stock window that closes before processing sends nothing; the next
restock can retry that unsent notification. Publication/reactivation is also
caught by the scheduler. Notifications do not reserve or deduct stock and do not
promise that the option remains available when the customer opens the message.

## Product photographs

Admin uploads accept JPEG/PNG/WebP up to 4 MB. Processing additionally limits
images to 16 megapixels and 8000 pixels per side before decoding. PHP GD with
WebP support is required (`ext-gd` is recorded in Composer). PHP’s upload limit
must allow 4 MB and its POST limit must be larger (for example, 8 MB). JPEG EXIF orientation
is honored when the EXIF extension is installed.

The original remains available while the background job creates 480px and 960px
WebP versions, preserving aspect ratio and transparency without upscaling. Small
sources use their actual widths in responsive descriptors. Output paths contain
a processing version, so stale jobs cannot overwrite a replacement upload.
Originals and previous derivatives remain for immutable receipt image references.
The scheduler discovers uploads made before this feature too. Seeded catalogue
photographs already have derivatives and are left alone.

**Admin → Product images** shows optimization state and errors. Repair/replace a
bad source and use **Retry optimization**. Failure never removes the original
or switches the storefront to a partial output. Retention/garbage collection of
unreferenced files remains a later storage exercise.

Gallery order is automatic: new uploads append after that product's last image.
The product is locked while assigning the next position, so concurrent admin
uploads receive separate slots. Editing retains the existing position, and new
uploads leave the main image first. No position input is needed.

## CSV import

Use **Admin → Variants & inventory → Import variants**. Upload a CSV up to 4 MB
and 10,000 rows, map its columns, and submit. Filament queues one row per job;
**Background work → CSV imports** shows progress and failed-row downloads. The
notification bell links to the completion report. Failed rows are escaped against
spreadsheet formula injection when downloaded.

The example is [variants.csv](examples/variants.csv). Columns are `product_slug`,
`sku`, `name` (variant name), `price_eur`, optional `is_active`, and optional
`position`. Active uses `0` or `1`; position is a nonnegative integer. A parent
product must already exist and cannot be a kit. SKU identifies
the row to create/update; an existing SKU cannot move to another product. EUR
amounts use a decimal point and at most two fractional digits. Reimporting updates
existing SKUs. CSV is parsed directly into validated database records; there is no
intermediate JSON document.

This first importer handles variants. Marketing pages, categories and option
metadata are maintained in their existing admin editors. Stock is never imported;
existing stock/options are preserved, new SKUs start at zero, and stock changes
use the audited **Adjust stock** action. Queued rows recheck admin access. Each
row runs inside a PostgreSQL savepoint so a bad row cannot poison later rows.
Other valid rows may succeed: this is a row-by-row import, not an atomic whole-file
replacement. If a queue job itself fails, fix the cause and retry its UUID; repeated
successful rows update their SKUs without creating duplicates.

The storefront catalogue defaults to **Featured**: featured products first, then
lower **Display order**, then product ID. The Sort by selector also offers A–Z,
newest first and ascending/descending starting price. Admin Products defaults to
Display order; admin Variants & inventory defaults to ID, with sortable headers.
The CSV `position` field controls variant choices within an existing product,
not that product's place in the catalogue. Variant positions ascend, then IDs break
ties; the first active variant becomes the card's default selection.

## Failure exercise and checks

### What the email states mean

| State | Meaning / next step |
| --- | --- |
| Pending | A durable request is waiting for a worker; the scheduler can redispatch it. |
| Sending | The worker claimed the request and is attempting transport delivery. |
| Sent | The SMTP transport returned successfully and completion was recorded. Inspect Mailtrap for the captured message. |
| Failed | Preparation failed before transport sending began and job retries were exhausted. Fix the cause, then use Retry delivery. |
| Uncertain | Sending began but completion could not be recorded. Check the provider before deciding whether to retry. |
| Cancelled | A restock request is no longer eligible when checked by its worker; no message was sent by that attempt. |

The **Attempts** column counts transport attempts; preparation failures can have
zero attempts. Order placement and stock deduction are already committed when
email runs. An email failure leaves the placed order intact.

### Interactive SMTP failure and recovery

This is an optional manual exercise; the application keeps its working Mailtrap
settings until you change them. Use one new demo order so its email request is
easy to identify.

1. Temporarily set `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1` and `MAIL_TIMEOUT=2` in local
   `.env`. Keep the existing credentials and other settings. Port 1 must have no
   SMTP listener; a connection refusal makes the exercise finish quickly.
2. Run `php artisan config:clear` and restart the existing `composer run dev`
   process so the server and worker use the temporary settings.
3. Place one new demo order. It should still succeed. Open **Admin → Background
   work → Email deliveries** and locate the order number.
4. Expect **uncertain**, one transport attempt and no recorded send time. The
   current implementation conservatively labels any exception after calling the
   transport as uncertain, including a refused connection. It never resends such
   a request automatically. Waiting for another scheduler cycle should leave it
   uncertain.
5. Restore your original Mailtrap host, port and timeout (`sandbox.smtp.mailtrap.io`,
   `2525`, normally `15`), clear config and restart dev again.
6. Use **Retry delivery** on that record and confirm. Expect **sent**, two attempts
   and a message in Mailtrap. Review the provider inbox first: in a genuine timeout,
   the provider may already have accepted the earlier message and a retry can
   create a duplicate.

The closed-port exercise demonstrates the recovery flow. A genuine ambiguous
outcome occurs when the provider accepts mail but an acknowledgement or the local
completion update is lost. The application cannot prove non-delivery in that
case. A worker that stops while **sending** is marked **uncertain** after five
minutes by the next once-per-minute scheduler pass; it is not automatically resent.

### Isolated preparation-failure and interruption checks

```sh
vendor/bin/phpunit --testdox --filter='BackgroundMailTest|BackgroundQueueTest'
```

These use only `tabletop_supply_test` and fake/array mail, and create no rows in
the development admin screens. They cover a deliberately broken template before
any transport attempt, repaired preparation followed by a successful retry,
ambiguous transport interruption, stale-sending recovery without resending,
duplicate-job suppression and independent PostgreSQL worker claims. The template
failure test allows one attempt to make the exercise immediate; ordinary email
jobs allow three attempts with backoff before a preparation failure becomes failed.

Inspect `php artisan queue:failed` and the local logs. For a failed image/import
job, repair its cause and run `php artisan queue:retry <uuid>`. For uncertain email,
use the reviewed admin retry instead. Completed recovery does not delete an old
failed-job audit entry when a separate admin retry created a new job; remove a
reviewed obsolete entry with `queue:forget <uuid>` if desired. Do not blindly retry
all jobs against an external provider.

```sh
composer test
vendor/bin/pint --test --cache-file=/tmp/tabletop-final-pint.cache
npm run build
npx playwright install chromium
npm run test:browser
```

The browser command uses compiled assets, starts its own server on port 8002 and
**resets only `tabletop_supply_test`** using a guarded script. The HTTP server uses
`APP_ENV=browser-testing` to exercise real Livewire uploads; PHPUnit keeps its
own `testing` mode. It refuses to reuse
an existing server and runs desktop/mobile shopping journeys. Run it separately
from PHPUnit or another process using that database. CI installs the browser's
Linux system dependencies and retains failure traces for seven days.

Automated coverage includes actual database worker commit timing, a failed image
job repaired and retried via Laravel, independent-connection mail claims, receipt
snapshots, subscription ownership/cycles/cancellation, and import retries/errors.
Before connecting SES, manually verify its sender identity, sandbox recipient,
permissions, domain authentication and real inbox delivery. Local capture cannot
prove those external conditions.
