#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
project="${RELEASE_PROJECT:-tabletop-release}"
[[ "$project" =~ ^[a-z0-9][a-z0-9-]*$ ]] || { echo 'Invalid project name.' >&2; exit 1; }
umask 077
mkdir -p .release/locks
exec 9>".release/locks/$project.lock"
flock -n 9 || { echo 'Another release operation is running.' >&2; exit 1; }
compose=(./scripts/release/compose.sh)
"${compose[@]}" config --quiet
root="${1:-$PWD/.release/backups}"
mkdir -p "$root"
root="$(cd "$root" && pwd)"
work="$(mktemp -d "$root/.partial-XXXXXXXX")"
mapfile -t running < <("${compose[@]}" ps --services --status running | sed -n '/^web$/p; /^worker$/p; /^scheduler$/p')
resume() {
    if test "${#running[@]}" -gt 0; then
        "${compose[@]}" up -d --wait --wait-timeout 120 "${running[@]}" >/dev/null
    fi
}
cleanup() {
    status=$?
    trap - EXIT
    if ! resume; then
        echo 'Backup operation ended, but services did not restart; inspect Compose logs.' >&2
        status=1
    fi
    if test -d "$work"; then rm -rf -- "$work"; fi
    exit "$status"
}
trap cleanup EXIT
# Quiesce every application writer so database and files describe the same point.
"${compose[@]}" stop worker scheduler web
"${compose[@]}" exec -T postgres sh -c 'exec pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" --format=custom' > "$work/database.dump"
"${compose[@]}" run --rm -T --no-deps --entrypoint tar tools -C storage/app -czf - . > "$work/uploads.tar.gz"
"${compose[@]}" exec -T postgres pg_restore --list < "$work/database.dump" > /dev/null
"${compose[@]}" run --rm -T --no-deps --entrypoint tar tools -tzf - < "$work/uploads.tar.gz" > /dev/null
cp "${RELEASE_ENV_FILE:-.env.release}" "$work/runtime.env"
container="$("${compose[@]}" ps -a -q web)"
test -n "$container" || { echo 'A deployed web container is required for release metadata.' >&2; exit 1; }
docker inspect --format '{{.Image}}' "$container" > "$work/image.txt"
printf 'Project: %s\nCreated UTC: %s\n' "$project" "$(date -u +%FT%TZ)" > "$work/metadata.txt"
(cd "$work" && sha256sum database.dump uploads.tar.gz runtime.env image.txt metadata.txt > SHA256SUMS)
chmod 600 "$work"/*
completed="$root/$(date -u +%Y%m%dT%H%M%SZ)-${work##*-}"
mv "$work" "$completed"
echo "Backup verified and saved: $completed"
echo 'Contains database, uploads and secrets. Keep private and copy off this machine for disaster recovery.'
