# Local release preparation and ECR publishing

Stage 12 step 3 uses the existing human AWS login and scoped publisher profile.
GitHub OIDC/hosted deployment is deferred because the user chose to keep the
managed AWS Free Plan. No account upgrade, permanent access key or new IAM role
is needed by this command. It does not deploy to EC2.

## Prerequisites

Run from the reviewed checkout on Linux/WSL with Python 3.11+, GitHub CLI,
AWS CLI v2, and a running local Docker daemon. The existing `gh` login needs read
access to this private repository and its Actions artifacts. Existing GitHub CLI
2.45 is supported; no `--slurp` dependency is introduced.

Docker must use a local Unix socket. Remote/TLS Docker contexts and native Windows
named-pipe clients are deliberately unsupported. The same socket is selected for
image verification and isolated registry authentication, so changing Docker's
credential directory does not silently select another engine.

CI must have completed successfully on **main after merge**, including backend,
frontend and release jobs. A green PR run is not the main push run. The artifact
expires after three days; preparation refuses missing/expired artifacts. Rerun CI
for the intended main commit if needed. The selected commit must still be in
main history. Selection does not decide whether an older release is appropriate;
choose code you intend to publish, especially when newer fixes exist.

## 1. Select and prepare the release

Find a run ID using GitHub Actions or this read-only local command:

```sh
gh run list --repo Cherygo/tabletop-supply --workflow ci.yml \
    --branch main --event push --limit 5
```

Then, from this checkout, substitute the actual run ID:

```sh
python3 scripts/release/publish.py prepare --run MAIN_CI_RUN_ID
```

`--run` is the numeric GitHub Actions run ID, not a commit, PR number or job ID.
For example, run `41234146044` tested merged main commit `895629d`.

Preparation performs GitHub reads and local Docker load/save operations only:

1. Verify repository IDs, CI workflow path, main push event, successful latest
   attempt, required jobs and main ancestry.
2. Select exactly the matching artifact for that SHA/run/attempt. Verify the ZIP
   against GitHub's artifact digest, not just checksums inside the downloaded ZIP.
3. Accept only the three expected regular artifact files; reject unsafe paths,
   symlinks, duplicates and oversized archives.
4. Match image metadata to the selected CI identity, then use the existing image
   verifier for checksums, archived configuration, loaded revision/platform and
   re-saved configuration identity. No rebuild occurs.
5. Recheck that CI attempt/artifact identity did not change while preparing.

The JSON result includes source SHA, CI URL, artifact identity and portable image
configuration digest. Progress goes to stderr; stdout contains the JSON result.
Review it before choosing to publish. No AWS credentials are required here.

## 2. Authenticate and publish deliberately

The existing configuration has a browser-backed human profile
`tabletop-supply` and scoped role profile `tabletop-supply-publisher`. If the human
session expired, run locally and approve the browser sign-in:

```sh
BROWSER=wslview aws login --profile tabletop-supply --region eu-north-1
```

`BROWSER=wslview` opens the browser from WSL; omit that prefix on ordinary Linux
when its default browser works. Do not copy account passwords, session tokens or
access keys into chat or GitHub secrets.

After preparation and review:

```sh
python3 scripts/release/publish.py publish --run MAIN_CI_RUN_ID
```

Publishing repeats preparation/verification rather than trusting a mutable local
tag or edited receipt. It then requires account `988038089335` and assumed role
`TabbleSupplyPublisher`, using `tabletop-supply-publisher` by default. The optional
`--profile NAME` still has to resolve to that exact scoped role; administrator
credentials are refused. Ambient AWS credential/endpoint/region overrides are
discarded; the CLI profile and its normal config files remain available.

The command checks the intended repository and immutable tags before login. If
the full-commit tag already exists with the matching image configuration, it
returns the verified ECR digest without pushing again. A conflicting tag fails
without replacement. A new image is tagged from the verified engine image ID,
published, and checked again against CI's configuration digest.

Registry login uses a private temporary Docker configuration, removed on success
or handled failure/interruption. A host crash or SIGKILL can leave its private
temporary directory; remove only that operation's leftover directory after review.
It does not modify the usual Docker login store. Passwords and raw
credential-bearing command output are not printed. No credentials are retained
in the JSON results.

The final `release_image` is the exact `repository@sha256:...` reference for the
next server-deployment step. Publishing alone does not pull/start anything on EC2.

## Cache, retries and failures

The shared local lock is `.release/locks/local-publish.lock`. Private cache and
JSON receipts live under `.release/publish/ARTIFACT_ID/`, ignored by Git:

- `artifact.zip`: retained transport archive, rechecked against GitHub on use.
- `prepared.json`: verified source/run/artifact/configuration identity.
- `published.json`: `publishing` while the push outcome is uncertain, then
  `published` with registry digest and whether a new push occurred.

Each invocation unpacks fresh files from the GitHub-digest-verified archive. It
never trusts edits to cached extracted metadata or an old receipt. Loading the
artifact may replace the local `tabletop-supply:SHA` alias; publication pins the
verified engine ID. Cached ZIPs/loaded images consume local disk; no automatic
cache/image/backup pruning is introduced.

A network error or interruption can occur after ECR accepted a push. Do not
delete or overwrite a tag to retry. Repeating publication re-verifies CI/artifact
and the remote tag; a matching immutable image is a successful no-op. A run
rerun, expired artifact, changed repository or corrupted cache is refused. A
corrupted archive should be preserved for inspection before fetching a clean copy.
Receipts are operational records, not substitutes for fresh verification.

These checks establish selected CI/image identity, not vulnerability absence or
database compatibility. They do not bypass AWS project policies or install the
Stage 12 server command. [Server-tool installation](SERVER_TOOLS.md) and deployment
are separate guided operations. Use [release status](RELEASE_STATUS.md) to inspect
the original SSM result and actual current release without retrying deployment.

## Verified cloud publication

On 6 November 2026 the user published the tested main image for run `42238677797`,
attempt 1, source `b6d4c990d6ce26f94732bd8d298c53652f0c3346`.
Read-only ECR verification independently matched the immutable full-commit tag to
registry digest `sha256:efb254e68dca02746ecd801048cdc9622770f30fea062d9c85301a95739a7519`
and CI configuration digest
`sha256:2e0970fed0375201d97601335f44313734964066302eb7db1df720c4d74f86f8`.
Preparation and real scoped publication are now exercised. No EC2 deployment was
performed by publication itself. A later user-triggered SSM request deployed
this digest; see [the cloud release record](STAGE12.md#verified-cloud-release--6-november-2026).

## Verification

```sh
python3 -m unittest discover -s tests/infrastructure -p 'test_local_publish.py'
```

Offline tests cover run/job/artifact selection, ancestry/expiry, ZIP/cache and
metadata rejection, wrong AWS identity, mutable/conflicting tags, matching-tag
repeats, pinned publication and temporary-auth cleanup after a push failure.
Registry writes are mocked in tests. Real preparation can be exercised against
a retained main artifact without any AWS call. Real scoped publication was
subsequently exercised as recorded above; passing mocked tests alone does not
prove publication.

References: [GitHub artifact API](https://docs.github.com/en/rest/actions/artifacts),
[ECR tag immutability](https://docs.aws.amazon.com/AmazonECR/latest/userguide/image-tag-mutability.html),
[ECR authentication](https://docs.aws.amazon.com/AmazonECR/latest/userguide/registry_auth.html).
