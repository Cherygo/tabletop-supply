"""Offline safety checks; real PostgreSQL round-trip is exercised in release CI."""
import hashlib
import importlib.util
import io
import json
import os
from pathlib import Path
import tarfile
import tempfile
import sys
import unittest
from unittest.mock import patch

ROOT = Path(__file__).resolve().parents[2]
spec = importlib.util.spec_from_file_location('recovery', ROOT / 'scripts/server/recovery.py')
recovery = importlib.util.module_from_spec(spec)
spec.loader.exec_module(recovery)


class RecoverySafetyTest(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.backup = Path(self.temp.name)
        self.backup.chmod(0o700)
        (self.backup / 'database.dump').write_bytes(b'fixture')
        (self.backup / 'runtime.env').write_text('APP_KEY=private-fixture\n')
        (self.backup / 'manifest.json').write_text(json.dumps({'format': 1}))
        self.archive()

    def archive(self, name='./public/example.png', kind=tarfile.REGTYPE):
        with tarfile.open(self.backup / 'uploads.tar.gz', 'w:gz') as target:
            member = tarfile.TarInfo(name)
            member.type = kind
            member.size = 1 if kind == tarfile.REGTYPE else 0
            target.addfile(member, io.BytesIO(b'x') if member.size else None)
        self.checksums()

    def checksums(self):
        (self.backup / 'SHA256SUMS').write_text(''.join(
            hashlib.sha256((self.backup / name).read_bytes()).hexdigest() + '  ' + name + '\n'
            for name in sorted(recovery.FILES)))
        for path in self.backup.iterdir():
            path.chmod(0o600)

    def image_fixture(self):
        return {'Config': {'Cmd': ['apache2-foreground'], 'Env': ['APP_ENV=production'],
                           'User': '1000', 'Entrypoint': ['release-entrypoint']},
                'RootFS': {'Type': 'layers', 'Layers': ['sha256:' + 'a' * 64]},
                'Os': 'linux', 'Architecture': 'amd64'}

    def test_classic_and_containerd_inspect_metadata_have_same_identity(self):
        classic = self.image_fixture()
        desktop = json.loads(json.dumps(classic))
        desktop['Config'].update(OnBuild=None, Volumes=None)
        with patch.object(recovery, 'image_content', side_effect=[classic, desktop]):
            self.assertEqual(recovery.image_identity('classic'), recovery.image_identity('desktop'))

    def test_existing_backups_keep_all_absent_null_fingerprints_compatible(self):
        content = self.image_fixture()
        with patch.object(recovery, 'image_content', return_value=content):
            candidates = recovery.compatible_image_identities('fixture')
        self.assertEqual(4, len(candidates))
        for on_build in (False, True):
            for volumes in (False, True):
                config = dict(content['Config'])
                if on_build:
                    config['OnBuild'] = None
                if volumes:
                    config['Volumes'] = None
                self.assertIn(recovery.fingerprint({**content, 'Config': config}), candidates)

    def test_meaningful_config_filesystem_and_platform_changes_still_fail(self):
        baseline = self.image_fixture()
        expected = recovery.fingerprint(baseline)
        changes = [('Config', 'OnBuild', ['RUN echo changed']),
                   ('Config', 'Volumes', {'/data': {}}),
                   ('Config', 'Cmd', ['different-command']),
                   ('Config', 'Env', ['APP_ENV=local']),
                   ('Config', 'User', '0'),
                   ('Config', 'Entrypoint', ['different-entrypoint']),
                   ('RootFS', 'Layers', ['sha256:' + 'b' * 64]),
                   (None, 'Architecture', 'arm64')]
        for section, key, value in changes:
            with self.subTest(section=section, key=key):
                changed = json.loads(json.dumps(baseline))
                (changed[section] if section else changed)[key] = value
                with patch.object(recovery, 'image_content', return_value=changed):
                    self.assertNotIn(expected, recovery.compatible_image_identities('changed'))

    def test_valid_private_backup(self):
        self.assertEqual(1, recovery.verify(self.backup)['format'])

    def test_pack_unpack_preserves_private_verified_contents(self):
        with tempfile.TemporaryDirectory() as root:
            archive = Path(root) / 'backup.tar.gz'
            target = Path(root) / 'restored'
            recovery.pack(self.backup, archive)
            recovery.unpack(archive, target)
            self.assertEqual(1, recovery.verify(target)['format'])
            self.assertEqual(0o600, archive.stat().st_mode & 0o777)
            with self.assertRaisesRegex(ValueError, 'already exists'):
                recovery.unpack(archive, target)

    def test_unsafe_transport_archive_is_not_extracted(self):
        with tempfile.TemporaryDirectory() as root:
            archive = Path(root) / 'bad.tar.gz'
            with tarfile.open(archive, 'w:gz') as target:
                target.addfile(tarfile.TarInfo('../escape'))
            with self.assertRaisesRegex(ValueError, 'unsafe'):
                recovery.unpack(archive, Path(root) / 'restore')
            self.assertFalse((Path(root) / 'escape').exists())
            self.assertFalse((Path(root) / 'restore').exists())

    def test_tampered_dump_is_rejected(self):
        (self.backup / 'database.dump').write_bytes(b'corrupted')
        with self.assertRaisesRegex(ValueError, 'checksum mismatch'):
            recovery.verify(self.backup)

    def test_traversal_absolute_paths_and_links_are_rejected(self):
        for name, kind in [('../escape', tarfile.REGTYPE), ('/absolute', tarfile.REGTYPE),
                           ('public/link', tarfile.SYMTYPE), ('device', tarfile.CHRTYPE),
                           ('hardlink', tarfile.LNKTYPE)]:
            with self.subTest(name=name):
                self.archive(name, kind)
                with self.assertRaisesRegex(ValueError, 'Unsafe|regular'):
                    recovery.verify(self.backup)

    def test_unlisted_files_and_missing_checksums_are_rejected(self):
        (self.backup / 'extra').touch()
        with self.assertRaisesRegex(ValueError, 'Unexpected'):
            recovery.verify(self.backup)
        (self.backup / 'extra').unlink()
        (self.backup / 'SHA256SUMS').write_text('')
        with self.assertRaisesRegex(ValueError, 'incomplete'):
            recovery.verify(self.backup)

    def test_public_permissions_and_symlinks_are_rejected(self):
        path = self.backup / 'runtime.env'
        path.chmod(0o644)
        with self.assertRaisesRegex(ValueError, 'private'):
            recovery.verify(self.backup)
        path.unlink()
        path.symlink_to('/etc/passwd')
        with self.assertRaisesRegex(ValueError, 'regular'):
            recovery.verify(self.backup)

    def test_live_and_development_project_names_are_rejected_before_docker(self):
        with patch.object(recovery, 'run') as run:
            for name in ['tabletop-server', 'tabletop-release', 'tabletop-recovery-', '../escape']:
                with self.assertRaisesRegex(ValueError, 'NEW'):
                    recovery.restore(self.backup, name, 18081)
            run.assert_not_called()

    def test_existing_target_resources_are_never_overwritten(self):
        manifest = {'format': 1, 'application_image': 'fixture', 'image_identity': 'identity',
                    'postgres_image': 'postgres', 'mailpit_image': 'mailpit', 'proxy_image': 'proxy'}
        with patch.object(recovery, 'verify', return_value=manifest), \
                patch.object(recovery, 'compatible_image_identities', return_value={'identity'}), \
                patch.object(recovery, 'output', side_effect=['[]', '[]', '[]', 'existing-volume']), \
                patch.object(recovery, 'run') as run:
            with self.assertRaisesRegex(ValueError, 'already has resources'):
                recovery.restore(self.backup, 'tabletop-recovery-safety-test', 18081)
            run.assert_not_called()

    def test_changed_application_key_is_rejected_before_stopping_writers(self):
        config = {'services': {'web': {'image': 'fixture', 'environment': {'APP_KEY': 'new-key'}}}}
        deployed = [{'Config': {'Image': 'fixture', 'Env': ['APP_KEY=old-key']}}]
        with patch.object(recovery, 'output', side_effect=['container', json.dumps(deployed)]), \
                patch.object(recovery, 'run') as run:
            with self.assertRaisesRegex(ValueError, 'Private settings differ'):
                recovery.backup(['compose'], config, self.backup / 'destination',
                                'tabletop-server-fixture', self.backup / 'runtime.env')
            run.assert_not_called()

    def test_backup_cli_refuses_incomplete_deployment_before_docker(self):
        host = self.backup / 'host'
        marker = host / '.release/deployments/tabletop-server/incomplete.json'
        marker.parent.mkdir(parents=True)
        marker.write_text('{}')
        with patch.object(recovery, 'ROOT', host), \
                patch.dict(os.environ, {'SERVER_PROJECT': 'tabletop-server'}), \
                patch.object(sys, 'argv', ['recovery.py', 'backup']), \
                patch.object(recovery, 'run') as run:
            with self.assertRaisesRegex(ValueError, 'incomplete deployment'):
                recovery.main()
            run.assert_not_called()

    def test_different_image_content_is_rejected_before_creating_resources(self):
        with patch.object(recovery, 'verify', return_value={
            'application_image': 'fixture', 'image_identity': 'expected'
        }), patch.object(recovery, 'compatible_image_identities', return_value={'different'}), \
                patch.object(recovery, 'output') as output:
            with self.assertRaisesRegex(ValueError, 'differs'):
                recovery.restore(self.backup, 'tabletop-recovery-safety-test', 18081)
            output.assert_not_called()


if __name__ == '__main__':
    unittest.main()
