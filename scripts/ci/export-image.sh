#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
project="${RELEASE_PROJECT:?Set the disposable CI project}"
[[ "$project" =~ ^tabletop-release-ci-[a-z0-9][a-z0-9-]*$ ]] || { echo 'Refusing a non-CI project.' >&2; exit 1; }
export RELEASE_ENV_FILE="$PWD/.release/ci/$project.env"
image="${RELEASE_IMAGE:?Set the tested image tag}"
revision="$(git rev-parse HEAD)"
image_id="$(docker image inspect --format '{{.Id}}' "$image")"
test "$(docker image inspect --format '{{index .Config.Labels "org.opencontainers.image.revision"}}' "$image")" = "$revision"
for service in web worker scheduler; do
    container="$(./scripts/release/compose.sh ps -q "$service")"
    test -n "$container"
    test "$(docker inspect --format '{{.Image}}' "$container")" = "$image_id"
done

umask 077
artifact="$PWD/.release/artifacts/$revision"
mkdir -p "$artifact"
docker image save "$image" | gzip -1 > "$artifact/image.tar.gz"
docker image inspect "$image" | python3 -c '
import json, os, subprocess, sys
image = json.load(sys.stdin)[0]
metadata = {
    "source_commit": subprocess.check_output(["git", "rev-parse", "HEAD"], text=True).strip(),
    "image_tag": os.environ["RELEASE_IMAGE"],
    "image_id": image["Id"],
    "image_config_digest": subprocess.check_output(["python3", "scripts/release/verify-image.py", "--config-digest", sys.argv[1]], text=True).strip(),
    "revision": image["Config"]["Labels"]["org.opencontainers.image.revision"],
    "platform": image["Os"] + "/" + image["Architecture"],
    "event": os.environ.get("GITHUB_EVENT_NAME", "local"),
    "run_url": (os.environ.get("GITHUB_SERVER_URL", "https://github.com") + "/" + os.environ["GITHUB_REPOSITORY"] + "/actions/runs/" + os.environ["GITHUB_RUN_ID"]) if "GITHUB_RUN_ID" in os.environ else None,
}
json.dump(metadata, sys.stdout, indent=2)
print()
' "$artifact/image.tar.gz" > "$artifact/image.json"
(
    cd "$artifact"
    sha256sum image.tar.gz image.json > SHA256SUMS
    sha256sum --check SHA256SUMS
)
# Load the archive and compare its portable configuration digest as well as the
# current engine's identity. Runtime data/volumes are never part of this save.
python3 scripts/release/verify-image.py "$artifact"
test "$(docker image inspect --format '{{.Id}}' "$image")" = "$image_id"
if test -n "${GITHUB_STEP_SUMMARY:-}"; then
    {
        printf '### Tested release image\n\n'
        printf 'Commit: `%s`\n\nImage ID: `%s`\n\n' "$revision" "$image_id"
        printf 'Platform: linux/amd64. Download the release-image artifact from this run.\n\n'
        printf 'The archive was loaded and its identity checked. No registry push or deployment occurred.\n'
    } >> "$GITHUB_STEP_SUMMARY"
fi
