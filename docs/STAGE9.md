# Stage 9 — release images in CI

Work is in progress on `feat/stage9-release-ci`. Stage 8 remains the local
release runbook; this stage adds automated verification, not deployment.

## Delivery and Git workflow

A branch records an independent line of commits. Small verified commits are
pushed to this feature branch. A pull request proposes merging those changes
into `main` and gathers the diff, discussion and CI checks in one place. It stays
draft while implementation is underway, then becomes ready for the user's
review. Opening a PR does not merge it or deploy the application.

1. Update CI actions and keep the existing application checks.
2. Build and boot the release image with isolated services.
3. Exercise shopping and background work against the packaged runtime.
4. Retain the tested image and failure diagnostics.
5. Verify the final CI run and finish this runbook and the PR description.

## CI foundation

The existing backend/frontend jobs use Ubuntu 24.04 explicitly, time limits,
current Node 24-based GitHub actions pinned to their release commit SHAs, and a
fresh Pint cache. Checkout does not retain credentials. Push/PR checks keep their
existing cancellation behavior; there are no deployment permissions or AWS
credentials in these jobs.

Action versions were checked on 19 October 2026 against the official
[checkout](https://github.com/actions/checkout),
[setup-node](https://github.com/actions/setup-node) and
[upload-artifact](https://github.com/actions/upload-artifact) repositories.
