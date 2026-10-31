"""Offline IAM scope, OIDC consistency and credential-handling regression tests."""
import base64
from contextlib import redirect_stdout
import importlib.util
import io
import json
from pathlib import Path
import re
import subprocess
import unittest
from unittest.mock import patch

ROOT = Path(__file__).resolve().parents[2]
spec = importlib.util.spec_from_file_location('aws_identity', ROOT / 'scripts/ci/aws-identity.py')
identity = importlib.util.module_from_spec(spec)
spec.loader.exec_module(identity)


def document(name):
    return json.loads((ROOT / 'docs/aws' / name).read_text())


def token(overrides=None):
    claims = {'iss': 'https://token.actions.githubusercontent.com', 'aud': 'sts.amazonaws.com',
              'sub': identity.SUBJECT, 'repository': identity.REPOSITORY, 'repository_id': '1417564888',
              'repository_owner_id': '146425661', 'ref': 'refs/heads/main', 'event_name': 'workflow_dispatch',
              'private-extra-claim': 'DO-NOT-LOG'}
    claims.update(overrides or {})
    encoded = base64.urlsafe_b64encode(json.dumps(claims).encode()).decode().rstrip('=')
    return 'diagnostic.' + encoded + '.signature'


class AwsIdentityTest(unittest.TestCase):
    def setUp(self):
        self.environment = {'GITHUB_REPOSITORY': identity.REPOSITORY, 'GITHUB_REF': 'refs/heads/main',
                            'GITHUB_EVENT_NAME': 'workflow_dispatch', 'VERIFY_AWS_ROLES': 'false', 'GITHUB_RUN_ID': '123'}

    def test_trust_matches_the_actual_immutable_identity_without_wildcards(self):
        statements = document('github-oidc-trust.json')['Statement']
        self.assertEqual(1, len(statements))
        policy = statements[0]
        self.assertEqual('sts:AssumeRoleWithWebIdentity', policy['Action'])
        self.assertEqual({'Federated': 'arn:aws:iam::988038089335:oidc-provider/token.actions.githubusercontent.com'}, policy['Principal'])
        self.assertEqual({'StringEquals': {'token.actions.githubusercontent.com:aud': 'sts.amazonaws.com',
                                         'token.actions.githubusercontent.com:sub': identity.SUBJECT}}, policy['Condition'])
        self.assertNotIn('*', json.dumps(policy))

    def test_non_main_pr_or_other_repository_context_is_rejected(self):
        identity.workflow_context(self.environment)
        for key, value in [('GITHUB_REF', 'refs/heads/feature'), ('GITHUB_EVENT_NAME', 'pull_request'),
                           ('GITHUB_REPOSITORY', 'attacker/tabletop-supply'), ('VERIFY_AWS_ROLES', 'yes')]:
            with self.subTest(key=key), self.assertRaises(identity.IdentityError):
                identity.workflow_context({**self.environment, key: value})

    def test_claim_mismatches_fail_and_unneeded_token_claims_are_not_returned(self):
        safe = identity.claims(token())
        self.assertNotIn('private-extra-claim', safe)
        for key, value in [('sub', 'repo:Cherygo/tabletop-supply:ref:refs/heads/main'),
                           ('aud', 'another-audience'), ('repository_id', '999'), ('repository_owner_id', '999'),
                           ('ref', 'refs/heads/feature'), ('event_name', 'pull_request')]:
            with self.subTest(key=key), self.assertRaises(identity.IdentityError):
                identity.claims(token({key: value}))

    def test_deployer_can_send_only_the_named_document_to_the_one_instance(self):
        statements = document('github-deployer-ssm.json')['Statement']
        send = next(item for item in statements if item['Action'] == 'ssm:SendCommand')
        self.assertEqual({'arn:aws:ssm:eu-north-1:988038089335:document/TabletopSupply-Deploy',
                          'arn:aws:ec2:eu-north-1:988038089335:instance/i-0cbc6b61ba83481fc'}, set(send['Resource']))
        actions = set()
        for statement in statements:
            self.assertEqual({'StringEquals': {'aws:RequestedRegion': 'eu-north-1'}}, statement['Condition'])
            actions.update(statement['Action'] if isinstance(statement['Action'], list) else [statement['Action']])
        self.assertEqual({'ssm:SendCommand', 'ssm:DescribeDocument', 'ssm:GetDocument', 'ssm:GetCommandInvocation'}, actions)
        wildcard = [item['Action'] for item in statements if item['Resource'] == '*']
        self.assertEqual(['ssm:GetCommandInvocation'], wildcard)

    def test_publisher_repository_writes_never_gain_admin_or_delete_permissions(self):
        statements = document('publisher-ecr.json')['Statement']
        token_policy = next(item for item in statements if item['Action'] == 'ecr:GetAuthorizationToken')
        self.assertEqual('*', token_policy['Resource'])
        repository = next(item for item in statements if isinstance(item['Action'], list))
        self.assertEqual('arn:aws:ecr:eu-north-1:988038089335:repository/tabletop-supply', repository['Resource'])
        self.assertTrue(all(action.startswith('ecr:') and '*' not in action and 'Delete' not in action for action in repository['Action']))

    def test_ssm_parameters_reject_tags_other_accounts_and_shell_fragments(self):
        params = document('deploy-document.json')['parameters']
        good = {'Image': '988038089335.dkr.ecr.eu-north-1.amazonaws.com/tabletop-supply@sha256:' + 'a' * 64,
                'ExpectedCurrent': '988038089335.dkr.ecr.eu-north-1.amazonaws.com/tabletop-supply@sha256:' + 'b' * 64,
                'Revision': 'c' * 40, 'DeploymentId': 'release-123-attempt-1'}
        for name, param in params.items():
            self.assertEqual('ENV_VAR', param['interpolationType'])
            self.assertIsNotNone(re.fullmatch(param['allowedPattern'], good[name]))
            for bad in [good[name] + '; touch /tmp/unsafe', '$(id)', '../escape', '*', good[name] + '\n']:
                self.assertIsNone(re.fullmatch(param['allowedPattern'], bad))
        for value in [good['Image'].replace('988038089335', '111111111111'),
                      '988038089335.dkr.ecr.eu-north-1.amazonaws.com/tabletop-supply:latest']:
            self.assertIsNone(re.fullmatch(params['Image']['allowedPattern'], value))
        command = '\n'.join(document('deploy-document.json')['mainSteps'][0]['inputs']['runCommand'])
        self.assertNotIn('{{', command)
        self.assertNotIn('eval', command)
        self.assertIn('exec /usr/local/sbin/tabletop-supply-deploy', command)
        subprocess.run(['sh', '-n'], input=command, text=True, check=True)

    def test_claims_only_mode_never_calls_aws_or_logs_the_token(self):
        stream = io.StringIO()
        with patch.dict(identity.os.environ, self.environment, clear=True), \
                patch.object(identity, 'token_request', return_value=token()), \
                patch.object(identity, 'verify_roles') as verify, redirect_stdout(stream):
            identity.main()
        verify.assert_not_called()
        self.assertNotIn(token(), stream.getvalue())
        self.assertNotIn('DO-NOT-LOG', stream.getvalue())
        self.assertFalse(json.loads(stream.getvalue())['deployment_performed'])

    def test_role_verification_calls_only_sts_and_scoped_reads_and_removes_token_file(self):
        calls = []
        files = []

        def aws(args, environment):
            calls.append((args, environment))
            if args[:2] == ['sts', 'assume-role-with-web-identity']:
                path = Path(args[args.index('--web-identity-token') + 1][len('file://'):])
                self.assertEqual(token(), path.read_text())
                self.assertEqual(0o600, path.stat().st_mode & 0o777)
                files.append(path)
                return {'Credentials': {'AccessKeyId': 'temporary-id', 'SecretAccessKey': 'temporary-secret', 'SessionToken': 'temporary-session'}}
            role = identity.ROLES['publisher'] if len(calls) < 4 else identity.ROLES['deployer']
            if args[:2] == ['sts', 'get-caller-identity']:
                return {'Account': identity.ACCOUNT, 'Arn': 'arn:aws:sts::' + identity.ACCOUNT + ':assumed-role/' + role + '/test'}
            if args[:2] == ['ecr', 'describe-repositories']:
                return {'repositories': [{'repositoryArn': 'arn:aws:ecr:eu-north-1:988038089335:repository/tabletop-supply'}]}
            if args[:2] == ['ssm', 'describe-document']:
                return {'Document': {'Owner': identity.ACCOUNT, 'DocumentVersion': '1', 'Status': 'Active'}}
            if args[:2] == ['ssm', 'get-document']:
                return {'Content': json.dumps(document('deploy-document.json'))}
            self.fail('Unexpected AWS action')

        with patch.object(identity, 'aws', side_effect=aws):
            result = identity.verify_roles(token(), {**self.environment, 'AWS_PROFILE': 'human-admin', 'ACTIONS_ID_TOKEN_REQUEST_TOKEN': 'private-request'})
        self.assertEqual(list(identity.ROLES.values()), result)
        self.assertTrue(all(not path.exists() for path in files))
        self.assertTrue(all('AWS_PROFILE' not in env and 'ACTIONS_ID_TOKEN_REQUEST_TOKEN' not in env for _, env in calls))

    def test_failed_assumption_removes_token_file_and_raw_errors_are_not_forwarded(self):
        paths = []

        def failed(args, environment):
            paths.append(Path(args[args.index('--web-identity-token') + 1][len('file://'):]))
            raise identity.IdentityError('Read-only AWS verification failed: AccessDenied')

        with patch.object(identity, 'aws', side_effect=failed):
            with self.assertRaises(identity.IdentityError):
                identity.verify_roles(token(), self.environment)
        self.assertTrue(all(not path.exists() for path in paths))
        response = subprocess.CompletedProcess(['aws'], 1, '', 'An error occurred (AccessDenied) PRIVATE TOKEN')
        with patch.object(identity.subprocess, 'run', return_value=response):
            with self.assertRaisesRegex(identity.IdentityError, 'AccessDenied') as error:
                identity.aws(['sts', 'get-caller-identity'], {})
        self.assertNotIn('PRIVATE', str(error.exception))

    def test_role_identity_or_document_changes_fail_read_only_verification(self):
        credentials = {'Credentials': {'AccessKeyId': 'temporary-id', 'SecretAccessKey': 'temporary-secret', 'SessionToken': 'temporary-session'}}
        publisher = {'Account': identity.ACCOUNT, 'Arn': 'arn:aws:sts::988038089335:assumed-role/TabletopSupplyGitHubPublisher/test'}
        deployer = {'Account': identity.ACCOUNT, 'Arn': 'arn:aws:sts::988038089335:assumed-role/TabletopSupplyGitHubDeployer/test'}
        repository = {'repositories': [{'repositoryArn': 'arn:aws:ecr:eu-north-1:988038089335:repository/tabletop-supply'}]}
        with patch.object(identity, 'aws', side_effect=[credentials, {**publisher, 'Account': '111111111111'}]):
            with self.assertRaisesRegex(identity.IdentityError, 'identity differs'):
                identity.verify_roles(token(), self.environment)
        description = {'Document': {'Owner': identity.ACCOUNT, 'DocumentVersion': '1', 'Status': 'Active'}}
        responses = [credentials, publisher, repository, credentials, deployer, description, {'Content': '{}'}]
        with patch.object(identity, 'aws', side_effect=responses):
            with self.assertRaisesRegex(identity.IdentityError, 'differs from the reviewed'):
                identity.verify_roles(token(), self.environment)


if __name__ == '__main__':
    unittest.main()
