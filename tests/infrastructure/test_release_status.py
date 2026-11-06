"""Read-only deployment reports: current health, uncertain commands and recovery boundaries."""
import fcntl
import importlib.util
import inspect
import json
from pathlib import Path
import subprocess
import tempfile
from types import SimpleNamespace
import unittest
from unittest.mock import patch

ROOT = Path(__file__).resolve().parents[2]
spec = importlib.util.spec_from_file_location('release_status', ROOT / 'scripts/release/status.py')
s = importlib.util.module_from_spec(spec)
spec.loader.exec_module(s)
r = s.r
NEW = r.ECR + '@sha256:' + 'a' * 64
OLD = r.ECR + '@sha256:' + 'b' * 64
REVISION = 'c' * 40
DEPLOYMENT = 'release-123-attempt-1'
COMMAND = '11111111-1111-1111-1111-111111111111'
INSPECTION = '22222222-2222-2222-2222-222222222222'


class Server:
    def __init__(self, *args):
        self.image = NEW
        self.failure = None
        self.running = True
        self.calls = []

    def check(self, name):
        self.calls.append(name)
        if self.failure == name:
            raise ValueError('private APP_KEY=should-never-appear')

    def configuration(self):
        self.check('configuration')
        return {'services': {'web': {'image': self.image}}}

    def container(self, role):
        self.check('container-' + role)
        return {'Id': 'd' * 64, 'Config': {'Image': self.image, 'Env': ['APP_KEY=should-never-appear'],
                                         'Labels': {'org.opencontainers.image.revision': REVISION}},
                'State': {'Running': self.running, 'Health': {'Status': 'healthy'}}}

    def verify_processes(self, *args):
        self.check('application_processes')

    def verify_infrastructure(self, *args):
        self.check('infrastructure')

    def readiness(self):
        self.check('application_readiness')

    def https(self, *args):
        self.check('https')


class Client:
    def __init__(self, report):
        self.report = report
        self.account = s.p.ACCOUNT
        self.original_status = 'Success'
        self.inspection_status = 'Success'
        self.calls = []

    def aws(self, args):
        self.calls.append(args)
        if args[:2] == ['sts', 'get-caller-identity']:
            return {'Account': self.account}
        if args[:2] == ['ssm', 'send-command']:
            return {'Command': {'CommandId': INSPECTION}}
        command_id = args[args.index('--command-id') + 1]
        return {'CommandId': command_id, 'InstanceId': s.INSTANCE, 'DocumentName': 'AWS-RunShellScript',
                'Status': self.original_status if command_id == COMMAND else self.inspection_status,
                'ResponseCode': 0, 'StandardOutputContent': json.dumps(self.report),
                'StandardErrorContent': 'private email customer@example.test'}


class ReleaseStatus(unittest.TestCase):
    def setUp(self):
        self.temporary = tempfile.TemporaryDirectory()
        self.addCleanup(self.temporary.cleanup)
        self.root = Path(self.temporary.name)
        program = self.root / 'scripts/server/report.py'
        program.parent.mkdir(parents=True)
        program.write_bytes((ROOT / 'scripts/server/report.py').read_bytes())
        locks = self.root / '.release/locks'
        locks.mkdir(parents=True)
        self.lock = locks / 'tabletop-server.lock'
        self.lock.touch()
        directory = self.root / '.release/deployments/tabletop-server'
        directory.mkdir(parents=True)
        self.record_path = directory / (DEPLOYMENT + '.json')
        self.marker = directory / 'incomplete.json'
        self.backup = self.root / '.release/server-backups/20261106T155323Z-test'
        self.backup.mkdir(parents=True)
        self.record = {'format': 1, 'request': {'deployment_id': DEPLOYMENT, 'image': NEW, 'expected_current': OLD, 'revision': REVISION},
                       'status': 'succeeded', 'phase': 'complete', 'maintenance_started': True,
                       'migration_started': True, 'backup_directory': str(self.backup)}
        self.save()
        self.server = Server()
        self.api = SimpleNamespace(Server=lambda *args: self.server,
                                   recovery=SimpleNamespace(verify=lambda *args: {'application_image': OLD}))

    def save(self):
        self.record_path.write_text(json.dumps(self.record))
        self.record_path.chmod(0o600)

    def collect(self, verify=True):
        return r.collect(self.root, DEPLOYMENT, verify, self.api)

    def test_success_requires_live_health_and_backup_and_never_changes_server_files(self):
        before = {str(path): path.read_bytes() for path in self.root.rglob('*') if path.is_file()}
        report = self.collect()
        self.assertEqual(report['state'], 'verified')
        self.assertTrue(report['backup']['verified'])
        self.assertTrue(all(report['checks'].values()))
        self.assertEqual(before, {str(path): path.read_bytes() for path in self.root.rglob('*') if path.is_file()})
        self.assertNotIn('should-never-appear', json.dumps(report))

    def test_successful_journal_with_failed_https_or_stopped_containers_is_not_green(self):
        self.server.failure = 'https'
        self.assertEqual(self.collect()['state'], 'unhealthy')
        self.server.failure = None
        self.server.running = False
        self.assertEqual(self.collect()['state'], 'unhealthy')

    def test_busy_project_is_reported_without_probing_services(self):
        with self.lock.open('rb') as lock:
            fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
            self.assertEqual(self.collect()['state'], 'busy')
        self.assertEqual(self.server.calls, [])

    def test_marker_and_failed_maintenance_require_review_even_when_server_is_healthy(self):
        self.marker.write_text('private operator note')
        self.assertEqual(self.collect()['state'], 'recovery-required')
        self.marker.unlink()
        self.record.update(status='failed', phase='migrations', cleanup_succeeded=False)
        self.save()
        report = self.collect()
        self.assertEqual(report['state'], 'recovery-required')
        self.assertFalse(report['record']['cleanup_succeeded'])

    def test_refused_preflight_missing_record_and_interrupted_running_record_are_distinct(self):
        self.record.update(status='failed', phase='preflight', maintenance_started=False, migration_started=False)
        self.save()
        self.assertEqual(self.collect()['state'], 'refused')
        self.record.update(status='running')
        self.save()
        self.assertEqual(self.collect()['state'], 'review-required')
        self.record_path.unlink()
        self.assertEqual(self.collect()['state'], 'unknown')

    def test_inconsistent_completion_or_migration_flags_are_not_trusted(self):
        self.record['phase'] = 'preflight'
        self.save()
        self.assertEqual(self.collect()['state'], 'unknown')
        self.record.update(status='failed', maintenance_started=False, migration_started=True)
        self.save()
        self.assertEqual(self.collect()['state'], 'unknown')

    def test_replaced_release_and_invalid_backup_are_not_verified(self):
        self.server.image = OLD
        self.assertEqual(self.collect()['state'], 'superseded')
        self.server.image = NEW
        self.api.recovery.verify = lambda *args: {'application_image': NEW}
        report = self.collect()
        self.assertEqual(report['state'], 'review-required')
        self.assertFalse(report['backup']['verified'])

    def test_untrusted_record_fields_errors_and_paths_are_never_echoed(self):
        self.record.update(last_error='APP_KEY=secret', customer_email='private@example.test', backup_directory='/etc/private-secret')
        self.save()
        self.server.failure = 'https'
        report = self.collect()
        encoded = json.dumps(report)
        for value in ('APP_KEY', 'private@example', 'private-secret', 'should-never-appear'):
            self.assertNotIn(value, encoded)
        self.record['request']['image'] = 'private@example.test'
        self.save()
        self.assertEqual(self.collect()['state'], 'unknown')

    def test_symlink_journal_and_missing_api_with_marker_cannot_report_success(self):
        self.record_path.unlink()
        self.record_path.symlink_to('/etc/passwd')
        self.assertEqual(self.collect()['state'], 'unknown')
        self.marker.write_text('{}')
        self.assertEqual(r.collect(self.root, DEPLOYMENT)['state'], 'recovery-required')

    def test_local_status_requires_same_account_and_saves_only_redacted_evidence(self):
        client = Client(self.collect())
        with patch.object(s, 'ROOT', self.root):
            result = s.inspect(client, DEPLOYMENT, COMMAND, verify_backup=True)
        self.assertEqual(result['state'], 'verified')
        self.assertTrue(Path(result['summary_file']).is_file())
        self.assertNotIn('customer@example.test', Path(result['summary_file']).read_text())
        self.assertEqual(Path(result['summary_file']).stat().st_mode & 0o777, 0o600)
        client.account = '000000000000'
        with self.assertRaises(s.p.ReleaseError):
            s.inspect(client, DEPLOYMENT)

    def test_ssm_success_is_insufficient_without_a_live_deployment_record(self):
        self.record_path.unlink()
        client = Client(self.collect())
        with patch.object(s, 'ROOT', self.root):
            result = s.inspect(client, DEPLOYMENT, COMMAND)
        self.assertEqual(result['original_command']['status'], 'Success')
        self.assertEqual(result['state'], 'unknown')

    def test_timeout_and_resume_keep_the_same_inspection_and_never_resubmit_deployment(self):
        client = Client(self.collect())
        client.inspection_status = 'InProgress'
        with patch.object(s, 'ROOT', self.root):
            pending = s.inspect(client, DEPLOYMENT, COMMAND, wait_seconds=0)
            self.assertEqual(pending['state'], 'inspection-pending')
            client.inspection_status = 'Success'
            final = s.inspect(client, DEPLOYMENT, COMMAND, inspection_id=INSPECTION)
        self.assertEqual(final['state'], 'verified')
        submits = [args for args in client.calls if args[:2] == ['ssm', 'send-command']]
        self.assertEqual(len(submits), 1)
        payload = json.loads(submits[0][-1])
        self.assertEqual(payload['InstanceIds'], [s.INSTANCE])

    def test_failed_transport_or_unverified_backup_is_not_claimed_as_success(self):
        client = Client(self.collect(verify=False))
        with patch.object(s, 'ROOT', self.root):
            result = s.inspect(client, DEPLOYMENT, COMMAND, verify_backup=True)
            self.assertEqual(result['state'], 'review-required')
            client.original_status = 'Failed'
            result = s.inspect(client, DEPLOYMENT, COMMAND)
            self.assertEqual(result['state'], 'review-required')
            client.inspection_status = 'Failed'
            result = s.inspect(client, DEPLOYMENT, COMMAND)
            self.assertEqual(result['state'], 'inspection-failed')

    def test_invalid_ids_cannot_enter_an_ssm_command(self):
        with self.assertRaises(s.p.ReleaseError):
            s.inspect(Client({}), '../escape')
        with self.assertRaises(s.p.ReleaseError):
            s.inspect(Client({}), DEPLOYMENT, 'not-a-command')

    def test_report_identity_cannot_be_confused_with_another_deployment(self):
        client = Client(self.collect())
        client.report['deployment_id'] = 'another-release'
        with patch.object(s, 'ROOT', self.root):
            with self.assertRaises(s.p.ReleaseError):
                s.inspect(client, DEPLOYMENT, COMMAND)

    def test_initial_ssm_propagation_lag_rechecks_the_same_inspection(self):
        client = Client(self.collect())
        original_invocation = s.invocation
        attempts = []

        def delayed(client, command_id):
            if command_id == INSPECTION:
                attempts.append(command_id)
                if len(attempts) == 1:
                    raise s.p.ReleaseError('Command failed: aws (InvocationDoesNotExist).')
            return original_invocation(client, command_id)

        with patch.object(s, 'ROOT', self.root), patch.object(s, 'invocation', side_effect=delayed), patch.object(s.time, 'sleep'):
            result = s.inspect(client, DEPLOYMENT, COMMAND)
        self.assertEqual(result['state'], 'verified')
        self.assertEqual(len(attempts), 2)
        self.assertEqual(sum(args[:2] == ['ssm', 'send-command'] for args in client.calls), 1)

    def test_inspection_shell_is_bounded_and_contains_no_service_mutation(self):
        request = s.inspection_request(DEPLOYMENT, True)
        command = request['Parameters']['commands'][0]
        self.assertLess(len(command.encode()), 24_000)
        subprocess.run(['bash', '-n'], input=command, text=True, check=True)
        self.assertEqual(request['DocumentName'], 'AWS-RunShellScript')

    def test_actual_compressed_inspection_runs_against_a_disposable_host_adapter(self):
        adapter = 'NEW=' + repr(NEW) + '\nREVISION=' + repr(REVISION) + '\n' + inspect.getsource(Server)
        adapter += '\nfrom types import SimpleNamespace\nrecovery=SimpleNamespace(verify=lambda *args: {"application_image":' + repr(OLD) + '})\n'
        (self.root / 'scripts/server/deploy.py').write_text(adapter)
        request = s.inspection_request(DEPLOYMENT, True)
        command = request['Parameters']['commands'][0].replace("Path('/opt/tabletop-supply')", 'Path(' + repr(str(self.root)) + ')')
        result = subprocess.run(['bash', '-c', command], capture_output=True, text=True, check=True)
        report = json.loads(result.stdout)
        self.assertEqual(report['state'], 'verified')
        self.assertTrue(report['backup']['verified'])
        self.assertNotIn('should-never-appear', result.stdout)


if __name__ == '__main__':
    unittest.main()
