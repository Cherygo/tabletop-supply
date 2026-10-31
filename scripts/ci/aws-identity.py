#!/usr/bin/env python3
"""Manual main-only OIDC inspection and optional read-only AWS role verification."""
import base64
import json
import os
from pathlib import Path
import re
import subprocess
import sys
import tempfile
import urllib.parse
import urllib.request

ROOT = Path(__file__).resolve().parents[2]
ACCOUNT = '988038089335'
REGION = 'eu-north-1'
REPOSITORY = 'Cherygo/tabletop-supply'
SUBJECT = 'repo:Cherygo@146425661/tabletop-supply@1417564888:ref:refs/heads/main'
ROLES = {'publisher': 'TabletopSupplyGitHubPublisher', 'deployer': 'TabletopSupplyGitHubDeployer'}


class IdentityError(ValueError):
    """A fixed, safe diagnostic that contains no token/credential material."""


def require(condition, message):
    if not condition:
        raise IdentityError(message)


def workflow_context(environment):
    require(environment.get('GITHUB_REPOSITORY') == REPOSITORY and
            environment.get('GITHUB_REF') == 'refs/heads/main' and
            environment.get('GITHUB_EVENT_NAME') == 'workflow_dispatch',
            'Identity checks require a manual run of this repository on main.')
    require(environment.get('VERIFY_AWS_ROLES') in ('true', 'false'), 'Select an explicit identity-check mode.')


def claims(token):
    # This decoding is for diagnostics/consistency, not signature verification.
    # AWS STS validates the actual signed token when role verification is enabled.
    parts = token.split('.')
    require(len(parts) == 3, 'Malformed OIDC response.')
    payload = json.loads(base64.urlsafe_b64decode(parts[1] + '=' * (-len(parts[1]) % 4)))
    expected = {'iss': 'https://token.actions.githubusercontent.com', 'aud': 'sts.amazonaws.com',
                'sub': SUBJECT, 'repository': REPOSITORY, 'repository_id': '1417564888',
                'repository_owner_id': '146425661', 'ref': 'refs/heads/main', 'event_name': 'workflow_dispatch'}
    require(all(payload.get(key) == value for key, value in expected.items()),
            'OIDC claims differ from the reviewed main-branch identity; do not broaden trust.')
    return expected


def token_request(environment):
    url = urllib.parse.urlsplit(environment['ACTIONS_ID_TOKEN_REQUEST_URL'])
    require(url.scheme == 'https' and url.hostname and url.hostname.endswith('.actions.githubusercontent.com'),
            'Unexpected OIDC request endpoint.')
    query = urllib.parse.parse_qs(url.query)
    query['audience'] = ['sts.amazonaws.com']
    endpoint = urllib.parse.urlunsplit(url._replace(query=urllib.parse.urlencode(query, doseq=True)))
    request = urllib.request.Request(endpoint, headers={'Authorization': 'Bearer ' + environment['ACTIONS_ID_TOKEN_REQUEST_TOKEN']})
    with urllib.request.urlopen(request, timeout=20) as response:
        return json.load(response)['value']


def aws(args, environment):
    result = subprocess.run(['aws', '--region', REGION, '--output', 'json', *args], env=environment,
                            stdin=subprocess.DEVNULL, capture_output=True, text=True, timeout=45)
    if result.returncode:
        error = re.search(r'An error occurred \(([A-Za-z0-9]+)\)', result.stderr)
        code = error[1] if error else 'AWSCommandFailed'
        # Never forward raw CLI errors, tokens or credentials to workflow output.
        raise IdentityError('Read-only AWS verification failed: ' + code)
    return json.loads(result.stdout)


def verify_roles(token, environment):
    run_id = environment.get('GITHUB_RUN_ID', '')
    require(re.fullmatch(r'[0-9]{1,20}', run_id), 'Unexpected workflow run ID.')
    clean = {key: value for key, value in environment.items() if not key.startswith(('AWS_', 'ACTIONS_ID_TOKEN_'))}
    clean.update(AWS_CONFIG_FILE='/dev/null', AWS_SHARED_CREDENTIALS_FILE='/dev/null', AWS_EC2_METADATA_DISABLED='true', AWS_PAGER='')
    verified = []
    # The file is private, short-lived and deleted even if role assumption fails.
    with tempfile.TemporaryDirectory(prefix='tabletop-oidc-') as temporary:
        path = Path(temporary) / 'token.jwt'
        with open(path, 'x', opener=lambda p, flags: os.open(p, flags, 0o600)) as target:
            target.write(token)
        for kind, role in ROLES.items():
            assumed = aws(['sts', 'assume-role-with-web-identity', '--no-sign-request',
                           '--role-arn', 'arn:aws:iam::' + ACCOUNT + ':role/' + role,
                           '--role-session-name', 'gh-identity-' + run_id, '--duration-seconds', '900',
                           '--web-identity-token', 'file://' + str(path)], clean)
            credentials = assumed['Credentials']
            session = {**clean, 'AWS_ACCESS_KEY_ID': credentials['AccessKeyId'],
                       'AWS_SECRET_ACCESS_KEY': credentials['SecretAccessKey'], 'AWS_SESSION_TOKEN': credentials['SessionToken']}
            identity = aws(['sts', 'get-caller-identity'], session)
            require(identity['Account'] == ACCOUNT and identity['Arn'].startswith('arn:aws:sts::' + ACCOUNT + ':assumed-role/' + role + '/'),
                    'Assumed AWS identity differs from the prepared role.')
            if kind == 'publisher':
                response = aws(['ecr', 'describe-repositories', '--repository-names', 'tabletop-supply'], session)
                require([item['repositoryArn'] for item in response['repositories']] ==
                        ['arn:aws:ecr:' + REGION + ':' + ACCOUNT + ':repository/tabletop-supply'], 'Unexpected ECR repository.')
            else:
                description = aws(['ssm', 'describe-document', '--name', 'TabletopSupply-Deploy', '--document-version', '1'], session)['Document']
                require(description['Owner'] == ACCOUNT and description['DocumentVersion'] == '1' and description['Status'] == 'Active',
                        'Unexpected deployment document owner/version/status.')
                document = aws(['ssm', 'get-document', '--name', 'TabletopSupply-Deploy', '--document-version', '1', '--document-format', 'JSON'], session)
                require(json.loads(document['Content']) == json.loads((ROOT / 'docs/aws/deploy-document.json').read_text()),
                        'AWS document version 1 differs from the reviewed operation.')
            verified.append(role)
    return verified


def main():
    workflow_context(os.environ)
    token = token_request(os.environ)
    summary = {'claims': claims(token), 'signature_validation': 'not performed by diagnostic decoding',
               'aws_roles_verified': [], 'deployment_performed': False}
    if os.environ['VERIFY_AWS_ROLES'] == 'true':
        summary['aws_roles_verified'] = verify_roles(token, os.environ)
        summary['signature_validation'] = 'AWS STS accepted the signed token'
    print(json.dumps(summary, indent=2))
    if path := os.environ.get('GITHUB_STEP_SUMMARY'):
        with open(path, 'a') as target:
            target.write('### AWS identity check\n\nReviewed immutable main-branch claims matched.\n\n')
            target.write('AWS roles verified: ' + (', '.join(summary['aws_roles_verified']) or 'not requested') + '.\n\n')
            target.write('No image was published and no server command was sent.\n')


if __name__ == '__main__':
    try:
        main()
    except IdentityError as error:
        print(str(error) + ' No deployment was performed.', file=sys.stderr)
        sys.exit(1)
    except Exception:
        # Request errors can include URLs; subprocess errors can include outputs.
        # Keep the failure useful without ever dumping the raw token/credentials.
        print('Identity check failed. Review the selected mode, exact trust and AWS organization restrictions; no deployment was performed.', file=sys.stderr)
        sys.exit(1)
