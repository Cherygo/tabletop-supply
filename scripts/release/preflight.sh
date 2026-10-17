#!/usr/bin/env bash
set -euo pipefail
command -v docker >/dev/null || { echo 'Docker is required (enable Docker Desktop WSL integration).'; exit 1; }
docker version --format 'Client: {{.Client.Version}} / Engine: {{.Server.Version}}'
docker compose version
test "$(docker info --format '{{.OSType}}')" = linux || { echo 'Switch Docker to Linux containers.'; exit 1; }
docker run --rm hello-world
