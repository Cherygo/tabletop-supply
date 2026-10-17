#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
export RELEASE_ENV_FILE="${RELEASE_ENV_FILE:-$PWD/.env.release}"
if test -e "$RELEASE_ENV_FILE"; then
    echo 'Release environment already exists; preserved without changing secrets.'
    exit 0
fi
image="${1:-tabletop-supply:stage8-base}"
# The packaged PHP generates secrets; no host PHP/Node is needed.
secrets="$(docker run --rm --entrypoint php "$image" -r 'echo "base64:".base64_encode(random_bytes(32))."\n".bin2hex(random_bytes(24));')"
key="${secrets%%$'\n'*}"
password="${secrets##*$'\n'}"
umask 077
mkdir -p "$(dirname "$RELEASE_ENV_FILE")"
sed -e "s|^APP_KEY=.*|APP_KEY=$key|" -e "s|^DB_PASSWORD=.*|DB_PASSWORD=$password|" \
    -e "s|^RELEASE_IMAGE=.*|RELEASE_IMAGE=$image|" .env.release.example > "$RELEASE_ENV_FILE"
echo 'Created private release configuration with a stable application key and database password.'
