#!/usr/bin/env bash
set -euo pipefail

psql --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" --set=ON_ERROR_STOP=1 \
    --set=db_owner="$POSTGRES_USER" <<'SQL'
CREATE DATABASE tabletop_supply_test OWNER :"db_owner";
SQL
