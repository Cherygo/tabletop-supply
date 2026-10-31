# GitHub OIDC setup — Stage 12 part 2

## Current status and account restriction

Preparation only: no IAM provider/role/document has been created by this part,
and no deployment has been sent. The live release is unchanged.

On 31 October 2026, read-only inspection confirmed:

- PR #12 is merged; main commit `895629d` contains the server deployment command.
- Repository `Cherygo/tabletop-supply` has ID `1417564888`, owner ID `146425661`.
  GitHub's OIDC customization API reports `use_default: true`,
  `use_immutable_subject: true` and prefix
  `repo:Cherygo@146425661/tabletop-supply@1417564888`.
- OIDC provider listing and direct lookup are explicitly denied by the managed
  project's organization policy `p-evcho3ws`. IAM's authorization report identifies
  its `DenyIAMActions` statement, even though AdministratorAccess allows the call.
  Another role policy cannot override that organization deny.
- EC2's SSM Agent is online at version `3.3.4793.0`, supporting `ENV_VAR` document
  parameters. `TabletopSupply-Deploy` does not exist yet. The existing human
  publisher/runtime roles remain unchanged.

This is a managed AWS project created through AWS Settings. It is not an ordinary
standalone account with unrestricted IAM federation. Review the account options
with the owner before attempting provider creation. Do not substitute permanent
AWS access keys or widen the existing runtime role as a workaround.

AWS distinguishes a [Paid Plan upgrade](https://docs.aws.amazon.com/accounts/latest/reference/upgrade-account.html)
from [advanced-feature activation](https://docs.aws.amazon.com/accounts/latest/reference/activate-advanced-features.html).
A paid upgrade alone does not enable advanced features. Advanced activation
requires upgrading first, is irreversible, transfers organization governance to
the owner and removes project spend limits. Usage beyond available credits can
be billed; budget alerts do not stop resources. Check current credits, spending,
payment and account-wide effects before choosing either change. We have not
activated or recommended proceeding through a confirmation screen.

For inspection only, AWS documents **AWS Settings → Projects → Actions → Explore
advanced features**. The user should review the options without activating them,
then decide whether to keep manual releases or continue the account transition.
Recheck the actual OIDC deny after any authorized change; do not assume that a
Paid Plan upgrade alone resolves it. Existing manual releases remain usable.

## Reviewed roles and permissions

Both new roles use [github-oidc-trust.json](aws/github-oidc-trust.json):

- Provider: `https://token.actions.githubusercontent.com`.
- Audience: `sts.amazonaws.com`.
- Exact subject:
  `repo:Cherygo@146425661/tabletop-supply@1417564888:ref:refs/heads/main`.

This matches GitHub's verified immutable subject configuration, not the older
name-only example. Feature branches, pull-request subjects, another repository
or another audience do not match. No job environment is used: adding an
environment changes the subject and requires deliberate trust changes. Main
workflows granted `id-token: write` can request this identity; review changes to
main/workflows accordingly. This trust does not identify one particular workflow
file or prove the selected image passed CI; artifact validation is part 3.

| New role | Inline permission file | Scope |
| --- | --- | --- |
| `TabletopSupplyGitHubPublisher` | [publisher-ecr.json](aws/publisher-ecr.json) | Authenticate to ECR in Stockholm; publish/read only `tabletop-supply` |
| `TabletopSupplyGitHubDeployer` | [github-deployer-ssm.json](aws/github-deployer-ssm.json) | Invoke only `TabletopSupply-Deploy` on `i-0cbc6b61ba83481fc`; read that document and command results in Stockholm |

The publisher's ECR token action requires `Resource: "*"`; repository operations
remain scoped to the one ARN. The deployer's `GetCommandInvocation` also requires
`Resource: "*"` because AWS does not support resource-level scoping for that
action. **It can read other known command invocation IDs in this account/Region**,
not only its own output. It cannot list commands, start sessions, send arbitrary
shell documents, edit documents/roles or publish images. Do not put secrets into
SSM command output. This read limitation is explicit, not an instance-level
guarantee that IAM cannot enforce.

No `iam:PassRole`, administrative policy, permanent key or ECR write permission
is granted to the deployer. The human `TabbleSupplyPublisher` role and EC2
`TabletopSupplyRuntime` role are retained separately.

## Restricted SSM operation

[deploy-document.json](aws/deploy-document.json) is a Command document named
`TabletopSupply-Deploy`, schema 2.2. Four parameters accept only the repository's
digest, full revision, expected current digest and a simple deployment ID. Values
are passed through quoted `SSM_*` environment variables, never inserted as shell
code. Older agents lacking `ENV_VAR` support fail on missing values; there is no
unsafe string-interpolation fallback.

The document can only invoke `/usr/local/sbin/tabletop-supply-deploy`. The fixed
entrypoint must be installed/reviewed in part 4, where ECR pulling and the
deployment command are connected. It is **not installed by this part**. Creating
the document does not execute it, and it must not be run yet. Identity validation
reads version `1` and compares its full JSON content with the reviewed file.

Later deployment must pin the reviewed document version/content, not silently use
`$LATEST`. IAM scopes the document name, not an immutable content hash; a human
administrator can change the document. GitHub's roles cannot change it.

## Manual setup after the account restriction is resolved

These are a reviewable sequence, not instructions to bypass the account gate.
Use account `988038089335`. IAM is global; Systems Manager uses `eu-north-1`.

1. In **IAM → Identity providers**, verify or add an OpenID Connect provider with
   URL `https://token.actions.githubusercontent.com` and audience
   `sts.amazonaws.com`. Reuse a matching existing provider rather than deleting
   it. Let the console verify its TLS metadata; do not paste an old tutorial's
   hard-coded certificate thumbprint.
2. In **IAM → Roles → Create role → Custom trust policy**, use the trust JSON
   above. Create `TabletopSupplyGitHubPublisher` without broad managed policies.
   Add an inline policy from `publisher-ecr.json`, named
   `TabletopSupplyGitHubEcr`. Keep the role's maximum session duration at one hour.
3. In **Systems Manager → Documents → Create document → Command or Session**,
   choose **Command**, name it `TabletopSupply-Deploy`, choose JSON, and enter
   `deploy-document.json`. Create it as version 1. Do not choose Run command.
4. Create `TabletopSupplyGitHubDeployer` using the same exact trust file and an
   inline policy from `github-deployer-ssm.json`, named
   `TabletopSupplyGitHubDeploy`. Keep the role's maximum session duration at one hour.
5. Report completion so the agent can check provider audience, both trusts and
   inline policies, document version/content, and unchanged runtime roles through
   read-only APIs. If any screen returns the organization deny, stop and report
   it; adding another Allow cannot fix it.

## Manual identity workflow

After this PR is merged, **Actions → AWS identity check → Run workflow → main**
offers `verify_aws_roles`:

- **Unchecked (default):** request a GitHub OIDC token, validate its diagnostic
  claims against the reviewed identity, and print only the expected claim subset.
  This is usable while AWS federation is blocked. It does not validate the token's
  signature or prove that AWS trusts it.
- **Checked, only after setup:** AWS STS validates the signed token and issues
  temporary 15-minute sessions for each role. Verify caller identities, read the
  one ECR repository, and read/compare deployment document version 1. No image is
  published and no SSM command is sent.

The token is kept in a private temporary file and deleted on success/failure;
credentials stay in memory and child-process environment, never GitHub secrets,
outputs or artifacts. The workflow never runs on a push or PR and has no cloud
deployment operation. It refuses a different repository/branch/event itself too.
No user-entered role ARN is accepted. Tokens and raw AWS error outputs are not
printed; safe failure codes are reported.

Full part 2 completion requires actual role assumption and read checks. Offline
tests, policy validation/simulation and claim inspection alone do not establish
that organization policies permit federation or deployment.

## Validation and references

```sh
python3 -m unittest discover -s tests/infrastructure -p 'test_aws_identity.py'
```

Tests cover trust/permission scope, rejected branch/identity/parameter values,
shell syntax, claims-only behavior, allowed AWS read calls, secret handling and
temporary token cleanup. IAM Access Analyzer accepted the trust and both
permission policies with no error/security-warning findings. The trust's audience
type suggestion was reviewed: this is a single-valued audience with plain
`StringEquals`, without a set qualifier.

IAM custom-policy simulation allowed the named document and intended instance,
and implicitly denied `AWS-RunShellScript` and another instance. This validates
the supplied policy's resource matching only; it does not include the live
organization deny or prove that federation/execution succeeds.

- [GitHub OIDC reference](https://docs.github.com/en/actions/reference/security/oidc)
- [AWS OIDC provider setup](https://docs.aws.amazon.com/IAM/latest/UserGuide/id_roles_providers_create_oidc.html)
- [SSM parameter interpolation](https://docs.aws.amazon.com/systems-manager/latest/userguide/documents-schemas-features.html)
- [SSM authorization reference](https://docs.aws.amazon.com/service-authorization/latest/reference/list_ssm.html)
- [Managed project policies](https://docs.aws.amazon.com/accounts/latest/reference/scps-and-rcps-for-projects.html)
