"""Deployment state/failure tests; actual PostgreSQL/TLS rehearsal runs in release CI."""
from contextlib import redirect_stdout, redirect_stderr
import importlib.util
import io
import json
import os
from pathlib import Path
import subprocess
import tempfile
import unittest
from unittest.mock import patch

ROOT = Path(__file__).resolve().parents[2]
spec = importlib.util.spec_from_file_location('deploy', ROOT / 'scripts/server/deploy.py')
deploy = importlib.util.module_from_spec(spec)
spec.loader.exec_module(deploy)
OLD = deploy.config.REPOSITORY + '@sha256:' + 'a' * 64
NEW = deploy.config.REPOSITORY + '@sha256:' + 'b' * 64
REVISION = 'c' * 40


class FixtureServer:
    """Record effects while allowing failures at real orchestration boundaries."""
    project = 'tabletop-server-deploy-unit'
    compose = ['compose']

    def __init__(self, root):
        self.image = OLD
        self.root = root
        self.events = []
        self.failure = None
        self.work = None
        self.migration_files = {'old.php': 'same'}

    def event(self, name):
        self.events.append(name)
        if name == self.failure:
            raise ValueError('Injected failure')

    def configuration(self):
        return {'services': {role: {'image': self.image if role == 'web' else role}
                             for role in ('web', 'proxy', 'postgres', 'mailpit')}}

    def inspect(self, image):
        self.event('inspect-' + ('new' if image == NEW else 'old'))
        return {'Os': 'linux', 'Architecture': 'amd64',
                'Config': {'Labels': {'org.opencontainers.image.revision': REVISION}}}

    def verify_processes(self, resolved, image, revision):
        self.event('verify-' + ('new' if image == NEW else 'old'))

    def container(self, role):
        return {'State': {'Running': True}, 'Config': {'Image': role}}

    def verify_infrastructure(self, resolved):
        pass

    def migrations(self, image):
        return {'old.php': 'same'} if image == OLD else self.migration_files

    def command(self, args, **kwargs):
        if 'migrate' in args:
            self.event('migrate')
        return ''

    def readiness(self):
        self.event('ready-' + ('new' if self.image == NEW else 'old'))

    def https(self, resolved):
        self.event('https-' + ('new' if self.image == NEW else 'old'))

    def stop(self, *roles):
        self.event('stop-' + '-'.join(roles))

    def up(self, *roles):
        self.event('up-' + '-'.join(roles))

    def backup(self, resolved):
        self.event('backup')
        return self.root / 'backup'

    def switch_image(self, previous, image):
        self.event('switch')
        self.image = image


class ServerDeploymentTest(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.root = Path(self.temp.name)
        (self.root / '.release').mkdir()
        for obj in (deploy, deploy.recovery):
            patcher = patch.object(obj, 'ROOT', self.root)
            patcher.start()
            self.addCleanup(patcher.stop)
        patcher = patch.object(deploy.recovery, 'verify', return_value={'format': 1})
        patcher.start()
        self.addCleanup(patcher.stop)
        self.server = FixtureServer(self.root)
        self.stream = io.StringIO()

    def execute(self, deployment_id='release-1', image=NEW, previous=OLD):
        with redirect_stdout(self.stream), redirect_stderr(self.stream):
            return deploy.deploy(self.server, image, REVISION, previous, deployment_id)

    def record(self):
        return json.loads((self.root / '.release/deployments' / self.server.project / 'release-1.json').read_text())

    def marker(self):
        return self.root / '.release/deployments' / self.server.project / 'incomplete.json'

    def test_success_backs_up_before_migrating_and_records_exact_images(self):
        result = self.execute()
        self.assertEqual('succeeded', result['status'])
        self.assertLess(self.server.events.index('backup'), self.server.events.index('switch'))
        self.assertLess(self.server.events.index('stop-worker-scheduler-web'), self.server.events.index('backup'))
        self.assertLess(self.server.events.index('migrate'), self.server.events.index('up-web'))
        self.assertEqual(1, self.server.events.count('migrate'))
        self.assertEqual(OLD, (self.root / '.release' / (self.server.project + '.previous-image')).read_text().strip())
        self.assertEqual(NEW, (self.root / '.release' / (self.server.project + '.current-image')).read_text().strip())
        self.assertFalse(self.marker().exists())

    def test_successful_repeat_verifies_without_restart_backup_or_migration(self):
        self.execute()
        self.server.events.clear()
        self.execute()
        self.assertEqual(['verify-new', 'ready-new', 'https-new'], self.server.events)

    def test_reused_id_with_different_parameters_and_superseded_success_refuse(self):
        self.execute()
        with self.assertRaisesRegex(ValueError, 'different parameters'):
            self.execute(previous=NEW)
        self.server.image = OLD
        with self.assertRaisesRegex(ValueError, 'replaced'):
            self.execute()

    def test_wrong_current_and_uncached_candidate_do_not_stop_services(self):
        with self.assertRaisesRegex(ValueError, 'expect-current'):
            self.execute(previous=NEW)
        self.assertFalse(self.marker().exists())
        self.assertFalse(any(e.startswith('stop') for e in self.server.events))
        self.server.failure = 'inspect-new'
        with self.assertRaises(ValueError):
            self.execute(deployment_id='release-2')
        self.assertFalse(any(e.startswith('stop') for e in self.server.events))

    def test_changed_migration_rejected_before_maintenance(self):
        self.server.migration_files = {'old.php': 'changed'}
        with self.assertRaisesRegex(ValueError, 'migration definitions'):
            self.execute()
        self.assertEqual('failed', self.record()['status'])
        self.assertFalse(self.record()['maintenance_started'])
        self.assertNotIn('backup', self.server.events)

    def test_wrong_cached_revision_is_rejected_before_maintenance(self):
        with patch.object(self.server, 'inspect', return_value={
            'Os': 'linux', 'Architecture': 'amd64', 'Config': {'Labels': {'org.opencontainers.image.revision': 'wrong'}}
        }):
            with self.assertRaisesRegex(ValueError, 'expected source commit'):
                self.execute()
        self.assertNotIn('backup', self.server.events)
        self.assertFalse(self.marker().exists())

    def test_backup_failure_keeps_proxy_and_writers_stopped_without_image_change(self):
        self.server.failure = 'backup'
        with self.assertRaises(ValueError):
            self.execute()
        self.assertEqual(OLD, self.server.image)
        self.assertNotIn('switch', self.server.events)
        self.assertNotIn('migrate', self.server.events)
        self.assertTrue(self.marker().exists())
        self.assertEqual(['stop-proxy', 'stop-worker-scheduler-web'], self.server.events[-2:])

    def test_migration_and_post_start_failures_never_undo_schema_or_reopen_proxy(self):
        for failure in ('migrate', 'up-web', 'https-new'):
            with self.subTest(failure=failure):
                self.server.failure = failure
                with self.assertRaises(ValueError):
                    self.execute(deployment_id='fail-' + failure)
                self.assertEqual(NEW, self.server.image)
                self.assertTrue(self.marker().exists())
                self.assertNotIn('rollback', self.server.events)
                self.assertEqual(['stop-proxy', 'stop-worker-scheduler-web'], self.server.events[-2:])
                self.marker().unlink()
                self.server = FixtureServer(self.root)

    def test_incomplete_marker_blocks_new_attempt_and_failed_id_is_not_retried(self):
        self.server.failure = 'backup'
        with self.assertRaises(ValueError):
            self.execute()
        self.server.events.clear()
        with self.assertRaisesRegex(ValueError, 'incomplete'):
            self.execute(deployment_id='another-release')
        self.assertEqual([], self.server.events)
        self.marker().unlink()
        with self.assertRaisesRegex(ValueError, 'did not succeed'):
            self.execute()

    def test_project_lock_excludes_another_operation(self):
        with deploy.recovery.lock(self.server.project):
            with self.assertRaisesRegex(ValueError, 'Another operation'):
                with deploy.recovery.lock(self.server.project):
                    self.fail('Second lock acquired')

    def test_interruption_stops_writers_and_reports_incomplete_cleanup_honestly(self):
        with patch.object(self.server, 'backup', side_effect=KeyboardInterrupt):
            with self.assertRaises(KeyboardInterrupt):
                self.execute()
        self.assertEqual('failed', self.record()['status'])
        self.assertTrue(self.record()['cleanup_succeeded'])
        self.assertTrue(self.marker().exists())
        self.marker().unlink()
        self.server = FixtureServer(self.root)
        self.server.failure = 'stop-proxy'
        with self.assertRaises(ValueError):
            self.execute(deployment_id='cleanup-failure')
        record = json.loads((self.marker().parent / 'cleanup-failure.json').read_text())
        self.assertFalse(record['cleanup_succeeded'])
        self.assertTrue(self.marker().exists())

    def test_interrupted_migration_stops_only_its_own_tools_container(self):
        for owner in (self.server.project, 'unrelated-project'):
            with self.subTest(owner=owner):
                calls = []

                def command(args, **kwargs):
                    calls.append(args)
                    if 'migrate' in args:
                        raise KeyboardInterrupt
                    if args[:2] == ['docker', 'ps'] and '-a' not in args and any('name=' in arg for arg in args):
                        return 'container-id\n'
                    if args[:2] == ['docker', 'inspect']:
                        return json.dumps([{'Config': {'Labels': {
                            'com.docker.compose.project': owner, 'com.docker.compose.service': 'tools'
                        }}}])
                    return ''

                with patch.object(self.server, 'command', side_effect=command):
                    with self.assertRaises(KeyboardInterrupt):
                        self.execute(deployment_id=owner)
                self.assertEqual(owner == self.server.project, ['docker', 'stop', 'container-id'] in calls)
                self.marker().unlink()
                self.server = FixtureServer(self.root)

    def test_request_rejects_tags_other_repositories_and_shell_fragments(self):
        deploy.validate_request(NEW, REVISION, OLD, 'release-1')
        for image, revision, name in [(NEW.replace('@sha256:', ':tag-'), REVISION, 'ok'),
                                      (NEW.replace('tabletop-supply', 'another-app'), REVISION, 'ok'),
                                      (NEW, 'short', 'ok'), (NEW, REVISION, '../escape'),
                                      (NEW, REVISION, 'id;echo-secret')]:
            with self.assertRaises(ValueError):
                deploy.validate_request(image, revision, OLD, name)

    def test_atomic_image_selection_preserves_other_bytes_permissions_and_owner(self):
        path = self.root / 'private.env'
        original = ('# fixture\r\nRELEASE_IMAGE=' + OLD + '\r\nAPP_KEY=secret\nDB_PASSWORD=secret\n').encode()
        path.write_bytes(original)
        path.chmod(0o600)
        before = path.stat()
        server = deploy.Server('tabletop-server-unit', path)
        server.switch_image(OLD, NEW)
        self.assertEqual(original.replace(OLD.encode(), NEW.encode()), path.read_bytes())
        after = path.stat()
        self.assertEqual((before.st_uid, before.st_gid, 0o600), (after.st_uid, after.st_gid, after.st_mode & 0o777))
        with self.assertRaisesRegex(ValueError, 'changed'):
            server.switch_image(OLD, NEW)

    def test_ambient_app_database_compose_and_proxy_values_are_not_inherited(self):
        with patch.dict(os.environ, {'APP_KEY': 'wrong', 'DB_PASSWORD': 'wrong', 'RELEASE_IMAGE': 'wrong',
                                     'COMPOSE_FILE': 'wrong', 'HTTPS_PROXY': 'wrong'}):
            server = deploy.Server('tabletop-server-unit', self.root / 'private.env')
        self.assertFalse({'APP_KEY', 'DB_PASSWORD', 'RELEASE_IMAGE', 'COMPOSE_FILE', 'HTTPS_PROXY'} & server.environment.keys())

    def test_changed_private_settings_and_mismatched_volume_are_rejected(self):
        path = self.root / 'private.env'
        path.write_text('RELEASE_IMAGE=' + OLD + '\nAPP_KEY=original\n')
        server = deploy.Server('tabletop-server-unit', path)
        server.settings_snapshot = path.read_bytes()
        path.write_text(path.read_text().replace('original', 'changed'))
        with self.assertRaisesRegex(ValueError, 'settings changed'):
            server.switch_image(OLD, NEW)
        config = {'volumes': {'uploads': {'name': 'expected'}}}
        live = {'Mounts': [{'Destination': '/var/www/html/storage/app', 'Type': 'volume', 'Name': 'wrong'}]}
        with self.assertRaisesRegex(ValueError, 'data volume differs'):
            server.verify_volume(live, config, 'uploads', '/var/www/html/storage/app')

    def test_subprocess_error_details_stay_in_private_files(self):
        server = deploy.Server('tabletop-server-unit', self.root / 'private.env')
        server.work = self.root
        result = subprocess.CompletedProcess(['docker'], 1, b'private password', b'private key')
        with patch.object(deploy.subprocess, 'run', return_value=result):
            with self.assertRaisesRegex(ValueError, 'private deployment diagnostics') as error:
                server.command(['docker'])
        self.assertNotIn('password', str(error.exception))
        log = self.root / 'command-1.log'
        self.assertEqual(b'private passwordprivate key', log.read_bytes())
        self.assertEqual(0o600, log.stat().st_mode & 0o777)

    def test_live_key_mismatch_is_refused_without_exposing_key(self):
        server = deploy.Server('tabletop-server-unit', self.root / 'private.env')
        resolved = {'services': {'web': {'environment': {'APP_KEY': 'new-private-key'}}}}
        live = {'State': {'Running': True}, 'Image': 'image-id', 'Config': {
            'Image': OLD, 'Labels': {'org.opencontainers.image.revision': REVISION}, 'Env': ['APP_KEY=old-private-key']}}
        with patch.object(server, 'inspect', return_value={'Id': 'image-id'}), \
                patch.object(server, 'container', return_value=live):
            with self.assertRaisesRegex(ValueError, 'Runtime application settings differ') as error:
                server.verify_processes(resolved, OLD, REVISION)
        self.assertNotIn('private-key', str(error.exception))


if __name__ == '__main__':
    unittest.main()
