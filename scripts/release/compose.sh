#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
export RELEASE_ENV_FILE="${RELEASE_ENV_FILE:-$PWD/.env.release}"
project="${RELEASE_PROJECT:-tabletop-release}"
[[ "$project" =~ ^tabletop-(release|restore)(-[a-z0-9][a-z0-9-]*)?$ ]] || { echo 'Use a dedicated tabletop-release* or tabletop-restore* project.' >&2; exit 1; }
test -f "$RELEASE_ENV_FILE" || { echo 'Create the release environment first; see docs/STAGE8.md.' >&2; exit 1; }
exec docker compose --env-file "$RELEASE_ENV_FILE" \
    --project-name "$project" -f compose.release.yaml "$@"
