#!/usr/bin/env python3
"""Prepare/publish a green main CI image locally, using the existing human publisher role."""
import argparse
import fcntl
import hashlib
import json
import os
from pathlib import Path
import re
import signal
import shutil
import stat
import subprocess
import sys
import tempfile
import time
import zipfile

ROOT = Path(__file__).resolve().parents[2]
REPO = 'Cherygo/tabletop-supply'
REPO_ID = 1417564888
ACCOUNT = '988038089335'
REGION = 'eu-north-1'
REGISTRY = ACCOUNT + '.dkr.ecr.' + REGION + '.amazonaws.com'
ECR = REGISTRY + '/tabletop-supply'
DIGEST = re.compile(r'sha256:[a-f0-9]{64}\Z')
FILES = {'image.tar.gz', 'image.json', 'SHA256SUMS'}


class ReleaseError(ValueError):
    pass


def require(condition, message):
    if not condition:
        raise ReleaseError(message)


def sha(path):
    with path.open('rb') as source:
        return 'sha256:' + hashlib.file_digest(source, 'sha256').hexdigest()


def write_json(path, value):
    descriptor, temporary = tempfile.mkstemp(dir=path.parent, prefix='.receipt-')
    try:
        with os.fdopen(descriptor, 'w') as target:
            json.dump(value, target, indent=2)
            target.write('\n')
            target.flush()
            os.fsync(target.fileno())
        os.replace(temporary, path)
    finally:
        Path(temporary).unlink(missing_ok=True)


def validate_run(run, run_id):
    require(run['id'] == run_id and run['repository']['id'] == REPO_ID and run['head_repository']['id'] == REPO_ID,
            'CI run is not from the intended repository.')
    require(run['path'] == '.github/workflows/ci.yml' and run['event'] == 'push' and run['head_branch'] == 'main',
            'Select the CI push run on main, not a PR or feature-branch run.')
    require(run['status'] == 'completed' and run['conclusion'] == 'success', 'CI run has not completed successfully.')
    require(re.fullmatch(r'[a-f0-9]{40}', run['head_sha']) and isinstance(run['run_attempt'], int) and run['run_attempt'] > 0,
            'Invalid CI source identity.')


def unpack(archive, destination):
    with zipfile.ZipFile(archive) as source:
        entries = source.infolist()
        require(len(entries) == 3 and {item.filename for item in entries} == FILES,
                'Unexpected, duplicate or unsafe artifact files.')
        require(sum(item.file_size for item in entries) <= 2 * 1024 ** 3,
                'Artifact is larger than the supported 2 GiB limit.')
        for item in entries:
            kind = stat.S_IFMT(item.external_attr >> 16)
            require(kind in (0, stat.S_IFREG) and not item.is_dir(), 'Artifact entries must be regular files.')
            with source.open(item) as incoming, (destination / item.filename).open('xb') as target:
                shutil.copyfileobj(incoming, target)


def validate_metadata(directory, selection):
    data = json.loads((directory / 'image.json').read_text())
    revision = selection['revision']
    require(data['source_commit'] == data['revision'] == revision and data['image_tag'] == 'tabletop-supply:' + revision,
            'Artifact metadata does not match the selected CI commit/tag.')
    require(data['event'] == 'push' and data['run_url'] == selection['run_url'] and data['platform'] == 'linux/amd64',
            'Artifact CI provenance or platform differs from the selected run.')
    require(DIGEST.fullmatch(data['image_config_digest']), 'Missing portable CI image configuration digest.')
    return data


class Publisher:
    def __init__(self, profile):
        require(re.fullmatch(r'[A-Za-z0-9_.-]+', profile), 'Invalid local AWS profile name.')
        self.profile = profile
        self.environment = os.environ.copy()
        for key in list(self.environment):
            if key.startswith('AWS_') and key not in {'AWS_CONFIG_FILE', 'AWS_SHARED_CREDENTIALS_FILE'}:
                del self.environment[key]
        self.environment.update(AWS_EC2_METADATA_DISABLED='true', AWS_PAGER='')
        self.docker_host = None

    def command(self, args, *, stdin=None, output=None, environment=None, timeout=600):
        incoming = {'input': stdin} if stdin is not None else {'stdin': subprocess.DEVNULL}
        result = subprocess.run(args, **incoming, stdout=output or subprocess.PIPE, stderr=subprocess.PIPE,
                                env=environment or self.environment, timeout=timeout)
        error = re.search(rb'An error occurred \(([A-Za-z0-9]+)\)', result.stderr)
        detail = ' (' + error[1].decode() + ')' if error else ''
        require(result.returncode == 0, 'Command failed: ' + args[0] + detail + '. Check authentication/connectivity; raw credential output is suppressed.')
        return result.stdout if output is None else None

    def gh(self, path):
        return json.loads(self.command(['gh', 'api', 'repos/' + REPO + '/' + path]))

    def pages(self, path, key):
        items = []
        for page in range(1, 21):
            result = self.gh(path + '&page=' + str(page))[key]
            items.extend(result)
            if len(result) < 100:
                return items
        raise ReleaseError('Too many API pages; refuse ambiguous release selection.')

    def select(self, run_id):
        run = self.gh('actions/runs/' + str(run_id))
        validate_run(run, run_id)
        revision, attempt = run['head_sha'], run['run_attempt']
        jobs = self.pages(f'actions/runs/{run_id}/attempts/{attempt}/jobs?per_page=100', 'jobs')
        for name in ('backend', 'frontend', 'release'):
            matching = [job for job in jobs if job['name'] == name]
            require(len(matching) == 1 and matching[0]['status'] == 'completed' and matching[0]['conclusion'] == 'success',
                    'Required CI job did not pass: ' + name)
        comparison = self.gh('compare/' + revision + '...main')
        require(comparison['status'] in ('ahead', 'identical'), 'Selected commit is not in current main history.')
        name = f'release-image-{revision}-{run_id}-{attempt}'
        matches = [artifact for artifact in self.pages(f'actions/runs/{run_id}/artifacts?per_page=100', 'artifacts') if artifact['name'] == name]
        require(len(matches) == 1 and not matches[0]['expired'], 'Tested artifact is missing/expired; rerun CI for the intended commit.')
        artifact = matches[0]
        require(isinstance(artifact['id'], int) and artifact['id'] > 0 and DIGEST.fullmatch(artifact.get('digest') or '') and
                0 < artifact['size_in_bytes'] <= 2 * 1024 ** 3,
                'Artifact has no supported GitHub digest or size.')
        return {'run_id': run_id, 'attempt': attempt, 'revision': revision,
                'run_url': f'https://github.com/{REPO}/actions/runs/{run_id}',
                'artifact_id': artifact['id'], 'artifact_digest': artifact['digest']}

    def local_docker(self):
        context = self.command(['docker', 'context', 'show']).decode().strip()
        endpoint = json.loads(self.command(['docker', 'context', 'inspect', context]))[0]['Endpoints']['docker']['Host']
        if self.environment.get('DOCKER_HOST') and not self.environment.get('DOCKER_CONTEXT'):
            endpoint = self.environment['DOCKER_HOST']
        require(endpoint.startswith('unix://'), 'Use a local Unix Docker socket (Linux/WSL); remote/TLS contexts are unsupported.')
        self.docker_host = endpoint

    def docker(self, args, auth=None, **kwargs):
        command = ['docker', '--host', self.docker_host]
        if auth:
            command += ['--config', str(auth)]
        # Explicit host fixes the engine even with an isolated auth directory.
        environment = {key: value for key, value in self.environment.items()
                       if key not in {'DOCKER_CONTEXT', 'DOCKER_TLS_VERIFY', 'DOCKER_CERT_PATH'}}
        return self.command(command + args, environment=environment, **kwargs)

    def prepare(self, run_id):
        print('Checking the selected main CI run and retained artifact...', file=sys.stderr, flush=True)
        selection = self.select(run_id)
        self.local_docker()
        work = ROOT / '.release/publish' / str(selection['artifact_id'])
        work.mkdir(parents=True, exist_ok=True, mode=0o700)
        require(not work.is_symlink() and work.stat().st_mode & 0o077 == 0, 'Artifact cache must be private.')
        archive = work / 'artifact.zip'
        if not archive.exists():
            print('Downloading the tested artifact into the private local cache...', file=sys.stderr, flush=True)
            descriptor, partial = tempfile.mkstemp(dir=work, prefix='.download-')
            try:
                with os.fdopen(descriptor, 'wb') as target:
                    self.command(['gh', 'api', f'repos/{REPO}/actions/artifacts/{selection["artifact_id"]}/zip'], output=target)
                require(sha(Path(partial)) == selection['artifact_digest'], 'Downloaded archive differs from GitHub artifact digest.')
                os.replace(partial, archive)
            finally:
                Path(partial).unlink(missing_ok=True)
        require(not archive.is_symlink() and sha(archive) == selection['artifact_digest'], 'Cached archive is corrupt; preserve it for review and fetch a clean copy.')
        with tempfile.TemporaryDirectory(dir=work, prefix='.verify-') as temporary:
            directory = Path(temporary)
            unpack(archive, directory)
            metadata = validate_metadata(directory, selection)
            print('Verifying checksums and archived/loaded image configuration...', file=sys.stderr, flush=True)
            environment = {**self.environment, 'DOCKER_HOST': self.docker_host}
            for key in ('DOCKER_CONTEXT', 'DOCKER_TLS_VERIFY', 'DOCKER_CERT_PATH'):
                environment.pop(key, None)
            # Existing verifier checks both file checksums and archived/loaded
            # configuration bytes, which include filesystem layer identities.
            self.command(['python3', str(ROOT / 'scripts/release/verify-image.py'), str(directory)], environment=environment)
            loaded = json.loads(self.docker(['image', 'inspect', metadata['image_tag']]))[0]
        require(self.select(run_id) == selection, 'CI attempt/artifact changed during preparation; select it again.')
        receipt = {**selection, 'image_config_digest': metadata['image_config_digest'], 'image_tag': metadata['image_tag'],
                   'status': 'prepared', 'deployment_performed': False}
        write_json(work / 'prepared.json', receipt)
        return receipt, loaded['Id'], work

    def aws(self, args, raw=False):
        output = self.command(['aws', '--profile', self.profile, '--region', REGION, '--output', 'json', *args])
        return output if raw else json.loads(output)

    def registry(self, revision):
        response = self.aws(['ecr', 'batch-get-image', '--repository-name', 'tabletop-supply', '--image-ids', 'imageTag=' + revision])
        if not response['images']:
            require(len(response['failures']) == 1 and response['failures'][0]['failureCode'] == 'ImageNotFound',
                    'ECR image lookup failed; refusing to assume the tag is absent.')
            return None
        require(len(response['images']) == 1 and not response.get('failures'), 'Unexpected ECR lookup response.')
        image = response['images'][0]
        manifest = json.loads(image['imageManifest'])
        require(manifest.get('schemaVersion') == 2 and 'config' in manifest and DIGEST.fullmatch(image['imageId']['imageDigest']),
                'Expected one image manifest, not an index/manifest list.')
        return image['imageId']['imageDigest'], manifest['config']['digest']

    def publish(self, run_id):
        receipt, loaded_id, work = self.prepare(run_id)
        identity = self.aws(['sts', 'get-caller-identity'])
        require(identity['Account'] == ACCOUNT and identity['Arn'].startswith('arn:aws:sts::' + ACCOUNT + ':assumed-role/TabbleSupplyPublisher/'),
                'Use the scoped TabbleSupplyPublisher role, not administrator credentials.')
        repositories = self.aws(['ecr', 'describe-repositories', '--repository-names', 'tabletop-supply'])['repositories']
        require(len(repositories) == 1 and repositories[0]['repositoryArn'] == f'arn:aws:ecr:{REGION}:{ACCOUNT}:repository/tabletop-supply' and
                repositories[0]['imageTagMutability'] == 'IMMUTABLE' and not repositories[0].get('imageTagMutabilityExclusionFilters'),
                'Repository identity or immutable-tag configuration differs from the intended registry.')
        require(self.select(run_id) == {key: receipt[key] for key in ('run_id', 'attempt', 'revision', 'run_url', 'artifact_id', 'artifact_digest')},
                'CI identity changed before publication.')
        remote = self.registry(receipt['revision'])
        pushed = False
        if remote:
            require(remote[1] == receipt['image_config_digest'], 'Existing immutable tag contains a different image; refusing replacement.')
        else:
            # Pin the source to the verified local engine ID, not a moving tag.
            with tempfile.TemporaryDirectory(prefix='tabletop-ecr-auth-') as auth:
                password = self.aws(['ecr', 'get-login-password'], raw=True)
                self.docker(['login', '--username', 'AWS', '--password-stdin', REGISTRY], auth=auth, stdin=password)
                self.docker(['tag', loaded_id, ECR + ':' + receipt['revision']])
                write_json(work / 'published.json', {**receipt, 'status': 'publishing'})
                self.docker(['push', ECR + ':' + receipt['revision']], auth=auth)
            pushed = True
            for attempt in range(3):
                remote = self.registry(receipt['revision'])
                if remote:
                    break
                time.sleep(2)
            require(remote and remote[1] == receipt['image_config_digest'], 'Pushed image is not verified; retain the receipt and inspect ECR before retrying.')
        result = {**receipt, 'status': 'published', 'new_push': pushed, 'registry_digest': remote[0],
                  'release_image': ECR + '@' + remote[0]}
        write_json(work / 'published.json', result)
        return result


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('operation', choices=['prepare', 'publish'])
    parser.add_argument('--run', type=int, required=True, help='Successful CI push run ID on main')
    parser.add_argument('--profile', default='tabletop-supply-publisher')
    args = parser.parse_args()
    require(args.run > 0, 'Use a positive CI run ID.')

    def interrupted(_number, _frame):
        raise ReleaseError('Release command interrupted. Review the receipt and remote tag before retrying.')

    signal.signal(signal.SIGTERM, interrupted)
    signal.signal(signal.SIGINT, interrupted)
    os.umask(0o077)
    locks = ROOT / '.release/locks'
    locks.mkdir(parents=True, exist_ok=True)
    with (locks / 'local-publish.lock').open('a') as lock:
        try:
            fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        except BlockingIOError:
            raise ReleaseError('Another local preparation/publication is running.') from None
        publisher = Publisher(args.profile)
        result = publisher.prepare(args.run)[0] if args.operation == 'prepare' else publisher.publish(args.run)
        print(json.dumps(result, indent=2))


if __name__ == '__main__':
    try:
        main()
    except ReleaseError as error:
        sys.exit(str(error))
    except Exception:
        sys.exit('Release operation failed. No EC2 deployment was attempted; inspect the local cache/receipts and authentication before retrying.')
