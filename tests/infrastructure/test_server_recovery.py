"""Offline safety checks; real PostgreSQL round-trip is exercised in release CI."""
import hashlib
import importlib.util
import io
import json
from pathlib import Path
import tarfile
import tempfile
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
                patch.object(recovery, 'image_identity', return_value='identity'), \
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

    def test_different_image_content_is_rejected_before_creating_resources(self):
        with patch.object(recovery, 'verify', return_value={
            'application_image': 'fixture', 'image_identity': 'expected'
        }), patch.object(recovery, 'image_identity', return_value='different'), \
                patch.object(recovery, 'output') as output:
            with self.assertRaisesRegex(ValueError, 'differs'):
                recovery.restore(self.backup, 'tabletop-recovery-safety-test', 18081)
            output.assert_not_called()


if __name__ == '__main__':
    unittest.main()
