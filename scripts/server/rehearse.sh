#!/usr/bin/env bash
# Disposable local/CI rehearsal, never a cloud deployment command.
set -euo pipefail
cd "$(dirname "$0")/../.."
export SERVER_TEST_IMAGE="${1:?Usage: rehearse.sh LOCAL_TEST_IMAGE}"
docker image inspect "$SERVER_TEST_IMAGE" >/dev/null
# CI exports its local RELEASE_IMAGE; do not let it replace the synthetic ECR
# digest or override the fresh test database settings during Compose resolution.
unset RELEASE_IMAGE SERVER_HOST APP_KEY DB_DATABASE DB_USERNAME DB_PASSWORD
project="tabletop-server-test-$(date +%s)-$$"
# The name is generated here, not accepted from a caller or private server config.
if test -n "$(docker ps -aq --filter "label=com.docker.compose.project=$project")" \
    || test -n "$(docker volume ls -q --filter "label=com.docker.compose.project=$project")"; then
    echo 'Disposable test project already exists; refusing cleanup or replacement.' >&2
    exit 1
fi
umask 077
work="$PWD/.release/server-tests/$project"
mkdir -p "$work"
export SERVER_ENV_FILE="$work/runtime.env"
# Synthetic digest validates production configuration offline; the test overlay
# uses only the existing local image, never ECR authentication/publishing.
python3 scripts/server/config.py init \
    '988038089335.dkr.ecr.eu-north-1.amazonaws.com/tabletop-supply@sha256:aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa' \
    shop.example.test "$SERVER_ENV_FILE"
export SERVER_PROXY_SUBNET=172.29.111.0/28 SERVER_PROXY_IP=172.29.111.2 SERVER_WEB_IP=172.29.111.3
SERVER_PROJECT="$project" python3 scripts/server/config.py check
compose=(docker compose --env-file "$SERVER_ENV_FILE" -p "$project" -f compose.server.yaml -f tests/infrastructure/compose.server.yaml)
cleanup() {
    status=$?
    trap - EXIT
    if (( status != 0 )); then
        "${compose[@]}" logs --no-color > "$work/containers.log" 2>&1 || true
        echo "Rehearsal failed; private diagnostics: $work/containers.log" >&2
    fi
    # Only this script's freshly created test project is disposable.
    if ! "${compose[@]}" down --volumes --remove-orphans >/dev/null 2>&1; then
        echo "Test cleanup failed; private settings retained at $SERVER_ENV_FILE for recovery." >&2
        status=1
    else
        rm -f "$SERVER_ENV_FILE" "$work/root.crt" "$work/login.headers" "$work/account.headers"
    fi
    exit "$status"
}
trap cleanup EXIT
# Validate the shipping Caddyfile too: the TLS rehearsal overrides it with an
# internal issuer, which must not hide a syntax error in the public configuration.
proxy_image="$("${compose[@]}" config --images | sed -n '/^caddy:/p')"
docker run --rm --network none -e SERVER_HOST=shop.example.test \
    --mount "type=bind,src=$PWD/docker/server/Caddyfile,dst=/etc/caddy/Caddyfile,readonly" \
    "$proxy_image" caddy validate --config /etc/caddy/Caddyfile --adapter caddyfile
"${compose[@]}" up -d --wait --wait-timeout 120 postgres mailpit
"${compose[@]}" run --rm --no-deps tools php artisan migrate --force --no-interaction
# Match first deployment: web must not consume the proxy's reserved address.
"${compose[@]}" up -d --wait --wait-timeout 120 web worker scheduler
"${compose[@]}" up -d --wait --wait-timeout 120 proxy
for attempt in {1..30}; do
    if "${compose[@]}" exec -T proxy test -f /data/caddy/pki/authorities/local/root.crt; then break; fi
    sleep 1
done
"${compose[@]}" exec -T proxy cat /data/caddy/pki/authorities/local/root.crt > "$work/root.crt"
http_port="${SERVER_TEST_HTTP_PORT:-18082}"
https_port="${SERVER_TEST_HTTPS_PORT:-18443}"
http=(curl --silent --show-error --noproxy '*' --connect-timeout 5 --max-time 20)
https=("${http[@]}" --cacert "$work/root.crt" --resolve "shop.example.test:$https_port:127.0.0.1")
status="$("${http[@]}" -o /dev/null -w '%{http_code}' -H 'Host: shop.example.test' "http://127.0.0.1:$http_port/login")"
test "$status" = 308
"${https[@]}" --fail "https://shop.example.test:$https_port/ready" > "$work/readiness.json"
"${https[@]}" --fail -D "$work/login.headers" -o /dev/null "https://shop.example.test:$https_port/login"
"${https[@]}" -D "$work/account.headers" -o /dev/null \
    -H 'X-Forwarded-Proto: http' -H 'X-Forwarded-Host: attacker.example' \
    "https://shop.example.test:$https_port/account"
python3 - "$work" "$https_port" <<'PY'
import json, pathlib, sys
root = pathlib.Path(sys.argv[1])
assert json.loads((root / 'readiness.json').read_text())['status'] == 'ready'
headers = (root / 'login.headers').read_text().lower().splitlines()
session = next(line for line in headers if line.startswith('set-cookie: tabletop-server-test-') and '_session=' in line)
assert '; secure' in session and '; httponly' in session and 'samesite=lax' in session
account = (root / 'account.headers').read_text().lower()
assert 'location: https://shop.example.test:' + sys.argv[2] + '/login' in account
assert 'attacker.example' not in account
PY
# Certificate authority and application key must survive proxy/web replacement.
"${compose[@]}" up -d --force-recreate --wait --wait-timeout 120 proxy web
"${https[@]}" --fail "https://shop.example.test:$https_port/ready" > /dev/null
"${compose[@]}" exec -T web php artisan release:check
"${compose[@]}" ps --format json > "$work/services.json"
echo 'Server rehearsal passed: trusted local TLS, redirect, secure session cookie, forwarded-header protection, readiness and replacement.'
