#!/usr/bin/env python3
"""Deploy a cached, approved ECR digest to an existing server; never pull/build/restore."""
import argparse
from datetime import datetime, timezone
import importlib.util
import json
import os
from pathlib import Path
import re
import signal
import subprocess
import sys
import tempfile
import time
import urllib.request

ROOT = Path(__file__).resolve().parents[2]


def module(name):
    spec = importlib.util.spec_from_file_location('server_' + name, ROOT / 'scripts/server' / (name + '.py'))
    result = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(result)
    return result


config = module('config')
recovery = module('recovery')
require = recovery.require
SAFE_ENV = {'PATH', 'HOME', 'DOCKER_HOST', 'DOCKER_CONTEXT', 'DOCKER_CONFIG',
            'DOCKER_TLS_VERIFY', 'DOCKER_CERT_PATH'}


def timestamp():
    return datetime.now(timezone.utc).isoformat()


def atomic_write(path, content, owner=None):
    """Replace only complete private files, preserving runtime-file ownership."""
    require(not path.is_symlink(), 'Refusing a symlink file.')
    descriptor, temporary = tempfile.mkstemp(prefix='.deploy-', dir=path.parent)
    try:
        with os.fdopen(descriptor, 'wb') as target:
            if owner and (os.fstat(target.fileno()).st_uid, os.fstat(target.fileno()).st_gid) != owner:
                os.fchown(target.fileno(), *owner)
            os.fchmod(target.fileno(), 0o600)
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


def private_directory(path):
    require(not path.is_symlink(), 'Refusing a symlink directory.')
    path.mkdir(parents=True, exist_ok=True, mode=0o700)
    require(path.stat().st_mode & 0o077 == 0, 'Deployment records must be private (mode 700).')


def validate_request(image, revision, previous, deployment_id):
    require(config.IMAGE.fullmatch(image) and config.IMAGE.fullmatch(previous),
            'Use full ECR repository@sha256 digests for both images.')
    require(re.fullmatch(r'[a-f0-9]{40}', revision), 'Use the full expected source commit.')
    require(re.fullmatch(r'[a-z0-9][a-z0-9-]{0,79}', deployment_id), 'Use a simple deployment ID (1–80 lowercase letters, digits or hyphens).')


class Server:
    def __init__(self, project, env_file):
        require(re.fullmatch(r'tabletop-server(?:-[a-z0-9][a-z0-9-]*)?', project), 'Invalid server project.')
        self.project = project
        self.env_file = env_file.absolute()
        self.environment = {key: value for key, value in os.environ.items() if key in SAFE_ENV}
        self.environment['SERVER_ENV_FILE'] = str(self.env_file)
        self.compose = ['docker', 'compose', '--env-file', str(self.env_file), '-p', project,
                        '-f', str(ROOT / 'compose.server.yaml')]
        self.work = None
        self.counter = 0
        self.settings_snapshot = None

    def command(self, args, capture=False, timeout=600):
        self.counter += 1
        try:
            result = subprocess.run(args, cwd=ROOT, env=self.environment, stdin=subprocess.DEVNULL,
                                    stdout=subprocess.PIPE, stderr=subprocess.PIPE, timeout=timeout)
        except subprocess.TimeoutExpired as error:
            if self.work:
                atomic_write(self.work / ('command-' + str(self.counter) + '.log'),
                             (error.stdout or b'') + (error.stderr or b''))
            raise ValueError('Command timed out; deployment state requires review.') from None
        if self.work and (not capture or result.returncode):
            atomic_write(self.work / ('command-' + str(self.counter) + '.log'), result.stdout + result.stderr)
        require(result.returncode == 0, 'Command failed; inspect the private deployment diagnostics.')
        return result.stdout.decode()

    def configuration(self):
        require(not self.env_file.is_symlink() and self.env_file.is_file(), 'Use an existing regular private server settings file.')
        require(self.env_file.stat().st_mode & 0o077 == 0, 'Server settings must be private (mode 600).')
        content = self.env_file.read_bytes()
        require(self.settings_snapshot is None or content == self.settings_snapshot,
                'Private server settings changed during deployment; stop for review.')
        self.settings_snapshot = content
        resolved = json.loads(self.command(self.compose + ['--profile', 'tools', 'config', '--format', 'json'], capture=True))
        config.validate(resolved)
        return resolved

    def inspect(self, image):
        return json.loads(self.command(['docker', 'image', 'inspect', image], capture=True))[0]

    def container(self, service):
        ids = self.command(self.compose + ['ps', '-a', '-q', service], capture=True).split()
        require(len(ids) == 1, 'Expected exactly one existing container for ' + service + '.')
        return json.loads(self.command(['docker', 'inspect', ids[0]], capture=True))[0]

    def verify_processes(self, resolved, image, revision):
        identity = self.inspect(image)['Id']
        for role in ('web', 'worker', 'scheduler'):
            live = self.container(role)
            require(live['State']['Running'] and live['Image'] == identity and live['Config']['Image'] == image,
                    'Running application processes do not match the selected image.')
            require(live['Config']['Labels'].get('org.opencontainers.image.revision') == revision,
                    'Running application revision differs from the expected commit.')
            environment = dict(entry.split('=', 1) for entry in live['Config']['Env'])
            require(all(environment.get(key) == value for key, value in resolved['services'][role]['environment'].items()),
                    'Runtime application settings differ from the private configuration.')
            self.verify_volume(live, resolved, 'uploads', '/var/www/html/storage/app')
        require(self.container('web')['State'].get('Health', {}).get('Status') == 'healthy', 'Web is not healthy.')

    def verify_volume(self, live, resolved, name, destination):
        volume = resolved['volumes'][name]
        require(not volume.get('external'), 'Deployment does not adopt external volumes.')
        matches = [mount for mount in live['Mounts'] if mount['Destination'] == destination]
        require(len(matches) == 1 and matches[0]['Type'] == 'volume' and matches[0]['Name'] == volume['name'],
                'Existing data volume differs from the selected server project.')

    def verify_infrastructure(self, resolved):
        mounts = {'proxy': [('caddy-data', '/data'), ('caddy-config', '/config')],
                  'postgres': [('postgres-data', '/var/lib/postgresql/data')], 'mailpit': []}
        for role, volumes in mounts.items():
            live = self.container(role)
            require(live['State']['Running'] and live['Config']['Image'] == resolved['services'][role]['image'],
                    'Existing infrastructure is stopped or differs from the private configuration.')
            for name, destination in volumes:
                self.verify_volume(live, resolved, name, destination)
        require(self.container('postgres')['State'].get('Health', {}).get('Status') == 'healthy', 'PostgreSQL is not healthy.')

    def migrations(self, image):
        php = '$f=glob("database/migrations/*.php");sort($f);$r=[];foreach($f as $p){$r[basename($p)]=hash_file("sha256",$p);}echo json_encode($r,JSON_THROW_ON_ERROR);'
        return json.loads(self.command(['docker', 'run', '--rm', '--pull', 'never', '--network', 'none', '--entrypoint', 'php', image, '-r', php], capture=True))

    def switch_image(self, previous, image):
        original = self.env_file.read_bytes()
        require(self.settings_snapshot is None or original == self.settings_snapshot,
                'Private server settings changed during deployment; stop for review.')
        matches = re.findall(rb'^RELEASE_IMAGE=([^\r\n]*)', original, flags=re.M)
        require(matches == [previous.encode()], 'Runtime image changed or RELEASE_IMAGE is ambiguous; stop for review.')
        content = re.sub(rb'^RELEASE_IMAGE=[^\r\n]*', lambda _: b'RELEASE_IMAGE=' + image.encode(), original, flags=re.M)
        stat = self.env_file.stat()
        atomic_write(self.env_file, content, (stat.st_uid, stat.st_gid))
        self.settings_snapshot = content

    def backup(self, resolved):
        # Writers were already stopped under the same lock. backup() therefore
        # sees no running writers to resume, including on its failure path.
        return recovery.backup(self.compose, resolved, ROOT / '.release/server-backups', self.project, self.env_file)

    def readiness(self):
        self.command(self.compose + ['exec', '-T', 'web', 'php', 'artisan', 'release:check'])

    def https(self, resolved):
        url = 'https://' + resolved['services']['proxy']['environment']['SERVER_HOST'] + '/ready'
        opener = urllib.request.build_opener(urllib.request.ProxyHandler({}))
        for attempt in range(3):
            try:
                with opener.open(url, timeout=15) as response:
                    body = json.load(response)
                    require(response.url == url and body.get('status') == 'ready' and
                            body.get('checks') and all(value is True for value in body['checks'].values()),
                            'HTTPS readiness did not pass.')
                return
            except (OSError, ValueError):
                if attempt == 2:
                    raise ValueError('HTTPS readiness failed; inspect the proxy and application.') from None
                time.sleep(2)

    def up(self, *services):
        self.command(self.compose + ['up', '-d', '--no-deps', '--force-recreate', '--pull', 'never',
                                    '--no-build', '--wait', '--wait-timeout', '180', *services])

    def stop(self, *services):
        self.command(self.compose + ['stop', *services])


def deploy(server, image, revision, previous, deployment_id):
    """Caller holds the host lock. Only main() exposes a production CLI."""
    require(re.fullmatch(r'[a-z0-9][a-z0-9-]{0,79}', deployment_id), 'Invalid deployment ID.')
    directory = ROOT / '.release/deployments' / server.project
    private_directory(directory)
    marker = directory / 'incomplete.json'
    record_path = directory / (deployment_id + '.json')
    request = {'deployment_id': deployment_id, 'image': image, 'revision': revision, 'expected_current': previous}
    require(not marker.exists(), 'An incomplete deployment requires operator review; services were not changed.')
    if record_path.exists():
        record = json.loads(record_path.read_text())
        require(record['request'] == request, 'Deployment ID was already used with different parameters.')
        require(record['status'] == 'succeeded', 'Deployment ID did not succeed; review it before using a new ID.')
        resolved = server.configuration()
        require(resolved['services']['web']['image'] == image, 'This successful deployment has since been replaced.')
        server.verify_processes(resolved, image, revision)
        server.readiness()
        server.https(resolved)
        print('Already deployed and verified; no migration, backup or restart performed.')
        return record

    work = directory / deployment_id
    private_directory(work)
    server.work = work
    record = {'format': 1, 'request': request, 'status': 'running', 'phase': 'preflight',
              'started_utc': timestamp(), 'maintenance_started': False, 'migration_started': False}

    def save():
        record['updated_utc'] = timestamp()
        atomic_write(record_path, (json.dumps(record, indent=2) + '\n').encode())

    def phase(name):
        record['phase'] = name
        save()
        print('Deployment phase: ' + name, flush=True)

    migration_container = server.project + '-deployment-' + deployment_id
    try:
        phase('preflight')
        resolved = server.configuration()
        require(resolved['services']['web']['image'] == previous, 'Configured image differs from --expect-current; nothing was deployed.')
        require(image != previous, 'Target image is already selected; repeat its successful deployment ID to verify it.')
        candidate = server.inspect(image)
        require(candidate['Os'] == 'linux' and candidate['Architecture'] == 'amd64', 'Target image must be linux/amd64.')
        require(candidate['Config']['Labels'].get('org.opencontainers.image.revision') == revision,
                'Cached target image does not match the expected source commit.')
        current = server.inspect(previous)
        server.verify_processes(resolved, previous, current['Config']['Labels']['org.opencontainers.image.revision'])
        server.verify_infrastructure(resolved)
        require(not server.command(['docker', 'ps', '-q', '--filter', 'label=com.docker.compose.project=' + server.project,
                                    '--filter', 'label=com.docker.compose.service=tools'], capture=True).strip(),
                'A tools container is still running; review it before deployment.')
        require(not server.command(['docker', 'ps', '-a', '-q', '--filter', 'name=^/' + migration_container + '$'], capture=True).strip(),
                'Deployment tools container name already exists; review it before deployment.')
        old_migrations, new_migrations = server.migrations(previous), server.migrations(image)
        require(all(new_migrations.get(name) == value for name, value in old_migrations.items()),
                'Target removes or changes existing migration definitions; review compatibility first.')
        server.readiness()
        server.https(resolved)
        record['previous_revision'] = current['Config']['Labels']['org.opencontainers.image.revision']
        # Persist uncertainty before touching a service, including if the process
        # is killed before it can write its normal failure record.
        atomic_write(marker, (json.dumps({'deployment_id': deployment_id}) + '\n').encode())
        record['maintenance_started'] = True
        phase('maintenance')
        server.stop('proxy')
        server.stop('worker', 'scheduler', 'web')
        phase('backup')
        backup = server.backup(resolved)
        recovery.verify(backup)
        record['backup_directory'] = str(backup)
        phase('configuration')
        server.switch_image(previous, image)
        selected = server.configuration()
        require(selected['services']['web']['image'] == image, 'Image selection did not persist.')
        phase('migrations')
        record['migration_started'] = True
        save()
        server.command(server.compose + ['run', '--rm', '-T', '--no-deps', '--pull', 'never', '--name', migration_container,
                                        'tools', 'php', 'artisan', 'migrate', '--force', '--no-interaction'])
        phase('web')
        server.up('web')
        server.readiness()
        phase('background')
        server.up('worker', 'scheduler')
        server.verify_processes(selected, image, revision)
        phase('https')
        server.up('proxy')
        server.https(selected)
        # Keep previous/current image files compatible with the guided runbook.
        for suffix, value in (('previous-image', previous), ('current-image', image), ('last-image-change', timestamp())):
            atomic_write(ROOT / '.release' / (server.project + '.' + suffix), (value + '\n').encode())
        record['status'] = 'succeeded'
        phase('complete')
        marker.unlink()
        print('Deployment succeeded. Private record: ' + str(record_path))
        return record
    except BaseException:
        # Never undo a migration or blindly expose the previous application.
        # A killed process leaves the marker; future deploy/backup CLIs refuse it.
        cleanup_ok = True
        if record['maintenance_started']:
            for roles in (('proxy',), ('worker', 'scheduler', 'web')):
                try:
                    server.stop(*roles)
                except BaseException:
                    cleanup_ok = False
            if record['migration_started']:
                try:
                    ids = server.command(['docker', 'ps', '-q', '--filter', 'name=^/' + migration_container + '$'], capture=True).split()
                    if ids:
                        live = json.loads(server.command(['docker', 'inspect', ids[0]], capture=True))[0]
                        labels = live['Config'].get('Labels') or {}
                        require(labels.get('com.docker.compose.project') == server.project and
                                labels.get('com.docker.compose.service') == 'tools', 'Refusing to stop an unrelated container.')
                        server.command(['docker', 'stop', *ids])
                except BaseException:
                    cleanup_ok = False
        record['status'] = 'failed'
        record['cleanup_succeeded'] = cleanup_ok
        save()
        print('Deployment failed ' + ('during maintenance; keep access closed and review schema/jobs.' if record['maintenance_started'] else 'before maintenance; application services were not changed.'), file=sys.stderr)
        print('Private record: ' + str(record_path), file=sys.stderr)
        raise


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--image', required=True)
    parser.add_argument('--revision', required=True)
    parser.add_argument('--expect-current', required=True)
    parser.add_argument('--deployment-id', required=True, help='Reuse only to verify an already successful request')
    args = parser.parse_args()
    validate_request(args.image, args.revision, args.expect_current, args.deployment_id)
    os.umask(0o077)
    os.chdir(ROOT)
    project = os.environ.get('SERVER_PROJECT', 'tabletop-server')
    env_file = Path(os.environ.get('SERVER_ENV_FILE', ROOT / '.env.server'))
    # recovery.backup() also invokes Compose directly; keep it in the same clean
    # environment as Server rather than inheriting shell APP_KEY/DB/Compose values.
    server = Server(project, env_file)
    os.environ.clear()
    os.environ.update(server.environment)

    def interrupted(_number, _frame):
        raise ValueError('Deployment interrupted; review its private record.')

    signal.signal(signal.SIGTERM, interrupted)
    signal.signal(signal.SIGINT, interrupted)
    with recovery.lock(project):
        deploy(server, args.image, args.revision, args.expect_current, args.deployment_id)


if __name__ == '__main__':
    try:
        main()
    except (ValueError, OSError, KeyError, subprocess.SubprocessError) as error:
        # Do not echo arbitrary Docker/Compose/config errors into an SSM/CI log.
        print(str(error) if type(error) is ValueError else 'Deployment command failed; inspect private records/diagnostics.', file=sys.stderr)
        sys.exit(1)
