# Frontend and AWS decisions

Research checked on 13 October 2026. Recommendations apply to this demo's scope
and DevOps goals; they are not benchmarks or AWS cost quotes. The scaffold uses
Laravel 13/PHP 8.4 and PostgreSQL 16.

## Frontend recommendation: Vue with Inertia

Use Vue for the storefront and Inertia to connect pages to Laravel controllers.
The kit builder is the deciding feature: coordinated variant selections,
eligibility rules, running totals, stock messages, and cart updates benefit from
component state. Filters, galleries, and coupon feedback add more uses
for reusable components. This follows the familiar Wood Furniture stack while
supporting a richer store.

This is a judgment about this app, based on the capabilities documented by
[Laravel](https://laravel.com/docs/13.x/frontend),
[Vue](https://vuejs.org/guide/introduction.html),
[Inertia](https://inertiajs.com/docs/v3/installation/server-side-setup), and
[Alpine](https://alpinejs.dev/start-here).

| Option | Fit for this store | Tradeoff | Recommendation |
| --- | --- | --- | --- |
| Plain Blade | Catalogue pages, forms, accounts, and server-rendered HTML | Dynamic kits/cart need page reloads or more custom JavaScript | Good for a smaller store; third choice for the planned experience |
| Blade + Alpine | Menus, galleries, variant controls, and a modest kit builder | Coordinating many widgets, requests, errors, and shared state takes discipline as the UI grows | Best alternative if keeping frontend work small is the priority |
| Vue + Inertia | Coordinated kit selections, cart interactions, reusable product components, and form state | More JavaScript/tooling; SEO needs an explicit choice | Recommended for the complete planned storefront |

Alpine normally enhances Blade; it is not a separate page renderer. Plain Blade
can still use Vite/Tailwind and small JavaScript modules. All three can implement
this store. Seventy-five products alone does not justify Vue; interactions do.

Inertia has an official Laravel adapter. Laravel keeps routes, controllers,
session authentication, validation, and authorization; an initial Vue/Inertia app
does not need a separately deployed API or client router.
[Inertia server setup](https://inertiajs.com/docs/v3/installation/server-side-setup).

Keep prices, stock, compatibility, permissions, and checkout in PHP; client totals
are previews. Preserve catalogue filters in URLs. Use one storefront framework.
Filament's admin uses its own Livewire/Alpine stack independently of Vue.
Filament 5.10.2 and Livewire 4.4.7 are installed with the locked Laravel 13.36.0
and PHP 8.4 stack (compatibility checked 16 October 2026 against the official
[Filament installation requirements](https://filamentphp.com/docs/5.x/introduction/installation)
and Composer's resolved constraints). Its compiled assets are published during
Composer installation; there is no additional Node renderer or separate backend.
The panel uses the existing session guard, explicit admin policies, audited locked
stock changes, and order actions. Image records/snapshots save disk names and keys,
so seeded catalogue images and public uploads resolve through Laravel Storage.

Begin without Inertia SSR for this demo, so production needs no Node rendering
process. Its initial HTML without SSR is not equivalent to Blade's rendered
product content for indexing. If organic discovery becomes a goal, deliberately
add SSR or use Blade for public product pages. SSR adds a supervised runtime and
deployment checks. [Inertia SSR](https://inertiajs.com/docs/v3/advanced/server-side-rendering).

The user selected Vue/Inertia. Vue 3, Inertia 3, and their Vite plugins are now
installed; homepage, catalogue, and product pages render through Laravel's
Inertia middleware and Blade document shell. SSR is disabled. Accounts and
persistent carts, simulated checkout and orders are implemented. This is adapter
integration into the existing scaffold, not the complete official authentication starter kit.

Update, 14 October 2026: the user selected the Studio Supply visual direction
(replaced by the Punchboard redesign on 30 October 2026; see `DESIGN.md`).
Stages 1 and 2 now implement the responsive homepage/shared storefront and a
PostgreSQL catalogue with dedicated product pages. Stage 3 adds session accounts
and persistent guest/account carts. Stage 4 adds simulated checkout, immutable
orders, stock movements and cancellation with Bulgaria/€5.00 shipping (16 October
2026). `docs/IMPLEMENTATION_PLAN.md` records the current delivery sequence; the original research below remains architecture context.

## Laravel integrates well with AWS

Laravel supplies application interfaces and supported AWS drivers; AWS hosts the
processes/services. Most integrations need configuration and an SDK/adapter,
rather than replacement business logic.

| App need | AWS service | Laravel integration / operational detail |
| --- | --- | --- |
| Product images | S3, later CloudFront | Existing `s3` disk; add `league/flysystem-aws-s3-v3:^3.0`, configure bucket/region, use `Storage` |
| Imports/thumbnails | SQS | Existing queue connection; add `aws/aws-sdk-php:^3.0`, configure queue URL/region, run a Laravel worker |
| Demo order email | SES | Built-in mail transport with AWS SDK; verified sender and sandbox recipients/mailbox simulator |
| Relational data | RDS PostgreSQL | Existing `pdo_pgsql` connection; change host/credentials and configure validated TLS, network access, and migrations |
| Container releases | ECR | Store the image built/tested in CI; EC2/ECS pulls the same commit-tagged image |
| Logs/failures | CloudWatch | Emit logs to stderr; configure a host agent or container log driver and alarms |
| Runtime access | IAM roles | SDK credential chain supports EC2 instance/ECS task roles; avoid long-lived application keys |

Sources: [S3](https://laravel.com/docs/13.x/filesystem#s3-driver-configuration),
[queues](https://laravel.com/docs/13.x/queues#driver-prerequisites),
[SES](https://laravel.com/docs/13.x/mail#ses-driver),
[RDS PostgreSQL](https://docs.aws.amazon.com/AmazonRDS/latest/UserGuide/CHAP_PostgreSQL.html),
[SDK credentials](https://docs.aws.amazon.com/sdk-for-php/v3/developer-guide/guide_credentials_default_chain.html),
[CloudWatch container logs](https://docs.aws.amazon.com/AmazonECS/latest/developerguide/using_awslogs.html).

These integrations are documented but not activated. Local files, database
queues, and log mail keep development independent of AWS. SQS still needs a worker
and retry/visibility-timeout settings; it does not automatically execute PHP.
Horizon requires Redis queues and is not the proposed SQS dashboard.
[Laravel queues](https://laravel.com/docs/13.x/queues).

## Hosting choices

**Start with EC2 and containers.** This fits the goal of learning operations
directly: packaging PHP/assets, HTTPS, workers, persistent storage, backups,
deployments, monitoring, and rollback. PostgreSQL on the instance initially
reduces separately metered services but creates one failure domain. Backups must
leave the instance and be restore-tested. Measure memory rather than sizing from
the catalogue's product count.

A cloud release needs a separate Dockerfile/configuration: production PHP web
serving with `/public` as document root, built assets/dependencies,
`APP_DEBUG=false`, stable `APP_KEY`, runtime secrets, persistent files or S3,
worker supervision, and a scheduler. Current Compose is local PostgreSQL/Mailpit
only. Avoid deploying `artisan serve`, Vite's dev server, or a source bind mount.
[Laravel deployment](https://laravel.com/docs/13.x/deployment).

**Elastic Beanstalk is a managed alternative.** AWS documents PHP platforms and a
Laravel tutorial. It manages more environment/deployment work, making it a useful
comparison after EC2. The tutorial contains old Laravel examples; select a
current platform compatible with PHP 8.4 and adapt document-root/environment
settings. Workers and scheduler lifecycle still need a design.
[PHP platform](https://docs.aws.amazon.com/elasticbeanstalk/latest/dg/create_deploy_PHP.container.html),
[Laravel tutorial](https://docs.aws.amazon.com/elasticbeanstalk/latest/dg/php-laravel-tutorial.html).

**ECS is a later orchestration exercise.** Separate web and worker tasks, use ECR
and task roles, run migrations as a one-off task, and move shared state outside
app containers. Fargate manages compute; ECS on EC2 exposes host management.
Load balancers, RDS, networking, and retained resources change the budget: price
the specific exercise first.
[ECS overview](https://docs.aws.amazon.com/AmazonECS/latest/developerguide/Welcome.html).

**Lambda/Vapor is an optional serverless comparison.** Vapor targets Laravel on
Lambda and integrates queues/databases/CDN services. It offers a limited sandbox
and paid subscription features; AWS resources retain their own usage costs.
It hides some server/container operations the user wants to learn, so it is not
the first recommendation. Verify current runtime support and plan limits.
[Vapor documentation](https://docs.vapor.build/introduction).

## Learning sequence

1. Finish local shopping and meaningful PostgreSQL tests.
2. Build a release image in CI; deploy to EC2 with HTTPS, backups, and workers.
3. Add ECR, GitHub Actions OIDC, readiness checks, and image rollback.
4. Add S3, SQS, SES sandbox, and CloudWatch evidence one integration at a time.
5. Recreate with Terraform; practise restore and teardown.
6. Compare temporary RDS/ECS or Beanstalk to the baseline.

GitHub OIDC supplies temporary deployment credentials. Constrain trust to the
repository and release branch/environment; deployment and application runtime
roles serve different purposes.
[GitHub OIDC](https://docs.github.com/en/actions/how-tos/secure-your-work/security-harden-deployments/oidc-in-aws).

## Cost boundary

AWS currently offers eligible new customers $100 initially and up to $100 more
through activities; the Free plan lasts up to six months or until credits run
out. It is a learning window, not permanently free hosting. Verify account/region
eligibility and current pricing when provisioning. Retained storage, addresses,
images, logs, and backups can consume credits after compute stops. Budget alerts
do not guarantee shutdown. The product plan's $25–30/month is a planning target,
not a quote for provisioned infrastructure.
[AWS Free Tier FAQ](https://aws.amazon.com/free/free-tier-faqs/),
[EC2 billing](https://docs.aws.amazon.com/AWSEC2/latest/UserGuide/ec2-instance-lifecycle.html).

No AWS resources or credentials are created by this foundation task.
