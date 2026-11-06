#!/usr/bin/env python3
"""Install reviewed deployment helpers without changing settings or running services."""
from datetime import datetime, timezone
import fcntl
import hashlib
import json
import os
from pathlib import Path
import re
import subprocess
import tempfile

ROOT = Path('/opt/tabletop-supply')
PROJECT = 'tabletop-server'
UNCHANGED = {'compose.server.yaml', 'docker/server/Caddyfile',
             'scripts/server/config.py', 'scripts/server/compose.sh'}
TARGETS = {'scripts/server/deploy.py', 'scripts/server/recovery.py', 'compose.recovery.yaml'}
# The initial cloud helper and the later portable-image compatibility fix.
OLD_RECOVERY = {'38f0bffa8b672f442b37d404f7e813e9e44e14dece0b35b849f76f55f99b8574',
                'e3daa221789dfc8d73433a33e864c2c875224045b1ddcdcfeae85fd8ee0c1a7b'}


def require(condition, message):
    if not condition:
        raise ValueError(message)


def digest(content):
    return hashlib.sha256(content).hexdigest()


def safe_path(root, name):
    path = root / name
    require(not any(parent.is_symlink() for parent in (path, *path.parents)),
            'Refusing a symlink in an installation path.')
    return path


def private_directory(path):
    require(not path.is_symlink(), 'Refusing a symlink directory.')
    path.mkdir(mode=0o700, parents=True, exist_ok=True)
    require(path.is_dir() and path.stat().st_mode & 0o077 == 0,
            'Installation records must be private (mode 700).')


def replace(path, content, mode, owner=None):
    descriptor, temporary = tempfile.mkstemp(prefix='.install-', dir=path.parent)
    try:
        with os.fdopen(descriptor, 'wb') as target:
            os.fchmod(target.fileno(), mode)
            if owner:
                os.fchown(target.fileno(), *owner)
            target.write(content)
            target.flush()
            os.fsync(target.fileno())
        os.replace(temporary, path)
        directory = os.open(path.parent, os.O_RDONLY | os.O_DIRECTORY)
        try:
            os.fsync(directory)
        finally:
            os.close(directory)
    finally:
        Path(temporary).unlink(missing_ok=True)


def validate_configuration(root):
    environment = {key: os.environ[key] for key in ('PATH', 'HOME') if key in os.environ}
    environment.update(SERVER_PROJECT=PROJECT, SERVER_ENV_FILE=str(root / '.env.server'),
                       PYTHONDONTWRITEBYTECODE='1')
    result = subprocess.run(['python3', str(root / 'scripts/server/config.py'), 'check'],
                            cwd=root, env=environment, stdin=subprocess.DEVNULL,
                            capture_output=True, timeout=60)
    require(result.returncode == 0, 'Server configuration validation failed; inspect the installation record.')


def install(root, bundle):
    require(bundle.get('format') == 1 and re.fullmatch(r'[a-f0-9]{40}', bundle.get('revision', '')),
            'Invalid installation source identity.')
    require(re.fullmatch(r'tools-[1-9][0-9]*-[1-9][0-9]*', bundle.get('install_id', '')),
            'Invalid installation ID.')
    require(set(bundle.get('files', {})) == UNCHANGED | TARGETS, 'Unexpected installation files.')
    contents = {name: value.encode() for name, value in bundle['files'].items()}
    require(sum(map(len, contents.values())) <= 100_000, 'Installation bundle is too large.')
    for name, content in contents.items():
        if name.endswith('.py'):
            compile(content, name, 'exec')
    root = root.absolute()
    require(root.is_dir(), 'Use the existing server directory.')
    paths = {name: safe_path(root, name) for name in contents}
    env = safe_path(root, '.env.server')
    require(env.is_file() and env.stat().st_mode & 0o077 == 0, 'Existing private server settings are required.')
    release = safe_path(root, '.release')
    require(release.is_dir(), 'Existing server operation directory is required.')
    locks = safe_path(root, '.release/locks')
    locks.mkdir(mode=0o700, exist_ok=True)
    lock_path = safe_path(root, '.release/locks/' + PROJECT + '.lock')
    with lock_path.open('a') as handle:
        try:
            fcntl.flock(handle, fcntl.LOCK_EX | fcntl.LOCK_NB)
        except BlockingIOError:
            raise ValueError('Another server operation holds the project lock.') from None
        settings = env.read_bytes(), env.stat().st_uid, env.stat().st_gid, env.stat().st_mode
        return install_locked(root, bundle, paths, contents, env, settings)


def install_locked(root, bundle, paths, contents, env, settings):
    deployment = safe_path(root, '.release/deployments/' + PROJECT)
    private_directory(deployment)
    marker = safe_path(root, '.release/deployments/' + PROJECT + '/incomplete.json')
    require(not marker.exists(), 'An incomplete server operation requires review before installation.')
    records = safe_path(root, '.release/tool-installs')
    private_directory(records)
    record_path = safe_path(root, '.release/tool-installs/' + bundle['install_id'] + '.json')
    wanted = {name: digest(value) for name, value in contents.items()}
    current, existing = {}, {}
    for name, path in paths.items():
        require(not path.exists() or path.is_file(), 'Installation entries must be regular files.')
        existing[name] = path.read_bytes() if path.exists() else None
        current[name] = digest(existing[name]) if existing[name] is not None else None
    if record_path.exists():
        record = json.loads(record_path.read_text())
        require(record['status'] == 'installed' and record['revision'] == bundle['revision'] and
                record['files'] == wanted and current == wanted,
                'Installation ID has failed, changed or been superseded; inspect its record.')
        validate_configuration(root)
        return {'status': 'already-installed', 'revision': bundle['revision'], 'services_changed': False}
    for name in UNCHANGED:
        require(current[name] == wanted[name], 'Installed configuration differs from the reviewed bundle: ' + name)
    require(current['scripts/server/deploy.py'] in (None, wanted['scripts/server/deploy.py']),
            'An unexpected deployment helper is already installed.')
    require(current['scripts/server/recovery.py'] in OLD_RECOVERY | {wanted['scripts/server/recovery.py']},
            'An unexpected backup helper is already installed.')
    require(current['compose.recovery.yaml'] in (None, wanted['compose.recovery.yaml']),
            'An unexpected recovery configuration is already installed.')
    validate_configuration(root)
    original = {name: existing[name] for name in TARGETS}
    owners = {name: (paths[name].stat().st_uid, paths[name].stat().st_gid) if paths[name].exists()
              else (root.stat().st_uid, root.stat().st_gid) for name in TARGETS}
    backup = safe_path(root, '.release/tool-installs/' + bundle['install_id'])
    require(not backup.exists(), 'An existing installation staging directory requires review.')
    private_directory(backup)
    for name, value in original.items():
        if value is not None:
            replace(backup / name.replace('/', '_'), value, 0o600)
    require(all((path.read_bytes() if path.exists() else None) == existing[name] for name, path in paths.items()),
            'Server files changed during preflight; no helpers installed.')
    require((env.read_bytes(), env.stat().st_uid, env.stat().st_gid, env.stat().st_mode) == settings,
            'Private settings changed during preflight; no helpers installed.')
    record = {'status': 'installing', 'revision': bundle['revision'], 'files': wanted,
              'previous_files': current, 'started_at': datetime.now(timezone.utc).isoformat()}

    def save():
        replace(record_path, (json.dumps(record, indent=2) + '\n').encode(), 0o600)

    save()
    replace(marker, json.dumps({'operation': 'tool-install', 'install_id': bundle['install_id']}).encode(), 0o600)
    try:
        # Install the backup CLI's incomplete-marker guard before other helpers.
        for name in ('scripts/server/recovery.py', 'scripts/server/deploy.py', 'compose.recovery.yaml'):
            path = paths[name]
            require((path.read_bytes() if path.exists() else None) == original[name],
                    'A helper changed during installation; operator review required.')
            if current[name] != wanted[name]:
                replace(path, contents[name], 0o644, owners[name])
        require(all(digest(path.read_bytes()) == wanted[name] for name, path in paths.items()),
                'Post-install file verification failed.')
        require((env.read_bytes(), env.stat().st_uid, env.stat().st_gid, env.stat().st_mode) == settings,
                'Private server settings changed during installation; operator review required.')
        validate_configuration(root)
        record['status'] = 'installed'
        save()
        marker.unlink()
        return {'status': 'installed', 'revision': bundle['revision'], 'services_changed': False}
    except BaseException:
        record['status'] = 'failed'
        save()
        # Keep the shared marker, original helpers and evidence. Never blindly
        # resume a partially installed operation or restore older executable code.
        raise
