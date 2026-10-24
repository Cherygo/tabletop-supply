#!/usr/bin/env python3
"""Verify a saved CI image across classic Docker and containerd image stores."""

import hashlib
import json
from pathlib import Path
import subprocess
import sys
import tarfile
import tempfile


def configuration_digest(archive_path):
    with tarfile.open(archive_path, "r:*") as archive:
        manifest = json.load(archive.extractfile("manifest.json"))
        if len(manifest) != 1:
            raise ValueError("Expected exactly one saved image")
        configuration = archive.extractfile(manifest[0]["Config"]).read()
        return "sha256:" + hashlib.sha256(configuration).hexdigest()


def verify(directory):
    directory = Path(directory).resolve()
    checksums = {}
    for line in (directory / "SHA256SUMS").read_text().splitlines():
        digest, name = line.split(maxsplit=1)
        checksums[name.strip()] = digest
    if set(checksums) != {"image.tar.gz", "image.json"}:
        raise ValueError("Unexpected checksum manifest")
    for name, expected in checksums.items():
        with (directory / name).open("rb") as source:
            actual = hashlib.file_digest(source, "sha256").hexdigest()
        if actual != expected:
            raise ValueError("Checksum mismatch: " + name)

    metadata = json.loads((directory / "image.json").read_text())
    expected = metadata["image_config_digest"]
    if configuration_digest(directory / "image.tar.gz") != expected:
        raise ValueError("Archived image configuration differs from CI metadata")
    subprocess.run(["docker", "image", "load", "--input", str(directory / "image.tar.gz")], check=True)
    loaded = json.loads(subprocess.check_output(
        ["docker", "image", "inspect", metadata["image_tag"]], text=True
    ))[0]
    if loaded["Config"]["Labels"]["org.opencontainers.image.revision"] != metadata["source_commit"]:
        raise ValueError("Loaded revision differs from CI metadata")
    if loaded["Os"] + "/" + loaded["Architecture"] != metadata["platform"]:
        raise ValueError("Loaded platform differs from CI metadata")

    # An engine may expose a manifest digest as Id where another exposes the
    # configuration digest. Compare the actual loaded configuration bytes.
    with tempfile.TemporaryDirectory(prefix="tabletop-image-check-") as scratch:
        saved = Path(scratch) / "loaded.tar"
        subprocess.run(["docker", "image", "save", "--output", str(saved), metadata["image_tag"]], check=True)
        if configuration_digest(saved) != expected:
            raise ValueError("Loaded image configuration differs from the tested image")
    print(json.dumps({
        "verified": True,
        "source_commit": metadata["source_commit"],
        "image_config_digest": expected,
        "ci_image_id": metadata["image_id"],
        "loaded_image_id": loaded["Id"],
    }))


if __name__ == "__main__":
    if len(sys.argv) == 3 and sys.argv[1] == "--config-digest":
        print(configuration_digest(sys.argv[2]))
    elif len(sys.argv) == 2:
        verify(sys.argv[1])
    else:
        raise SystemExit("Usage: verify-image.py ARTIFACT_DIRECTORY | --config-digest IMAGE_ARCHIVE")
