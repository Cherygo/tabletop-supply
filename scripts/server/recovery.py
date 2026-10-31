#!/usr/bin/env python3
"""Private, quiesced server backups and new-project-only loopback restores."""
import argparse
from contextlib import contextmanager
from datetime import datetime, timezone
import fcntl
import hashlib
import json
import os
from pathlib import Path, PurePosixPath
import re
import shutil
import subprocess
import sys
import tarfile
import tempfile

ROOT = Path(__file__).resolve().parents[2]
FILES = {'database.dump', 'uploads.tar.gz', 'runtime.env', 'manifest.json'}
RESTORE_PROJECT = re.compile(r'tabletop-recovery-[a-z0-9][a-z0-9-]*\Z')


def require(condition, message):
    if not condition:
        raise ValueError(message)


def run(args, **kwargs):
    """Keep errors private: Compose diagnostics can contain resolved secrets."""
    result = subprocess.run(args, stderr=subprocess.PIPE, **kwargs)
    if result.returncode != 0:
        directory = ROOT / '.release/recovery-errors'
        directory.mkdir(parents=True, exist_ok=True, mode=0o700)
        with tempfile.NamedTemporaryFile(prefix='command-', suffix='.log', dir=directory, delete=False) as diagnostic:
            diagnostic.write(result.stderr or b'No command diagnostics were returned.\n')
        raise ValueError('Command failed (' + args[0] + '); private diagnostics: ' + diagnostic.name)
    return result


def output(args):
    return run(args, stdout=subprocess.PIPE).stdout.decode()


def digest(path):
    with path.open('rb') as source:
        return hashlib.file_digest(source, 'sha256').hexdigest()


def fingerprint(content):
    return hashlib.sha256(json.dumps(content, sort_keys=True, separators=(',', ':')).encode()).hexdigest()


def image_content(image):
    data = json.loads(output(['docker', 'image', 'inspect', image]))[0]
    return {key: data[key] for key in ('Config', 'RootFS', 'Os', 'Architecture')}


def image_identity(image):
    content = image_content(image)
    # Classic and containerd-backed engines differ only in whether these empty
    # optional fields are omitted or returned as null. Preserve nonempty values.
    for field in ('OnBuild', 'Volumes'):
        if content['Config'].get(field) is None:
            content['Config'].pop(field, None)
    return fingerprint(content)


def compatible_image_identities(image):
    content = image_content(image)
    configurations = [content['Config']]
    # Existing format-1 backups predate normalization. Accept their four possible
    # absent/null representations, without ignoring any actual image setting.
    for field in ('OnBuild', 'Volumes'):
        if content['Config'].get(field) is None:
            variants = []
            for config in configurations:
                absent = dict(config)
                absent.pop(field, None)
                variants.extend([absent, {**absent, field: None}])
            configurations = variants
    return {fingerprint({**content, 'Config': config}) for config in configurations}


@contextmanager
def lock(project):
    directory = ROOT / '.release/locks'
    directory.mkdir(parents=True, exist_ok=True)
    with (directory / (project + '.lock')).open('a') as handle:
        try:
            fcntl.flock(handle, fcntl.LOCK_EX | fcntl.LOCK_NB)
        except BlockingIOError:
            raise ValueError('Another operation holds this project lock.') from None
        yield


def validate_uploads(path):
    # Never extract links, devices, absolute paths or parent traversal from a backup.
    with tarfile.open(path, 'r:gz') as archive:
        for member in archive:
            name = PurePosixPath(member.name)
            require(not name.is_absolute() and '..' not in name.parts,
                    'Unsafe upload archive path.')
            require(member.isfile() or member.isdir(), 'Upload archive must contain only regular files/directories.')


def verify(backup):
    require(backup.is_dir() and not backup.is_symlink(), 'Use a private backup directory.')
    require(backup.stat().st_mode & 0o077 == 0, 'Backup directory must be private (chmod 700).')
    require({p.name for p in backup.iterdir()} == FILES | {'SHA256SUMS'}, 'Unexpected or missing backup files.')
    for name in FILES | {'SHA256SUMS'}:
        path = backup / name
        require(not path.is_symlink() and path.is_file(), 'Backup entries must be regular files.')
        require(path.stat().st_mode & 0o077 == 0, 'Backup files must be private (chmod 600).')
    lines = (backup / 'SHA256SUMS').read_text().splitlines()
    expected = {}
    for line in lines:
        match = re.fullmatch(r'([a-f0-9]{64})  ([a-zA-Z0-9_.-]+)', line)
        require(match and match[2] in FILES and match[2] not in expected, 'Invalid checksum manifest.')
        expected[match[2]] = match[1]
    require(set(expected) == FILES, 'Checksum manifest is incomplete.')
    require(all(digest(backup / name) == checksum for name, checksum in expected.items()), 'Backup checksum mismatch.')
    manifest = json.loads((backup / 'manifest.json').read_text())
    require(manifest['format'] == 1, 'Unsupported backup format.')
    validate_uploads(backup / 'uploads.tar.gz')
    return manifest


def backup(compose, config, destination, project, env_file):
    """Called by the strict server CLI and by the isolated integration rehearsal."""
    destination.mkdir(parents=True, exist_ok=True, mode=0o700)
    require(destination.stat().st_mode & 0o077 == 0, 'Backup destination must be private (chmod 700).')
    container = output(compose + ['ps', '-a', '-q', 'web']).strip()
    require(container, 'A deployed web container is required.')
    deployed = json.loads(output(['docker', 'inspect', container]))[0]
    image = config['services']['web']['image']
    require(deployed['Config']['Image'] == image, 'Configured and deployed images differ; do not back up during an incomplete release.')
    live_environment = dict(value.split('=', 1) for value in deployed['Config']['Env'])
    expected_environment = config['services']['web']['environment']
    require(all(live_environment.get(key) == expected_environment.get(key) for key in
                ('APP_KEY', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD')),
            'Private settings differ from the deployed container; resolve that mismatch before backup.')
    identity = image_identity(image)
    require(image_identity(deployed['Image']) == identity, 'Configured image no longer matches the deployed image.')
    running = output(compose + ['ps', '--services', '--status', 'running']).splitlines()
    writers = [name for name in ('web', 'worker', 'scheduler') if name in running]
    with tempfile.TemporaryDirectory(prefix='.partial-', dir=destination) as temporary:
        work = Path(temporary)
        try:
            run(compose + ['stop', 'worker', 'scheduler', 'web'], stdout=subprocess.DEVNULL)
            with (work / 'database.dump').open('wb') as target:
                run(compose + ['exec', '-T', 'postgres', 'sh', '-c',
                               'exec pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" --format=custom'], stdout=target)
            with (work / 'uploads.tar.gz').open('wb') as target:
                run(compose + ['run', '--rm', '-T', '--no-deps', '--pull', 'never', '--entrypoint', 'tar',
                               'tools', '-C', 'storage/app', '-czf', '-', '.'], stdout=target)
            with (work / 'database.dump').open('rb') as source:
                run(compose + ['exec', '-T', 'postgres', 'pg_restore', '--list'], stdin=source, stdout=subprocess.DEVNULL)
            validate_uploads(work / 'uploads.tar.gz')
            shutil.copyfile(env_file, work / 'runtime.env')
            manifest = {
                'format': 1, 'created_utc': datetime.now(timezone.utc).isoformat(),
                'source_project': project, 'application_image': image, 'image_identity': identity,
                'postgres_image': config['services']['postgres']['image'],
                'mailpit_image': config['services']['mailpit']['image'],
                'proxy_image': config['services']['proxy']['image'],
            }
            (work / 'manifest.json').write_text(json.dumps(manifest, indent=2) + '\n')
            (work / 'SHA256SUMS').write_text(''.join(digest(work / name) + '  ' + name + '\n' for name in sorted(FILES)))
            for path in work.iterdir():
                path.chmod(0o600)
            verify(work)
            completed = destination / (datetime.now(timezone.utc).strftime('%Y%m%dT%H%M%SZ') + '-' + work.name[9:])
            # Atomic publication only after all validation succeeds.
            work.rename(completed)
        finally:
            if writers:
                run(compose + ['up', '-d', '--no-deps', '--pull', 'never', '--no-build',
                               '--wait', '--wait-timeout', '180', *writers], stdout=subprocess.DEVNULL)
    print('Verified private backup: ' + str(completed))
    print('Contains secrets and customer data. Copy off-instance privately; do not commit or publish it.')
    return completed



def pack(backup_dir, destination):
    verify(backup_dir)
    require(not destination.exists() and not destination.is_symlink(), 'Archive destination already exists; preserved.')
    destination.parent.mkdir(parents=True, exist_ok=True, mode=0o700)
    # Exclusive creation and private permissions, including on a shared parent.
    created = False
    try:
        with open(destination, 'xb', opener=lambda path, flags: os.open(path, flags, 0o600)) as target:
            created = True
            with tarfile.open(fileobj=target, mode='w:gz') as archive:
                for name in sorted(FILES | {'SHA256SUMS'}):
                    archive.add(backup_dir / name, arcname=name, recursive=False)
    except BaseException:
        if created:
            destination.unlink(missing_ok=True)
        raise
    print('Private archive: ' + str(destination))
    print('SHA256: ' + digest(destination))


def unpack(archive_path, destination):
    require(not destination.exists() and not destination.is_symlink(), 'Unpack destination already exists; preserved.')
    destination.parent.mkdir(parents=True, exist_ok=True, mode=0o700)
    with tempfile.TemporaryDirectory(prefix='.unpack-', dir=destination.parent) as temporary:
        work = Path(temporary)
        with tarfile.open(archive_path, 'r:gz') as archive:
            seen = set()
            for member in archive:
                require(member.name in FILES | {'SHA256SUMS'} and member.name not in seen and member.isfile(),
                        'Unexpected, duplicate or unsafe archive member.')
                seen.add(member.name)
                with archive.extractfile(member) as source, (work / member.name).open('xb') as target:
                    shutil.copyfileobj(source, target)
                (work / member.name).chmod(0o600)
        verify(work)
        work.rename(destination)
    print('Unpacked and verified private backup: ' + str(destination))


def recovery_compose(project, env_file):
    return ['docker', 'compose', '--env-file', str(env_file), '-p', project,
            '-f', str(ROOT / 'compose.recovery.yaml')]


def restore(backup_dir, project, port, image_override=None):
    require(RESTORE_PROJECT.fullmatch(project), 'Restore requires a NEW tabletop-recovery-NAME project.')
    require(1024 <= port <= 65535, 'Use a loopback port between 1024 and 65535.')
    manifest = verify(backup_dir)
    image = image_override or manifest['application_image']
    require(manifest['image_identity'] in compatible_image_identities(image), 'Restore image content differs from the archived image.')
    for infrastructure in ('postgres_image', 'mailpit_image', 'proxy_image'):
        output(['docker', 'image', 'inspect', manifest[infrastructure]])
    # Check before creating configuration, networks or volumes. Failed restores
    # are preserved for inspection and cannot be overwritten by a repeated run.
    for command in (['docker', 'ps', '-aq'], ['docker', 'volume', 'ls', '-q'], ['docker', 'network', 'ls', '-q']):
        require(not output(command + ['--filter', 'label=com.docker.compose.project=' + project]).strip(),
                'Target project already has resources; nothing was overwritten.')
    directory = ROOT / '.release/recoveries'
    directory.mkdir(parents=True, exist_ok=True, mode=0o700)
    env_file = directory / (project + '.env')
    with open(env_file, 'x', opener=lambda path, flags: os.open(path, flags, 0o600)) as target:
        target.write((backup_dir / 'runtime.env').read_text())
        overrides = {'RECOVERY_IMAGE': image, 'RECOVERY_HTTP_PORT': str(port),
                     'RECOVERY_ENV_FILE': str(env_file),
                     'RECOVERY_POSTGRES_IMAGE': manifest['postgres_image'],
                     'RECOVERY_MAILPIT_IMAGE': manifest['mailpit_image'],
                     'RECOVERY_PROXY_IMAGE': manifest['proxy_image']}
        target.write('\n' + '\n'.join(key + '=' + json.dumps(value) for key, value in overrides.items()) + '\n')
    compose = recovery_compose(project, env_file)
    # Compose must not inherit a production DB/password/image override from the shell.
    config = json.loads(output(compose + ['--profile', 'tools', 'config', '--format', 'json']))
    require(config['services']['web']['image'] == image, 'Ambient environment overrides the recovery image.')
    require(set(config['services']) == {'postgres', 'mailpit', 'web', 'tools', 'preview'}, 'Unexpected restore services.')
    require(config['networks']['recovery']['internal'], 'Restore network must block outbound traffic.')
    require(not config['services']['web'].get('ports'), 'Application must stay on the internal network.')
    ports = config['services']['preview']['ports']
    require(len(ports) == 1 and ports[0]['host_ip'] == '127.0.0.1' and str(ports[0]['published']) == str(port), 'Restore must publish only its requested loopback port.')
    run(compose + ['up', '-d', '--wait', '--wait-timeout', '120', 'postgres', 'mailpit'], stdout=subprocess.DEVNULL)
    with (backup_dir / 'database.dump').open('rb') as source:
        run(compose + ['exec', '-T', 'postgres', 'sh', '-c',
                       'exec pg_restore -U "$POSTGRES_USER" -d "$POSTGRES_DB" --single-transaction --exit-on-error --no-owner --no-privileges'], stdin=source, stdout=subprocess.DEVNULL)
    with (backup_dir / 'uploads.tar.gz').open('rb') as source:
        run(compose + ['run', '--rm', '-T', '--no-deps', '--entrypoint', 'tar', 'tools',
                       '-C', 'storage/app', '-xzf', '-'], stdin=source, stdout=subprocess.DEVNULL)
    run(compose + ['run', '--rm', '-T', '--no-deps', 'tools', 'php', 'artisan', 'release:check'])
    run(compose + ['up', '-d', '--wait', '--wait-timeout', '180', 'web', 'preview'], stdout=subprocess.DEVNULL)
    print(f'Restored {project} at http://127.0.0.1:{port}; private settings: {env_file}')
    print('No migrations or seeds were run. No worker/scheduler exists in the recovery configuration.')


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    commands = parser.add_subparsers(dest='command', required=True)
    save = commands.add_parser('backup')
    save.add_argument('destination', nargs='?', type=Path, default=ROOT / '.release/server-backups')
    archive = commands.add_parser('pack')
    archive.add_argument('directory', type=Path)
    archive.add_argument('archive', type=Path)
    extract = commands.add_parser('unpack')
    extract.add_argument('archive', type=Path)
    extract.add_argument('directory', type=Path)
    check = commands.add_parser('verify')
    check.add_argument('directory', type=Path)
    recover = commands.add_parser('restore')
    recover.add_argument('directory', type=Path)
    recover.add_argument('project')
    recover.add_argument('--port', type=int, default=18081)
    recover.add_argument('--image', help='Existing local alias; must match archived image content exactly')
    args = parser.parse_args()
    os.umask(0o077)
    os.chdir(ROOT)
    # Only Docker connection/client settings survive; shell APP_KEY, DB_* and
    # Compose variables must never replace the archived private configuration.
    for key in list(os.environ):
        if key not in {'PATH', 'HOME', 'DOCKER_HOST', 'DOCKER_CONTEXT', 'DOCKER_CONFIG',
                       'DOCKER_TLS_VERIFY', 'DOCKER_CERT_PATH', 'SERVER_PROJECT', 'SERVER_ENV_FILE'}:
            del os.environ[key]
    if args.command == 'verify':
        verify(args.directory.resolve())
        print('Backup checksums, private permissions and upload archive validated.')
    elif args.command == 'pack':
        pack(args.directory.resolve(), args.archive.resolve())
    elif args.command == 'unpack':
        unpack(args.archive.resolve(), args.directory.resolve())
    elif args.command == 'restore':
        require(RESTORE_PROJECT.fullmatch(args.project), 'Restore requires a NEW tabletop-recovery-NAME project.')
        with lock(args.project):
            restore(args.directory.resolve(), args.project, args.port, args.image)
    else:
        project = os.environ.get('SERVER_PROJECT', 'tabletop-server')
        require(re.fullmatch(r'tabletop-server(?:-[a-z0-9][a-z0-9-]*)?', project), 'Invalid server project.')
        env_file = Path(os.environ.get('SERVER_ENV_FILE', ROOT / '.env.server')).resolve()
        os.environ['SERVER_ENV_FILE'] = str(env_file)
        with lock(project):
            require(not (ROOT / '.release/deployments' / project / 'incomplete.json').exists(),
                    'An incomplete deployment requires review before taking another backup.')
            run(['python3', str(ROOT / 'scripts/server/config.py'), 'check'], stdout=subprocess.DEVNULL)
            compose = ['docker', 'compose', '--env-file', str(env_file), '-p', project, '-f', str(ROOT / 'compose.server.yaml')]
            config = json.loads(output(compose + ['--profile', 'tools', 'config', '--format', 'json']))
            backup(compose, config, args.destination.resolve(), project, env_file)


if __name__ == '__main__':
    try:
        main()
    except (ValueError, OSError, KeyError, tarfile.TarError) as error:
        # Never echo configuration values from malformed private backup files.
        print('Recovery operation failed: ' + (str(error) if isinstance(error, ValueError) and not isinstance(error, json.JSONDecodeError) else type(error).__name__), file=sys.stderr)
        sys.exit(1)
