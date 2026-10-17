#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
revision="$(git rev-parse HEAD)"
if ! git diff --quiet || ! git diff --cached --quiet || test -n "$(git ls-files --others --exclude-standard)"; then
    revision="${revision}-dirty"
fi
image="${1:-tabletop-supply:$revision}"
docker build --build-arg "RELEASE_SHA=$revision" --tag "$image" .
docker image inspect --format 'Built {{.Id}} (revision {{index .Config.Labels "org.opencontainers.image.revision"}})' "$image"
