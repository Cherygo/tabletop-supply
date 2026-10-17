#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
export RELEASE_ENV_FILE="${RELEASE_ENV_FILE:-$PWD/.env.release}"
test -f "$RELEASE_ENV_FILE" || { echo 'Create the release environment first; see docs/STAGE8.md.' >&2; exit 1; }
exec docker compose --env-file "$RELEASE_ENV_FILE" \
    --project-name "${RELEASE_PROJECT:-tabletop-release}" -f compose.release.yaml "$@"
