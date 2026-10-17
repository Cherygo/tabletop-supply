# Stage 8 — local release operations

Build and exercise a production-style package locally, without AWS resources or
automatic deployment. `compose.yaml` remains host-development infrastructure.
The release uses a separate Compose project, database, volumes, and HTTP port;
it must never reset or restore over the host development database.

## 1. Container tooling

Run `./scripts/release/preflight.sh`. It checks the Docker client, Linux engine,
Compose plugin and the ability to pull/run/remove a small container. Docker
Desktop WSL integration works in this workspace; no second Docker daemon or
native PostgreSQL shutdown is needed.

## Delivery increments

Commit and push working parts: tooling; application image; release processes and
persistent storage; readiness and release lifecycle; runtime verification; backup
and isolated restore; final recovery evidence and documentation. Inspect CI at
part boundaries and wait for the final commit's run before completing the stage.

Runtime setup and recovery instructions will be added alongside verified parts.
