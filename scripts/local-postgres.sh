#!/usr/bin/env bash
set -euo pipefail

# Local fallback only: do not use these demo credentials for cloud deployments.
pg_bin="${PG_BIN:-$(pg_config --bindir)}"
pg_root="${XDG_DATA_HOME:-$HOME/.local/share}/store-devops"
pg_data="$pg_root/postgres"
pg_socket="$pg_root/socket"
pg_port=55432

case "${1:-start}" in
    start)
        mkdir -p "$pg_data" "$pg_socket"
        chmod 700 "$pg_data" "$pg_socket"
        if [[ ! -f "$pg_data/PG_VERSION" ]]; then
            "$pg_bin/initdb" -D "$pg_data" --username=store_devops_admin \
                --auth-local=trust --auth-host=scram-sha-256 --encoding=UTF8 --locale=C.UTF-8
        fi
        if ! "$pg_bin/pg_ctl" -D "$pg_data" status >/dev/null 2>&1; then
            "$pg_bin/pg_ctl" -D "$pg_data" -l "$pg_root/postgres.log" \
                -o "-p $pg_port -h 127.0.0.1 -k $pg_socket" -w start
        fi
        "$pg_bin/psql" -h "$pg_socket" -p "$pg_port" -U store_devops_admin \
            -d postgres -v ON_ERROR_STOP=1 <<'SQL'
SELECT 'CREATE ROLE tabletop_supply LOGIN PASSWORD ''local_demo_only'''
WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'tabletop_supply') \gexec
SELECT 'CREATE DATABASE tabletop_supply OWNER tabletop_supply'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'tabletop_supply') \gexec
SELECT 'CREATE DATABASE tabletop_supply_test OWNER tabletop_supply'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'tabletop_supply_test') \gexec
SQL
        printf 'Local PostgreSQL is available at 127.0.0.1:%s.\n' "$pg_port"
        ;;
    stop)
        "$pg_bin/pg_ctl" -D "$pg_data" -m fast -w stop
        ;;
    status)
        "$pg_bin/pg_ctl" -D "$pg_data" status
        ;;
    *)
        printf 'Usage: %s {start|stop|status}\n' "$0" >&2
        exit 2
        ;;
esac
