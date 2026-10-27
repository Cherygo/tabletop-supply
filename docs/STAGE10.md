# Stage 10 — AWS prerequisites

Prepared 27 October 2026. The policy documents and commands in this guide are
**prepared, not applied**. Stage 10 remains in progress; this guide launches no
server or AWS resource merely by being present in the repository.

## Verified account setup

- The user created an AWS project through `settings.aws.com/projects`, enabled
  MFA and reported the Free plan with $100 in credits.
- Verified CLI destination: account `988038089335`, Stockholm `eu-north-1`, named
  profile `tabletop-supply`. AWS CLI 2.38.6 is installed under the local user's
  directory. Browser login uses temporary credentials outside Git.
- Verified private repository:
  `988038089335.dkr.ecr.eu-north-1.amazonaws.com/tabletop-supply`.
  Tags are immutable, encryption is AES-256 and the repository is empty.
- There is no ECR lifecycle policy and no Tabletop-specific IAM role yet.
- The user selected a temporary hostname for initial HTTPS. The actual hostname
  and DNS/control will be verified during Stage 11.

Project signup gives its owner administrative access. The existing managed role
is `arn:aws:iam::988038089335:role/managed/AccountFullAccessRole`. Do not modify it.
AWS's [signup comparison](https://docs.aws.amazon.com/accounts/latest/reference/sign-up-for-aws.html)
explains how this differs from conventional root/IAM-user setup. Upgrading the
plan or activating advanced features is not part of these instructions.

## 1. Costs and alerts before launching EC2

Proposed baseline: Linux x86-64 `t3.small` (2 vCPU, 2 GiB), 30 GB gp3 storage,
one retained public IPv4 address and a 1 GB allowance for private ECR images.
The existing image is `linux/amd64`; an ARM/Graviton instance requires a
separately built and tested image.

Public Stockholm rates retrieved on 27 October 2026, using 730 hours/month:

- EC2: $0.0216/hour × 730 = $15.768/month.
- gp3: $0.0836/GB-month × 30 = $2.508/month, at baseline gp3 performance.
- Public IPv4: $0.005/hour × 730 = $3.65/month.
- Private ECR standard storage: $0.10/GB-month × 1 = $0.10/month.

**Estimated baseline: $22.03/month before credits.** This assumes continuous
operation and a retained address. Backups, logs, traffic, additional provisioned
disk performance, any T3 surplus CPU charges, domain purchases and taxes are
excluded. This is not a complete bill or a six-month hosting promise. Verify
memory/headroom during deployment. Choose standard CPU credits at launch to
avoid surplus-credit charges; sustained CPU then has a performance limit. See
[standard CPU-credit behavior](https://docs.aws.amazon.com/AWSEC2/latest/UserGuide/burstable-performance-instances-standard-mode.html).

Sources: regional public price lists for
[EC2/EBS](https://pricing.us-east-1.amazonaws.com/offers/v1.0/aws/AmazonEC2/current/eu-north-1/index.csv),
[IPv4](https://pricing.us-east-1.amazonaws.com/offers/v1.0/aws/AmazonVPC/current/eu-north-1/index.csv),
[ECR](https://pricing.us-east-1.amazonaws.com/offers/v1.0/aws/AmazonECR/current/eu-north-1/index.csv).
Recheck rates and account eligibility immediately before launch.

In AWS Settings → **Billing**, record your actual credit expiry and plan end
date. The $100 is a shared credit balance, not a monthly allowance. Paid-plan
project [spend limits](https://docs.aws.amazon.com/accounts/latest/reference/create-spend-limit.html)
are separate from ordinary budget alerts. Keep the Free plan for this preparation.

For email warnings, open Billing and Cost Management → **Budgets** → **Create
budget**, customize a monthly cost budget and use $25 as an initial alert target.
Exclude credit/refund offsets in advanced cost types so the budget reveals
resource consumption while credits cover the bill. Set actual-cost email alerts
at 80% and 100%, plus a forecast alert at 100%. Check the account/project scope
and cost preview. Forecasts need historical data; AWS currently documents five
weeks. Actual alerts matter immediately. Budgets update with a delay and do not
stop resources. $25 is a warning target, not a complete cost allowance. This
budget has not been created for you.

References: [cost budget setup](https://docs.aws.amazon.com/cost-management/latest/userguide/create-cost-budget.html),
[budget behavior](https://docs.aws.amazon.com/cost-management/latest/userguide/bcm-lite-use-budget.html).

## 2. Separate owner, publisher and server permissions

- **Owner profile:** existing browser login for bootstrap/admin work.
- **TabletopSupplyPublisher:** short-lived assumed role for pushing, pulling and
  inspecting images in this repository only. No repository deletion, EC2 or IAM
  administration. Initially only the verified owner role can assume it.
- **TabletopSupplyRuntime:** EC2-assumed role for pulling from this repository.
  Attach `AmazonSSMManagedInstanceCore` for its Systems Manager agent. No image
  publishing permissions. Additional backup/storage access comes later.

A **trust policy** answers who can assume the role; a **permission policy** says
what it can do. `ecr:GetAuthorizationToken` requires resource `*`, restricted
here to Stockholm. Repository operations use the exact repository ARN. A token
does not give access to unrelated repositories without repository permissions.

Review these inputs before applying them:

- [Publisher trust](aws/publisher-trust.json)
- [Publisher ECR permissions](aws/publisher-ecr.json)
- [EC2 trust](aws/runtime-trust.json)
- [Runtime ECR permissions](aws/runtime-ecr.json)

The following commands are first-time creation steps, not an idempotent script.
If a named role/profile already exists, inspect it rather than deleting or
overwriting it. Run from the repository root. IAM changes can take time to
propagate.

```sh
export AWS_PROFILE=tabletop-supply
export AWS_REGION=eu-north-1
aws sts get-caller-identity --query Account --output text
# Must show 988038089335 before any modifying command below.

aws iam create-role --role-name TabletopSupplyPublisher --assume-role-policy-document file://docs/aws/publisher-trust.json --tags Key=Project,Value=tabletop-supply
aws iam put-role-policy --role-name TabletopSupplyPublisher --policy-name TabletopEcrPublish --policy-document file://docs/aws/publisher-ecr.json

aws iam create-role --role-name TabletopSupplyRuntime --assume-role-policy-document file://docs/aws/runtime-trust.json --tags Key=Project,Value=tabletop-supply
aws iam put-role-policy --role-name TabletopSupplyRuntime --policy-name TabletopEcrPull --policy-document file://docs/aws/runtime-ecr.json
aws iam attach-role-policy --role-name TabletopSupplyRuntime --policy-arn arn:aws:iam::aws:policy/AmazonSSMManagedInstanceCore
aws iam create-instance-profile --instance-profile-name TabletopSupplyRuntime --tags Key=Project,Value=tabletop-supply
aws iam add-role-to-instance-profile --instance-profile-name TabletopSupplyRuntime --role-name TabletopSupplyRuntime

aws configure set role_arn arn:aws:iam::988038089335:role/TabletopSupplyPublisher --profile tabletop-supply-publisher
aws configure set source_profile tabletop-supply --profile tabletop-supply-publisher
aws configure set region eu-north-1 --profile tabletop-supply-publisher
aws sts get-caller-identity --profile tabletop-supply-publisher
aws ecr describe-repositories --profile tabletop-supply-publisher --registry-id 988038089335 --repository-names tabletop-supply
```

The publisher profile assumes the restricted role through the owner's temporary
login. It creates no permanent access key. Renew the source login with
`aws login --profile tabletop-supply --region eu-north-1` when required. Never
copy credential output into chat, Git or a server environment file.

Select the `TabletopSupplyRuntime` instance profile when launching EC2. Actual
image pulling and SSM connectivity must be verified in Stage 11. Keep the
database inaccessible from the public network.

GitHub Actions stays CI-only. Stage 12 adds a separate GitHub OIDC trust policy
scoped to the repository and approved release branch/environment.

References: [ECR push permissions](https://docs.aws.amazon.com/AmazonECR/latest/userguide/image-push-iam.html),
[EC2 roles/profiles](https://docs.aws.amazon.com/AWSEC2/latest/UserGuide/attach-iam-role.html),
[SSM permissions](https://docs.aws.amazon.com/systems-manager/latest/userguide/setup-instance-permissions.html).

## 3. Expire untagged images and preserve rollback releases

Open ECR → **Private repositories** → `tabletop-supply` → **Lifecycle policy**.
Use [ecr-lifecycle.json](aws/ecr-lifecycle.json) as the JSON policy and preview
before saving. It expires only untagged images older than seven days **since
push**, not seven days since their tags were removed.

CLI preview:

```sh
aws ecr get-lifecycle-policy --profile tabletop-supply --region eu-north-1 --registry-id 988038089335 --repository-name tabletop-supply
# LifecyclePolicyNotFoundException is expected if no policy exists yet.
aws ecr start-lifecycle-policy-preview --profile tabletop-supply --region eu-north-1 --registry-id 988038089335 --repository-name tabletop-supply --lifecycle-policy-text file://docs/aws/ecr-lifecycle.json
aws ecr get-lifecycle-policy-preview --profile tabletop-supply --region eu-north-1 --registry-id 988038089335 --repository-name tabletop-supply
```

If preview is `IN_PROGRESS`, read it again after AWS completes it. Inspect which
digests would expire. The repository was empty during preparation. If a
different policy now exists, review it before replacing it. After that review:

```sh
aws ecr put-lifecycle-policy --profile tabletop-supply --region eu-north-1 --registry-id 988038089335 --repository-name tabletop-supply --lifecycle-policy-text file://docs/aws/ecr-lifecycle.json
aws ecr get-lifecycle-policy --profile tabletop-supply --region eu-north-1 --registry-id 988038089335 --repository-name tabletop-supply
```

Current and rollback images must retain immutable release tags. This rule keeps
all tagged images, so it does not bound total registry storage. Prune older
tagged images deliberately after checking the deployed and rollback digests.
An automatic "keep latest five" policy can remove a live release while newer
candidates are still being tested.

Reference: [ECR lifecycle examples](https://docs.aws.amazon.com/AmazonECR/latest/userguide/lifecycle_policy_examples.html).

## Completion gate

Preparation includes actual account/region and repository checks, owner-role ARN
lookup, current lifecycle/role inventory, pricing lookup and local JSON parsing.
AWS `SimulateCustomPolicy` allowed expected repository operations and denied
deletion, IAM administration, unrelated-repository access and other-region ECR
authentication for both policy documents. Publisher push was allowed; runtime
push was denied. ECR's lifecycle preview completed with zero images to expire.
No role, instance profile, active lifecycle policy or budget was created.
Simulation cannot prove every effective SCP, trust or role-session restriction;
actual assumption and read calls are required after applying the roles.

Stage 10 remains in progress until the alert/cost boundary is confirmed, roles
and instance profile are created and verified, cleanup is applied after preview,
and the temporary HTTPS plan is ready for deployment. Stage 11 then launches the
server and manually publishes the already-tested image.
