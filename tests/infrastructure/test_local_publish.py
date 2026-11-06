"""Provenance, archive and registry publication tests; no AWS writes."""
import importlib.util
import json
from pathlib import Path
import tempfile
import unittest
from unittest.mock import patch
import zipfile

ROOT = Path(__file__).resolve().parents[2]
spec = importlib.util.spec_from_file_location('publish', ROOT / 'scripts/release/publish.py')
p = importlib.util.module_from_spec(spec)
spec.loader.exec_module(p)
REVISION = 'a' * 40
CONFIG = 'sha256:' + 'b' * 64
MANIFEST = 'sha256:' + 'c' * 64


def run():
    return {'id': 123, 'repository': {'id': p.REPO_ID}, 'head_repository': {'id': p.REPO_ID},
            'path': '.github/workflows/ci.yml', 'event': 'push', 'head_branch': 'main',
            'status': 'completed', 'conclusion': 'success', 'head_sha': REVISION, 'run_attempt': 1}


class Selection(p.Publisher):
    def __init__(self):
        super().__init__('tabletop-supply-publisher')
        self.run = run()
        self.jobs = [{'name': name, 'status': 'completed', 'conclusion': 'success'} for name in ('backend', 'frontend', 'release')]
        self.artifacts = [{'id': 99, 'name': f'release-image-{REVISION}-123-1', 'expired': False,
                           'digest': CONFIG, 'size_in_bytes': 100}]
        self.comparison = 'ahead'

    def gh(self, path):
        return self.run if path.startswith('actions/runs') else {'status': self.comparison}

    def pages(self, path, key):
        return self.jobs if key == 'jobs' else self.artifacts


class Registry(p.Publisher):
    def __init__(self, directory):
        super().__init__('tabletop-supply-publisher')
        self.directory = directory
        self.receipt = {'run_id': 123, 'attempt': 1, 'revision': REVISION, 'run_url': 'url',
                        'artifact_id': 99, 'artifact_digest': CONFIG, 'image_config_digest': CONFIG,
                        'image_tag': 'tabletop-supply:' + REVISION, 'status': 'prepared', 'deployment_performed': False}
        self.calls = []
        self.remote = [None, (MANIFEST, CONFIG)]
        self.account = p.ACCOUNT
        self.mutable = False
        self.fail_push = False
        self.auth_paths = []

    def prepare(self, run_id):
        return self.receipt, 'verified-engine-id', self.directory

    def select(self, run_id):
        return {key: self.receipt[key] for key in ('run_id', 'attempt', 'revision', 'run_url', 'artifact_id', 'artifact_digest')}

    def aws(self, args, raw=False):
        self.calls.append(args)
        if args[:2] == ['sts', 'get-caller-identity']:
            return {'Account': self.account, 'Arn': 'arn:aws:sts::' + self.account + ':assumed-role/TabbleSupplyPublisher/session'}
        if args[:2] == ['ecr', 'describe-repositories']:
            return {'repositories': [{'repositoryArn': f'arn:aws:ecr:{p.REGION}:{p.ACCOUNT}:repository/tabletop-supply',
                                     'imageTagMutability': 'MUTABLE' if self.mutable else 'IMMUTABLE'}]}
        if args[:2] == ['ecr', 'get-login-password']:
            return b'PRIVATE-REGISTRY-TOKEN'
        raise AssertionError('Unexpected AWS action')

    def registry(self, revision):
        return self.remote.pop(0)

    def docker(self, args, auth=None, **kwargs):
        self.calls.append(args)
        if auth:
            self.auth_paths.append(Path(auth))
        if args[0] == 'login':
            self.assert_token = kwargs['stdin']
            (Path(auth) / 'config.json').write_text('PRIVATE-REGISTRY-TOKEN')
        if args[0] == 'push' and self.fail_push:
            raise p.ReleaseError('Injected push failure')
        return b''


class LocalPublicationTest(unittest.TestCase):
    def setUp(self):
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.root = Path(self.temp.name)

    def test_only_green_main_push_runs_from_the_real_repository_are_accepted(self):
        p.validate_run(run(), 123)
        for key, value in [('event', 'pull_request'), ('head_branch', 'feature'), ('conclusion', 'failure'),
                           ('status', 'in_progress'), ('path', '.github/workflows/other.yml'),
                           ('head_repository', {'id': 9})]:
            with self.subTest(key=key), self.assertRaises(p.ReleaseError):
                p.validate_run({**run(), key: value}, 123)

    def test_required_runtime_job_main_history_and_live_artifact_are_mandatory(self):
        self.assertEqual(REVISION, Selection().select(123)['revision'])
        for change in ('skipped-job', 'expired', 'no-digest', 'not-on-main', 'duplicate'):
            selection = Selection()
            if change == 'skipped-job': selection.jobs[-1]['conclusion'] = 'skipped'
            if change == 'expired': selection.artifacts[0]['expired'] = True
            if change == 'no-digest': selection.artifacts[0]['digest'] = None
            if change == 'not-on-main': selection.comparison = 'diverged'
            if change == 'duplicate': selection.artifacts *= 2
            with self.subTest(change=change), self.assertRaises(p.ReleaseError):
                selection.select(123)

    def test_zip_rejects_extra_paths_and_symlinks_and_extracts_only_expected_files(self):
        for bad in ('../escape', 'image.json'):
            archive = self.root / 'bad.zip'
            with zipfile.ZipFile(archive, 'w') as target:
                info = zipfile.ZipInfo(bad)
                info.external_attr = 0o120777 << 16
                target.writestr(info, 'target')
                target.writestr('image.tar.gz', 'fixture')
                target.writestr('SHA256SUMS', 'fixture')
            with self.assertRaises(p.ReleaseError):
                p.unpack(archive, self.root)
        good = self.root / 'good.zip'
        with zipfile.ZipFile(good, 'w') as target:
            for name in p.FILES: target.writestr(name, 'fixture')
        destination = self.root / 'extracted'
        destination.mkdir()
        p.unpack(good, destination)
        self.assertEqual(p.FILES, {item.name for item in destination.iterdir()})

    def test_cached_archive_tampering_fails_before_loading_docker(self):
        selection = Selection()
        cache = self.root / '.release/publish/99'
        cache.mkdir(parents=True, mode=0o700)
        (cache / 'artifact.zip').write_bytes(b'tampered')
        with patch.object(p, 'ROOT', self.root), patch.object(selection, 'local_docker'), patch.object(selection, 'command') as command:
            with self.assertRaisesRegex(p.ReleaseError, 'corrupt'):
                selection.prepare(123)
        command.assert_not_called()

    def test_metadata_is_bound_to_selected_ci_commit_event_platform_and_tag(self):
        selection = Selection().select(123)
        metadata = {'source_commit': REVISION, 'revision': REVISION, 'image_tag': 'tabletop-supply:' + REVISION,
                    'event': 'push', 'run_url': selection['run_url'], 'platform': 'linux/amd64', 'image_config_digest': CONFIG}
        for key, value in [('source_commit', 'd' * 40), ('event', 'pull_request'), ('image_tag', 'other:tag'),
                           ('platform', 'linux/arm64'), ('run_url', 'different')]:
            (self.root / 'image.json').write_text(json.dumps({**metadata, key: value}))
            with self.subTest(key=key), self.assertRaises(p.ReleaseError):
                p.validate_metadata(self.root, selection)

    def test_publish_pins_engine_id_checks_registry_and_erases_auth(self):
        publisher = Registry(self.root)
        result = publisher.publish(123)
        self.assertTrue(result['new_push'])
        self.assertEqual(p.ECR + '@' + MANIFEST, result['release_image'])
        self.assertIn(['tag', 'verified-engine-id', p.ECR + ':' + REVISION], publisher.calls)
        self.assertTrue(all(not path.exists() for path in publisher.auth_paths))
        self.assertNotIn('PRIVATE', (self.root / 'published.json').read_text())

    def test_wrong_account_mutable_repository_and_conflicting_tag_fail_before_login(self):
        for change in ('account', 'mutable', 'conflict'):
            publisher = Registry(self.root)
            if change == 'account': publisher.account = '111111111111'
            if change == 'mutable': publisher.mutable = True
            if change == 'conflict': publisher.remote = [(MANIFEST, 'sha256:' + 'd' * 64)]
            with self.subTest(change=change), self.assertRaises(p.ReleaseError):
                publisher.publish(123)
            self.assertNotIn(['ecr', 'get-login-password'], publisher.calls)

    def test_existing_matching_tag_is_a_verified_no_op(self):
        publisher = Registry(self.root)
        publisher.remote = [(MANIFEST, CONFIG)]
        self.assertFalse(publisher.publish(123)['new_push'])
        self.assertNotIn(['ecr', 'get-login-password'], publisher.calls)
        self.assertFalse(publisher.auth_paths)

    def test_failed_push_removes_auth_but_retains_uncertain_publication_record(self):
        publisher = Registry(self.root)
        publisher.fail_push = True
        with self.assertRaises(p.ReleaseError): publisher.publish(123)
        self.assertTrue(all(not path.exists() for path in publisher.auth_paths))
        self.assertEqual('publishing', json.loads((self.root / 'published.json').read_text())['status'])

    def test_registry_lookup_distinguishes_absence_errors_and_manifest_indexes(self):
        publisher = p.Publisher('tabletop-supply-publisher')
        missing = {'images': [], 'failures': [{'failureCode': 'ImageNotFound'}]}
        with patch.object(publisher, 'aws', return_value=missing):
            self.assertIsNone(publisher.registry(REVISION))
        for response in [{'images': [], 'failures': [{'failureCode': 'OtherFailure'}]},
                         {'images': [{'imageId': {'imageDigest': MANIFEST},
                                      'imageManifest': json.dumps({'schemaVersion': 2, 'manifests': []})}], 'failures': []}]:
            with patch.object(publisher, 'aws', return_value=response), self.assertRaises(p.ReleaseError):
                publisher.registry(REVISION)
        response = {'images': [{'imageId': {'imageDigest': MANIFEST},
                                'imageManifest': json.dumps({'schemaVersion': 2, 'config': {'digest': CONFIG}})}], 'failures': []}
        with patch.object(publisher, 'aws', return_value=response):
            self.assertEqual((MANIFEST, CONFIG), publisher.registry(REVISION))

    def test_ambient_aws_credentials_and_endpoints_are_not_used(self):
        with patch.dict(p.os.environ, {'AWS_ACCESS_KEY_ID': 'wrong', 'AWS_SECRET_ACCESS_KEY': 'wrong',
                                       'AWS_PROFILE': 'admin', 'AWS_ENDPOINT_URL': 'http://untrusted'}):
            publisher = p.Publisher('tabletop-supply-publisher')
        self.assertFalse({'AWS_ACCESS_KEY_ID', 'AWS_SECRET_ACCESS_KEY', 'AWS_PROFILE', 'AWS_ENDPOINT_URL'} & publisher.environment.keys())
        self.assertEqual('true', publisher.environment['AWS_EC2_METADATA_DISABLED'])


if __name__ == '__main__':
    unittest.main()
