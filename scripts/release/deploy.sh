#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
project="${RELEASE_PROJECT:-tabletop-release}"
[[ "$project" =~ ^[a-z0-9][a-z0-9-]*$ ]] || { echo 'Invalid Compose project name.' >&2; exit 1; }
mkdir -p .release/locks
exec 9>".release/locks/$project.lock"
flock -n 9 || { echo 'Another release operation is running for this project.' >&2; exit 1; }
compose=(./scripts/release/compose.sh)
if test "$#" -gt 0; then
    export RELEASE_IMAGE="$1"
fi
# Validate configuration and image before stopping a running release.
"${compose[@]}" config --quiet
image="${RELEASE_IMAGE:-$(sed -n 's/^RELEASE_IMAGE=//p' "${RELEASE_ENV_FILE:-.env.release}")}"
docker image inspect "$image" >/dev/null
previous_container="$("${compose[@]}" ps -q web)"
previous_image=''
if test -n "$previous_container"; then
    previous_image="$(docker inspect --format '{{.Image}}' "$previous_container")"
fi
# The package is local: refuse an image that cannot boot or write to its volume.
"${compose[@]}" up -d --wait --wait-timeout 120 postgres mailpit
"${compose[@]}" stop worker scheduler
"${compose[@]}" stop web
# No serving requests or queue/scheduler writers while migrations execute.
if ! "${compose[@]}" run --rm --no-deps tools php artisan migrate --force --no-interaction \
    || ! "${compose[@]}" run --rm --no-deps tools php artisan release:check; then
    echo 'Release checks failed. Services remain stopped; inspect logs and schema compatibility before recovery.' >&2
    exit 1
fi
"${compose[@]}" up -d --wait --wait-timeout 120 web worker scheduler
"${compose[@]}" exec -T web php artisan release:check
# Persist the exact local image ID so moving a tag cannot silently change this release.
resolved="$(docker image inspect --format '{{.Id}}' "$image")"
umask 077
printf '%s\n' "$previous_image" > ".release/$project.previous-image"
printf '%s\n' "$resolved" > ".release/$project.current-image"
config="${RELEASE_ENV_FILE:-.env.release}"
sed -i "s|^RELEASE_IMAGE=.*|RELEASE_IMAGE=$resolved|" "$config"
echo "Release ready: $resolved"
echo 'Changing images does not undo database migrations. Review compatibility before deploying a previous image.'
