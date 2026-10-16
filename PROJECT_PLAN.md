# Tabletop Supply — app and DevOps project plan

Status: proposed plan. The user selected tabletop and gaming accessories. “Tabletop Supply” is a working name; branding can be decided separately.

Provenance: copied from T3 thread `5dc58bc5-325a-483c-8532-664bd656a631` on 13 October 2026. This is the product roadmap, not an implementation report. See `README.md` for the current foundation and `docs/ARCHITECTURE.md` for the frontend/AWS research and recommendations. AWS eligibility, pricing, and package compatibility must be checked when implementing the relevant milestone.

## 1. Purpose and scope

Build a convincing ecommerce demo for people preparing a tabletop session or organizing a trading-card collection. Use the application to learn deployment, AWS services, CI/CD, infrastructure as code, background jobs, monitoring, and recovery.

The store uses fictional products, prices, customers, stock, and orders. Checkout simulates purchases. The application should feel complete enough for a portfolio walkthrough, with reproducible infrastructure and operational evidence alongside the UI.

Wood Furniture is the reference for complexity, rather than a requirement to reuse its code. Its local copy has Laravel, Vue/Inertia, PostgreSQL, Filament, accounts, catalogue filtering, persistent carts, Docker packaging, and GitHub Actions test/lint workflows. Its seeder creates 30 products. This project adds variants, quantities, inventory, orders, richer product information, and one distinctive shopping workflow.

Start with 12 products to develop the whole shopping journey. Expand to approximately 75 products across five categories once the journey works. An eventual 150–250 variants is an illustrative content target, not a hosting capacity limit.

## 2. Theme ideas within the selected direction

| Concept | Products | Distinctive feature | Scope |
| --- | --- | --- | --- |
| Tabletop session accessories | Dice, trays, playmats, tokens, storage | Build a game-night kit | Recommended: broad visual variety and understandable workflows |
| Trading-card accessories | Sleeves, deck boxes, binders, dividers, mats | Assemble a deck-care kit by card size | More precise size and pack-count rules |
| Miniature hobby supplies | Bases, terrain, brushes, paints, organizers | Build a starter painting kit | Rich colour/size variants and stock management |
| Collector display accessories | Stands, cases, lighting, organizers | Assemble a display setup | Good product photography and dimensions-based filtering |

Use the first concept for the initial project, with a small trading-card category. Keep miniature products to ready-made accessories initially. Pick one kit-building workflow rather than implementing every concept's specialized rules.

## 3. Recommended catalogue

Suggested distribution at the expanded-demo stage:

- 20 dice sets: colour, material, and set type.
- 15 dice trays and storage cases: colour, size, and capacity.
- 15 playmats: size, pattern, and surface material.
- 15 sleeves and deck boxes: card size, pack count, colour, and capacity.
- 10 token, miniature-base, and session-organizer accessories.

A product is the shared marketing page. A variant is the actual purchasable SKU with its own price and stock. A blue tray and a red tray can belong to the same product while having different stock levels.

Author a smaller set of convincing product descriptions and specifications, then generate supporting demo data. Use optimized images with documented provenance. Keep product text and availability internally consistent.

## 4. Customer experience

### First complete release

1. **Discover:** homepage with featured products, category entry points, and one game-night collection.
2. **Browse:** paginated catalogue, keyword search, category and price filters, sorting, and shareable URLs preserving filter state.
3. **Inspect:** product gallery, specifications, variant selection, stock state, delivery estimate, and quantity control.
4. **Collect:** cart that merges the same variant, preserves different variants, supports quantity changes/removal, and clearly explains stock changes.
5. **Checkout:** fake contact/address data, one fixed shipping rule, order summary, and a clearly labelled demo purchase action.
6. **Follow:** confirmation page and order history with placed, packing, shipped, delivered, and cancelled states. Shipping updates are simulated by an administrator.

Guests can browse and maintain a cart. Require an account for the first checkout implementation; merge the guest cart on login. Guest checkout can be a later extension.

Use one currency and one delivery region initially. Calculate totals on the server from current variant prices. Store money as integer minor units, such as cents.

### Signature feature: build your game-night kit

Offer two or three curated templates, such as “RPG session” and “card night.” Each template has explicit slots: for example, a dice set, a tray, and a playmat. Customers select an eligible variant for each slot, see a running total, and add the complete kit to their cart.

Initial kits are composed of ordinary cart items and use existing stock. Validate all selected items before adding the kit. If one selection is unavailable, explain which one needs replacing. Keep the kit total equal to the sum of its items initially; add bundle discounts only after checkout and coupon rules are tested.

For a card-night template, eligibility can be a simple explicit card-size match. Do not infer compatibility from product names.

### After the core journey

- Future restock subscriptions for unavailable variants, with product-page controls
  and queued notifications once the subscription and delivery flow exists.
- One coupon type, such as a percentage discount with a minimum subtotal and expiry. Permit one coupon per order.
- Customer reviews linked to a fulfilled demo order; administrators can moderate them.
- Compare up to three products within the same category using shared specification keys.

For the first portfolio release, implement the single percentage-coupon type. The wishlist was removed at
the user’s request; restock notifications are a future queued-mail extension. Reviews and product comparison form a backlog.

## 5. Administration

Use Filament for catalogue, variant, inventory, and order management. Establish a customer role and an administrator role.

Administrators can:

- Create/edit products and variants, upload images, and publish/unpublish listings.
- Adjust stock with a reason and inspect stock movements.
- View orders, inspect their item/price snapshots, and perform valid status transitions.
- Manage kit templates and eligible products.
- Manage the chosen coupon/review features when introduced.
- Run a CSV catalogue import and inspect a summary of accepted and rejected rows.

Start imports with product metadata and variant SKUs. Make repeated imports update existing SKUs rather than duplicate them. Add bulk stock changes as a separate operation with an audit trail.

For public portfolio access, use a demo-admin role with limited permissions, or demonstrate the full admin privately. Keep infrastructure credentials separate from application roles.

## 6. Data model

| Entity | Main purpose and rules |
| --- | --- |
| User | Account and customer/admin role |
| Category | Category name, slug, and the specification keys used by its products |
| Product | Title, slug, description, category, publication state, and structured specifications |
| ProductVariant | Unique SKU, option values, price in cents, stock quantity, active state |
| ProductImage | Storage key, alternative text, position, processing status; optionally associated with a variant |
| Cart / CartItem | Customer or guest-session ownership; one item per cart/variant pair |
| Order | Customer, unique checkout key, address snapshot, subtotal, shipping, discount, total, status |
| OrderItem | Product/variant identifiers plus immutable title, SKU, unit-price, and quantity snapshots |
| InventoryMovement | Variant, quantity delta, reason, actor, and optional order reference |
| KitTemplate / KitSlot | Template, required slots, eligible products, and explicit compatibility constraints |
| SavedKit / SavedKitItem | Customer's chosen template and variants; add if saving kits is included |
| Coupon / CouponRedemption | Discount rule and its usage; enhancement |
| Review | Customer, product, rating, text, related order, moderation state; enhancement |

Use relational constraints for ownership, unique SKUs, and unique cart lines. Category-specific specifications can live in JSONB initially, while frequently used filters get explicit fields or indexes as measurements justify them.

Index catalogue sort/filter fields and foreign keys. Keep assets in file/object storage and persist their keys in PostgreSQL.

## 7. Business rules worth testing

- Adding a variant twice combines quantities; different variants remain separate lines.
- Cart prices are rechecked at checkout. A stale cart does not determine the amount charged by the simulator.
- Checkout validates stock, creates an order, and decrements stock in one database transaction. Concurrent purchases of the last unit produce one success and one availability error.
- A unique checkout key makes repeated submissions return the existing order rather than create another order or decrement stock again.
- The order retains its original item prices and names after catalogue edits.
- Cancelling an eligible order restores stock once. Repeating cancellation has no additional effect.
- Customers access only their own cart, saved kits, and orders.
- Invalid order transitions fail; an already cancelled order cannot be shipped.
- Whole-kit additions fail clearly if a selected item cannot be added.
- Retried jobs do not duplicate emails, imports, or processed image records. Test failure recovery, not just happy-path execution.

The first payment simulator can confirm or decline a test purchase before the order transaction. A declined simulation creates no placed order and consumes no stock. A real provider's test mode and asynchronous payment callbacks are a later, separate exercise.

## 8. Application architecture

Use the stack you already know: Laravel, Vue, Inertia, PostgreSQL, and Filament. Choose compatible supported package versions at project kickoff.

Keep one application and one database. Organize business logic around catalogue, cart, checkout, inventory, kits, and imports. Put transaction-sensitive actions in explicit application services so they can be tested independently from controllers and pages.

Local development uses Docker Compose with the application, PostgreSQL, a queue worker, and an email catcher. Add an image-processing worker only when that feature exists. Store files locally behind an interchangeable storage interface before connecting S3.

Keep separate development and deployable Docker configurations. Build PHP dependencies and frontend assets into a release image in CI. Avoid relying on a source-code bind mount or frontend development server for the cloud deployment.

## 9. AWS learning stages

### A. First cloud deployment

- One small EC2 instance runs the application, PostgreSQL, and a light queue worker in containers.
- Persistent EBS storage holds the database. Keep a scheduled database export and practise restoring it into a separate local database.
- Set up HTTPS and application health checks.
- Use an instance role for AWS API access and runtime configuration with an appropriate parameter store.

A 2 GB server is a starting hypothesis for light demo traffic, not a guaranteed capacity target. Measure memory and response times; reduce worker concurrency or resize for particular exercises if necessary.

### B. AWS integrations tied to product behaviour

| Store behaviour | AWS exercise | Evidence to retain |
| --- | --- | --- |
| Product image uploads | S3 object storage | Upload, authorized access, and a deleted/replaced asset lifecycle |
| Thumbnail generation | Queued Laravel image processing; optionally Lambda as a later comparison | Original and derived images, a retry, and processing logs |
| Demo order confirmations | SES sandbox | Message received by a verified test recipient or mailbox simulator |
| Catalogue CSV imports | SQS queue plus a Laravel worker | Import summary, a failed job, and successful retry |
| Application failures | CloudWatch logs and alarms | A deliberately triggered error, diagnosis, and alarm evidence |
| Static image delivery | CloudFront | Cache behaviour and a before/after delivery measurement |

Use the AWS services available to the chosen account/region. Check eligibility during setup and keep the Free plan unless intentionally choosing a paid experiment.

### C. Reproducible infrastructure

Describe the network, security groups, instance, storage, buckets, queues, instance role, and deployment role in Terraform. Keep state in an appropriate backend and manage secrets separately from committed configuration.

Practise building an environment from scratch, deploying a tagged release, restoring a database backup, and removing the experiment's resources. Document the resources intentionally retained for data preservation.

### D. Short advanced exercises

Choose one exercise at a time: migrate a database copy to RDS; deploy the application to ECS; put two application replicas behind a load balancer; or simulate a traffic spike and inspect the bottleneck.

Keep these exercises isolated from the baseline demo and remove them afterward. Record architecture choices and results. Running every advanced service continuously is a different budget from operating one demo server.

## 10. CI/CD design

On a pull request:

1. Install dependencies reproducibly.
2. Run formatting/static checks and backend tests against PostgreSQL.
3. Build frontend assets and the release container.
4. Run a small browser test covering browse → variant selection → cart → demo checkout.

On a release:

1. Run the same required checks.
2. Tag the image with the commit SHA and publish it to ECR.
3. Authenticate to AWS using GitHub OIDC and a narrowly scoped deployment role.
4. Deploy the image and run required migrations.
5. Run readiness and smoke checks, and record the deployed SHA.
6. Restore the previous application image if release validation fails.

Keep database changes backward-compatible across adjacent releases. Reverting an image does not reverse a migration. Practise migration failures and failed health checks before relying on automatic rollback.

Build once and deploy that same image; do not rebuild dependencies on the small EC2 server. Serialize deployments to the same environment. Keep CI checks active from the first local milestone so deployment automation builds on a tested application.

## 11. Cost and environment policy

For a new eligible AWS customer, the current Free plan provides $100 initially and up to $100 more through qualifying activities. It ends after six months or when credits are exhausted, whichever comes first. This is the cloud learning window, not permanent free hosting.

Develop the core application locally before starting that window. Plan one cloud demo environment; use local or temporary environments for ordinary feature testing.

Use a planning target of approximately $25–30/month in AWS credit consumption for the basic demo and small integrations. This is a budget target, not a quote or benchmark. Region, selected instance, runtime, storage, CPU surplus, image processing, and logging affect actual usage.

At a constant $25/month, $100 lasts four months. Earning the full $200 would cover the six-month plan duration at that rate, with some remaining credit for experiments. Track actual spending before adding services.

- Schedule the demo server off when it is not needed. Storage and retained addresses may still incur usage.
- Give logs explicit retention and keep a small number of release images/backups.
- Set usage/credit alerts; alerts report spending and do not themselves stop all resources.
- Price RDS, load balancers, and NAT gateways before provisioning an exercise.
- Export the database and assets before the free environment ends. Keep local development usable independently of AWS.

GitHub Actions usage has its own allowance/billing and is outside the AWS credit balance. A purchased domain is also outside this demo's assumed AWS budget.

## 12. Milestones and completion gates

| Milestone | Deliverable | Completion gate |
| --- | --- | --- |
| 1. Foundations | Repository, local containers, schema, 12 products, initial CI | Another developer can start the app from documented steps |
| 2. Shopping | Catalogue, variants, accounts, cart | Core browsing/cart browser test passes |
| 3. Orders | Demo checkout, inventory, order history, admin transitions | Idempotency, concurrency, ownership, and cancellation tests pass |
| 4. Store identity | Game-night kit builder and percentage coupons | A complete kit can be purchased as a simulated order |
| 5. Cloud release | EC2 demo, release image, automated deployment | A tagged release deploys with a verified health check |
| 6. AWS workflows | S3, SQS, SES, monitoring | Demonstrated upload, background job, test email, and observable failure |
| 7. Operations | Terraform, backups, restore, rollback, shutdown schedule | Environment recreation, restore, and failed-release exercise documented |
| 8. Portfolio finish | ~75 products, coherent UX, architecture notes, demo video | Customer and administrator walkthroughs plus operational evidence are ready |

These are completion gates rather than calendar commitments. Estimate dates after the first shopping milestone reveals your development pace.

## 13. Optional backlog

Add real payment-provider test mode, asynchronous payment callbacks with reservations, saved/shareable kits, review moderation, a second kit template, category-specific comparisons, discount bundles, or short ECS/RDS exercises after the baseline is complete.

Treat multi-vendor selling, multiple warehouses, real shipping integrations, subscriptions, many currencies, a large recommendation engine, and Kubernetes as independent later projects. They would materially enlarge this app's delivery scope.

## 14. Portfolio evidence

Prepare a short walkthrough showing variant selection, kit building, simulated checkout, administrator fulfilment, and an image/import background job. Include a release pipeline screenshot, a deployment diagram, a rollback example, a backup restore result, and a cost report.

Explain why you started with one server, which services you moved out of it, and what each move taught you. This gives a reviewer evidence of operational understanding alongside application development.

## Sources and reference files

- [Wood Furniture seeder](/home/cherygo/phpStorm/Wood-Furniture/database/seeders/DatabaseSeeder.php:24)
- [Wood Furniture catalogue controller](/home/cherygo/phpStorm/Wood-Furniture/app/Http/Controllers/FurnitureController.php:11)
- [Wood Furniture CI workflow](/home/cherygo/phpStorm/Wood-Furniture/.github/workflows/tests.yml:1)
- [AWS Free Tier FAQ](https://aws.amazon.com/free/free-tier-faqs/)
- [EC2 instance lifecycle and billing](https://docs.aws.amazon.com/AWSEC2/latest/UserGuide/ec2-instance-lifecycle.html)
- [GitHub Actions OIDC for AWS](https://docs.github.com/en/actions/how-tos/secure-your-work/security-harden-deployments/oidc-in-aws)
- [S3](https://aws.amazon.com/s3/), [SQS pricing and request allowances](https://aws.amazon.com/sqs/pricing/), [ECR pricing](https://aws.amazon.com/ecr/pricing/)
- [SES sandbox](https://docs.aws.amazon.com/ses/latest/dg/request-production-access.html)
- [CloudWatch pricing](https://aws.amazon.com/cloudwatch/pricing/), [CloudFront plans](https://aws.amazon.com/cloudfront/pricing/)
