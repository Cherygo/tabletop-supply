#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
if test "$#" -lt 2; then
    echo 'Usage: restore.sh BACKUP_DIRECTORY tabletop-restore-NAME [HTTP_PORT] [MAIL_PORT]' >&2
    exit 1
fi
backup="$(cd "$1" && pwd)"
export RELEASE_PROJECT="$2"
[[ "$RELEASE_PROJECT" =~ ^tabletop-restore-[a-z0-9][a-z0-9-]*$ ]] || { echo 'Restore requires a NEW tabletop-restore-* project.' >&2; exit 1; }
http_port="${3:-8081}"
mail_port="${4:-8027}"
for port in "$http_port" "$mail_port"; do
    [[ "$port" =~ ^[0-9]+$ ]] && ((port >= 1024 && port <= 65535)) || { echo 'Use ports between 1024 and 65535.' >&2; exit 1; }
done
(cd "$backup" && sha256sum --check --strict SHA256SUMS)
image="$(cat "$backup/image.txt")"
[[ "$image" =~ ^sha256:[a-f0-9]{64}$ ]] || { echo 'Invalid backup image identifier.' >&2; exit 1; }
docker image inspect "$image" >/dev/null
umask 077
mkdir -p .release/locks .release/restores
exec 9>".release/locks/$RELEASE_PROJECT.lock"
flock -n 9 || { echo 'Restore already running.' >&2; exit 1; }
if test -n "$(docker volume ls -q --filter "label=com.docker.compose.project=$RELEASE_PROJECT")" \
    || test -n "$(docker ps -aq --filter "label=com.docker.compose.project=$RELEASE_PROJECT")"; then
    echo 'Target project already has containers or volumes; nothing was overwritten.' >&2
    exit 1
fi
export RELEASE_ENV_FILE="$PWD/.release/restores/$RELEASE_PROJECT.env"
test ! -e "$RELEASE_ENV_FILE" || { echo 'Target configuration already exists; preserved.' >&2; exit 1; }
sed -e "s|^RELEASE_IMAGE=.*|RELEASE_IMAGE=$image|" \
    -e "s|^RELEASE_HTTP_PORT=.*|RELEASE_HTTP_PORT=$http_port|" \
    -e "s|^RELEASE_MAIL_PORT=.*|RELEASE_MAIL_PORT=$mail_port|" \
    -e "s|^APP_URL=.*|APP_URL=http://127.0.0.1:$http_port|" \
    "$backup/runtime.env" > "$RELEASE_ENV_FILE"
# Restored pending work must not deliver emails through the source provider.
# Clear URL/credential overrides; restored worker and scheduler remain STOPPED.
cat >> "$RELEASE_ENV_FILE" <<'ENV'
MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_URL=
MAIL_SCHEME=
MAIL_USERNAME=
MAIL_PASSWORD=
ENV
compose=(./scripts/release/compose.sh)
"${compose[@]}" config --quiet
"${compose[@]}" up -d --wait --wait-timeout 120 postgres mailpit
"${compose[@]}" exec -T postgres sh -c 'exec pg_restore -U "$POSTGRES_USER" -d "$POSTGRES_DB" --single-transaction --exit-on-error --no-owner --no-privileges' < "$backup/database.dump"
"${compose[@]}" run --rm -T --no-deps --entrypoint tar tools -C storage/app -xzf - < "$backup/uploads.tar.gz"
# Validate against the archived image's schema; never silently migrate a restore.
"${compose[@]}" run --rm -T --no-deps tools php artisan release:check
"${compose[@]}" up -d --wait --wait-timeout 120 web
echo "Restored isolated project $RELEASE_PROJECT at http://127.0.0.1:$http_port"
echo "Configuration: $RELEASE_ENV_FILE"
echo 'Worker and scheduler remain stopped. Review pending jobs/deliveries before explicitly starting them.'
