#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."

# This namespace is reserved for disposable CI rehearsals, including local runs.
project="${RELEASE_PROJECT:?Set a unique tabletop-release-ci-* project}"
[[ "$project" =~ ^tabletop-release-ci-[a-z0-9][a-z0-9-]*$ ]] || { echo 'Refusing a non-CI project.' >&2; exit 1; }
export RELEASE_PROJECT="$project"
export RELEASE_ENV_FILE="$PWD/.release/ci/$project.env"
export RELEASE_HTTP_PORT="${RELEASE_HTTP_PORT:-18080}"
export RELEASE_MAIL_PORT="${RELEASE_MAIL_PORT:-18026}"
[[ "$RELEASE_HTTP_PORT" =~ ^[0-9]+$ && "$RELEASE_MAIL_PORT" =~ ^[0-9]+$ ]] || { echo 'CI ports must be numeric.' >&2; exit 1; }
export APP_URL="http://127.0.0.1:$RELEASE_HTTP_PORT"
compose=(./scripts/release/compose.sh)
evidence="$PWD/.release/ci/$project"
umask 077

case "${1:-}" in
    start)
        : "${RELEASE_IMAGE:?Set the already-built release image}"
        # Never seed or later clean up a project that was present before this run.
        test ! -e "$RELEASE_ENV_FILE"
        test -z "$(docker ps -aq --filter "label=com.docker.compose.project=$project")"
        test -z "$(docker volume ls -q --filter "label=com.docker.compose.project=$project")"
        mkdir -p "$evidence"
        ./scripts/release/init.sh "$RELEASE_IMAGE"
        sed -i -e 's/^DB_DATABASE=.*/DB_DATABASE=tabletop_supply_ci/' \
            -e 's/^DB_USERNAME=.*/DB_USERNAME=tabletop_supply_ci/' \
            -e "s|^APP_URL=.*|APP_URL=$APP_URL|" "$RELEASE_ENV_FILE"
        ./scripts/release/deploy.sh "$RELEASE_IMAGE"
        "${compose[@]}" exec -T web php artisan db:seed --force --no-interaction
        ;;
    verify)
        ./scripts/release/verify.sh
        ;;
    pause-worker)
        "${compose[@]}" stop worker
        ;;
    resume-worker)
        "${compose[@]}" up -d --no-deps worker
        ;;
    guard|prepare|status|redeliver)
        "${compose[@]}" exec -T -e "CI_PROBE_MODE=$1" -e "CI_EXPECTED_URL=$APP_URL" web php < scripts/ci/background.php
        ;;
    logs)
        mkdir -p "$evidence"
        if test -f "$RELEASE_ENV_FILE"; then
            "${compose[@]}" ps --all > "$evidence/services.txt" 2>&1 || true
            "${compose[@]}" logs --no-color --tail 300 > "$evidence/containers.log" 2>&1 || true
            "${compose[@]}" exec -T web php artisan release:check > "$evidence/readiness.json" 2>&1 || true
            "$0" status > "$evidence/background.json" 2>&1 || true
        fi
        ;;
    stop)
        # Only this script's private CI configuration can authorize volume removal.
        if test -f "$RELEASE_ENV_FILE"; then
            "${compose[@]}" down --volumes --remove-orphans --timeout 90
        fi
        ;;
    *)
        echo 'Usage: scripts/ci/release.sh start|verify|guard|pause-worker|resume-worker|prepare|status|redeliver|logs|stop' >&2
        exit 2
        ;;
esac
