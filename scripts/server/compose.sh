#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
export SERVER_ENV_FILE="${SERVER_ENV_FILE:-$PWD/.env.server}"
export SERVER_PROJECT="${SERVER_PROJECT:-tabletop-server}"
python3 ./scripts/server/config.py check
exec docker compose --env-file "$SERVER_ENV_FILE" --project-name "$SERVER_PROJECT" \
    -f compose.server.yaml "$@"
