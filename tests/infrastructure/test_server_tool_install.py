"""Real-filesystem installation/retry/failure checks; never connect to AWS or Docker."""
from copy import deepcopy
import fcntl
import importlib.util
import json
import os
from pathlib import Path
import subprocess
import tempfile
import unittest
from unittest.mock import patch

ROOT = Path(__file__).resolve().parents[2]
spec = importlib.util.spec_from_file_location('tools', ROOT / 'scripts/release/prepare-server-tools.py')
tools = importlib.util.module_from_spec(spec)
spec.loader.exec_module(tools)
i = tools.installer


class ServerToolInstallation(unittest.TestCase):
    def setUp(self):
        self.temporary = tempfile.TemporaryDirectory()
        self.addCleanup(self.temporary.cleanup)
        self.root = Path(self.temporary.name)
        self.files = {name: (ROOT / name).read_text() for name in i.UNCHANGED | i.TARGETS}
        self.bundle = {'format': 1, 'revision': 'a' * 40, 'install_id': 'tools-123-1', 'files': self.files}
        (self.root / '.release').mkdir(mode=0o700)
        self.env = self.root / '.env.server'
        self.env.write_bytes(b'APP_KEY=keep-this-key\nRELEASE_IMAGE=keep-this-image\n')
        self.env.chmod(0o600)
        for name in i.UNCHANGED:
            path = self.root / name
            path.parent.mkdir(parents=True, exist_ok=True)
            path.write_text(self.files[name])
        self.old = b'# previously installed recovery helper\n'
        (self.root / 'scripts/server/recovery.py').write_bytes(self.old)
        self.old_patch = patch.object(i, 'OLD_RECOVERY', {i.digest(self.old)})
        self.old_patch.start()
        self.addCleanup(self.old_patch.stop)
        self.validation = patch.object(i, 'validate_configuration')
        self.validator = self.validation.start()
        self.addCleanup(self.validation.stop)

    def marker(self):
        return self.root / '.release/deployments/tabletop-server/incomplete.json'

    def test_install_preserves_settings_configuration_and_original_helper(self):
        settings = self.env.read_bytes(), self.env.stat()
        result = i.install(self.root, self.bundle)
        self.assertEqual(result['status'], 'installed')
        self.assertFalse(result['services_changed'])
        self.assertEqual(self.env.read_bytes(), settings[0])
        self.assertEqual(self.env.stat(), settings[1])
        self.assertFalse(self.marker().exists())
        for name, expected in self.files.items():
            self.assertEqual((self.root / name).read_text(), expected)
        backup = self.root / '.release/tool-installs/tools-123-1/scripts_server_recovery.py'
        self.assertEqual(backup.read_bytes(), self.old)
        self.assertEqual(backup.stat().st_mode & 0o777, 0o600)
        record = json.loads((self.root / '.release/tool-installs/tools-123-1.json').read_text())
        self.assertEqual(record['status'], 'installed')
        self.assertNotIn('APP_KEY', json.dumps(record))

    def test_successful_repeat_does_not_rewrite_helpers_or_backup(self):
        i.install(self.root, self.bundle)
        paths = [self.root / name for name in i.TARGETS]
        before = {path: path.stat().st_mtime_ns for path in paths}
        result = i.install(self.root, self.bundle)
        self.assertEqual(result['status'], 'already-installed')
        self.assertEqual(before, {path: path.stat().st_mtime_ns for path in paths})
        changed = deepcopy(self.bundle)
        changed['revision'] = 'b' * 40
        with self.assertRaisesRegex(ValueError, 'superseded'):
            i.install(self.root, changed)

    def test_unknown_helper_or_configuration_refuses_before_installation(self):
        for name in ('compose.server.yaml', 'scripts/server/recovery.py', 'scripts/server/deploy.py', 'compose.recovery.yaml'):
            path = self.root / name
            original = path.read_bytes() if path.exists() else None
            with self.subTest(name=name):
                path.write_text('unexpected local change')
                with self.assertRaises(ValueError):
                    i.install(self.root, self.bundle)
                self.assertFalse(self.marker().exists())
                if original is None:
                    path.unlink()
                else:
                    path.write_bytes(original)

    def test_configuration_failure_and_busy_lock_leave_helpers_untouched(self):
        self.validator.side_effect = ValueError('Invalid configuration')
        with self.assertRaises(ValueError):
            i.install(self.root, self.bundle)
        self.assertEqual((self.root / 'scripts/server/recovery.py').read_bytes(), self.old)
        self.assertFalse((self.root / 'scripts/server/deploy.py').exists())
        self.validator.side_effect = None
        with (self.root / '.release/locks/tabletop-server.lock').open('a') as handle:
            fcntl.flock(handle, fcntl.LOCK_EX | fcntl.LOCK_NB)
            with self.assertRaisesRegex(ValueError, 'lock'):
                i.install(self.root, self.bundle)

    def test_incomplete_installation_blocks_retries_and_keeps_original(self):
        original_replace = i.replace

        def fail_on_deploy(path, *args, **kwargs):
            if path == self.root / 'scripts/server/deploy.py':
                raise OSError('Controlled disk failure')
            return original_replace(path, *args, **kwargs)

        with patch.object(i, 'replace', side_effect=fail_on_deploy):
            with self.assertRaises(OSError):
                i.install(self.root, self.bundle)
        self.assertTrue(self.marker().is_file())
        record = json.loads((self.root / '.release/tool-installs/tools-123-1.json').read_text())
        self.assertEqual(record['status'], 'failed')
        self.assertEqual((self.root / '.release/tool-installs/tools-123-1/scripts_server_recovery.py').read_bytes(), self.old)
        with self.assertRaisesRegex(ValueError, 'incomplete'):
            i.install(self.root, self.bundle)

    def test_symlink_parent_and_unexpected_file_paths_are_refused(self):
        changed = deepcopy(self.bundle)
        changed['files']['../../bad'] = 'bad'
        with self.assertRaises(ValueError):
            i.install(self.root, changed)
        (self.root / 'scripts/server/recovery.py').unlink()
        (self.root / 'scripts/server/recovery.py').symlink_to(self.env)
        with self.assertRaisesRegex(ValueError, 'symlink'):
            i.install(self.root, self.bundle)

    def test_runtime_setting_change_is_detected_before_installation(self):
        self.validator.side_effect = lambda root: self.env.write_bytes(b'operator changed the settings')
        with self.assertRaisesRegex(ValueError, 'settings changed during preflight'):
            i.install(self.root, self.bundle)
        self.assertFalse(self.marker().exists())
        self.assertEqual((self.root / 'scripts/server/recovery.py').read_bytes(), self.old)

    def test_nonprivate_records_and_preexisting_marker_refuse_install(self):
        records = self.root / '.release/tool-installs'
        records.mkdir(mode=0o755)
        records.chmod(0o755)  # Other infrastructure tests deliberately tighten umask.
        with self.assertRaisesRegex(ValueError, 'private'):
            i.install(self.root, self.bundle)
        records.chmod(0o700)
        self.marker().write_text('{}')
        with self.assertRaisesRegex(ValueError, 'incomplete'):
            i.install(self.root, self.bundle)

    def test_prepared_ssm_request_is_bounded_and_can_execute_in_disposable_directory(self):
        # Exercise the actual compressed delivery/entrypoint, without submitting
        # SSM or running Docker. Substitute only root and configuration checker.
        program = (ROOT / 'scripts/server/install-tools.py').read_text()
        program += '\nOLD_RECOVERY = {' + repr(i.digest(self.old)) + '}\nvalidate_configuration = lambda root: None\n'
        request = tools.request({'revision': 'a' * 40, 'run_id': 123, 'attempt': 1}, self.files, program)
        self.assertEqual(request['InstanceIds'], [tools.INSTANCE])
        command = request['Parameters']['commands'][0]
        self.assertLessEqual(len(command.encode()), 24_000)
        command = command.replace("Path('/opt/tabletop-supply')", 'Path(' + repr(str(self.root)) + ')')
        result = subprocess.run(['bash', '-c', command], capture_output=True, text=True, check=True)
        self.assertEqual(json.loads(result.stdout)['status'], 'installed')
        self.assertEqual((self.root / 'scripts/server/deploy.py').read_text(), self.files['scripts/server/deploy.py'])

    def test_validation_command_cannot_start_services_or_inherit_app_overrides(self):
        # Use the real validator independently of the fixture's replacement.
        self.validation.stop()
        with patch.dict(os.environ, {'APP_KEY': 'override', 'COMPOSE_FILE': 'wrong', 'DOCKER_HOST': 'tcp://wrong'}):
            with patch.object(i.subprocess, 'run', return_value=subprocess.CompletedProcess([], 0)) as run:
                i.validate_configuration(self.root)
        args, kwargs = run.call_args
        self.assertEqual(args[0][-1], 'check')
        self.assertNotIn('APP_KEY', kwargs['env'])
        self.assertNotIn('COMPOSE_FILE', kwargs['env'])
        self.assertNotIn('DOCKER_HOST', kwargs['env'])


if __name__ == '__main__':
    unittest.main()
