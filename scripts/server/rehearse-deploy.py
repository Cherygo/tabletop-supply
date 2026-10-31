#!/usr/bin/env python3
"""Disposable deployment rehearsal. Local fixture adapter is never exposed by deploy.py CLI."""
import importlib.util
import json
import os
from pathlib import Path
import shutil
import subprocess
import sys
import time

ROOT = Path(__file__).resolve().parents[2]
spec = importlib.util.spec_from_file_location('deploy', ROOT / 'scripts/server/deploy.py')
d = importlib.util.module_from_spec(spec)
spec.loader.exec_module(d)
r = d.recovery


class RehearsalServer(d.Server):
    """Use generated fixture tags, loopback ports and a trusted internal CA only."""
    def __init__(self, project, env_file, images, work):
        super().__init__(project, env_file)
        self.base_compose = list(self.compose)
        self.compose += ['-f', str(ROOT / 'tests/infrastructure/compose.server.yaml')]
        self.aliases = {image: d.config.REPOSITORY + '@sha256:' + letter * 64
                        for image, letter in zip(images, 'abc')}
        self.environment.update({key: value for key, value in os.environ.items() if key.startswith('SERVER_')})
        self.fixture = work

    def configuration(self):
        # Validate shipping production settings before applying this fixed test
        # overlay. Neither an overlay path nor a TLS bypass exists in the CLI.
        actual = self.compose
        try:
            self.compose = self.base_compose
            super().configuration()
        finally:
            self.compose = actual
        return json.loads(self.command(self.compose + ['--profile', 'tools', 'config', '--format', 'json'], capture=True))

    def switch_image(self, previous, image):
        super().switch_image(self.aliases[previous], self.aliases[image])
        self.environment['SERVER_TEST_IMAGE'] = image
        os.environ['SERVER_TEST_IMAGE'] = image

    def backup(self, resolved):
        return r.backup(self.compose, resolved, self.fixture / 'backups', self.project, self.env_file)

    def https(self, resolved):
        body = self.command(['curl', '--noproxy', '*', '--fail', '--silent', '--show-error',
                             '--connect-timeout', '5', '--max-time', '20', '--cacert', str(self.fixture / 'root.crt'),
                             '--resolve', 'shop.example.test:18444:127.0.0.1',
                             'https://shop.example.test:18444/ready'], capture=True)
        body = json.loads(body)
        r.require(body['status'] == 'ready' and all(body['checks'].values()), 'Local TLS readiness failed.')


def php(server, code, tools=False):
    bootstrap = "require 'vendor/autoload.php'; $app=require 'bootstrap/app.php'; $app->make(\\Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); "
    command = ['run', '--rm', '-T', '--no-deps', '--pull', 'never', 'tools'] if tools else ['exec', '-T', 'web']
    output = server.command(server.compose + command + ['php', '-r', bootstrap + code], capture=True)
    # Fresh tools containers first print cache-bootstrap messages; exec does not.
    return output.splitlines()[-1] if tools else output


def main():
    os.chdir(ROOT)
    os.umask(0o077)
    # Keep the rehearsal independent from CI's app/release variables.
    for key in list(os.environ):
        if key not in d.SAFE_ENV:
            del os.environ[key]
    source = sys.argv[1]
    suffix = str(int(time.time())) + '-' + str(os.getpid())
    project = 'tabletop-server-test-deploy-' + suffix
    work = ROOT / '.release/deploy-tests' / suffix
    work.mkdir(parents=True, mode=0o700)
    env_file = work / 'runtime.env'
    images = [source, 'tabletop-deploy-fixture:' + suffix, 'tabletop-deploy-failure:' + suffix]
    record_dir = ROOT / '.release/deployments' / project
    for command in (['docker', 'ps', '-aq'], ['docker', 'volume', 'ls', '-q'], ['docker', 'network', 'ls', '-q']):
        r.require(not r.output(command + ['--filter', 'label=com.docker.compose.project=' + project]).strip(),
                  'Generated rehearsal project already exists; refusing replacement/cleanup.')
    r.require(not record_dir.exists(), 'Generated deployment records already exist.')
    source_revision = json.loads(r.output(['docker', 'image', 'inspect', source]))[0]['Config']['Labels']['org.opencontainers.image.revision']
    d.config.initialize(d.config.REPOSITORY + '@sha256:' + 'a' * 64, 'shop.example.test', env_file)
    os.environ.update(SERVER_TEST_IMAGE=source, SERVER_ENV_FILE=str(env_file),
                      SERVER_TEST_HTTP_PORT='18084', SERVER_TEST_HTTPS_PORT='18444',
                      SERVER_PROXY_SUBNET='172.29.113.0/28', SERVER_PROXY_IP='172.29.113.2', SERVER_WEB_IP='172.29.113.3')
    server = RehearsalServer(project, env_file, images, work)
    succeeded = False
    try:
        # These image-only migrations are disposable fixtures, never published.
        (work / 'success.php').write_text('''<?php
return new class extends \\Illuminate\\Database\\Migrations\\Migration {
    public function up(): void { \\Illuminate\\Support\\Facades\\Schema::create('deployment_proof', function (\\Illuminate\\Database\\Schema\\Blueprint $table) { $table->id(); }); }
    public function down(): void { \\Illuminate\\Support\\Facades\\Schema::dropIfExists('deployment_proof'); }
};
''')
        (work / 'failure.php').write_text('''<?php
return new class extends \\Illuminate\\Database\\Migrations\\Migration {
    public function up(): void { throw new \\RuntimeException('Controlled deployment rehearsal failure'); }
    public function down(): void {}
};
''')
        (work / 'Dockerfile').write_text('FROM ' + source + '\nCOPY --chmod=0644 success.php /var/www/html/database/migrations/2099_01_01_000001_deployment_proof.php\nLABEL org.opencontainers.image.revision="' + 'd' * 40 + '"\n')
        server.command(['docker', 'build', '--builder', 'default', '--network', 'none', '--tag', images[1], str(work)])
        (work / 'Dockerfile').write_text('FROM ' + images[1] + '\nCOPY --chmod=0644 failure.php /var/www/html/database/migrations/2099_01_01_000002_deployment_failure.php\nLABEL org.opencontainers.image.revision="' + 'e' * 40 + '"\n')
        server.command(['docker', 'build', '--builder', 'default', '--network', 'none', '--tag', images[2], str(work)])
        server.command(server.compose + ['up', '-d', '--wait', '--wait-timeout', '120', 'postgres', 'mailpit'])
        server.command(server.compose + ['run', '--rm', '-T', '--no-deps', '--pull', 'never',
                                         'tools', 'php', 'artisan', 'migrate', '--force', '--no-interaction'])
        server.up('web')
        php(server, r"\App\Models\User::create(['name'=>'Deployment fixture','email'=>'deploy@example.test','password'=>'DeployFixture123']); \Illuminate\Support\Facades\Storage::disk('public')->put('deployment-proof.txt','persistent-fixture');")
        proof = r"echo json_encode([\App\Models\User::where('email','deploy@example.test')->count(), \Illuminate\Support\Facades\Storage::disk('public')->get('deployment-proof.txt'), hash('sha256',config('app.key'))]);"
        before = php(server, proof)
        server.up('worker', 'scheduler')
        server.up('proxy')
        # Internal CA may take a moment to appear after Caddy starts.
        for attempt in range(15):
            result = subprocess.run(server.compose + ['exec', '-T', 'proxy', 'cat', '/data/caddy/pki/authorities/local/root.crt'],
                                    env=server.environment, capture_output=True)
            if result.returncode == 0:
                (work / 'root.crt').write_bytes(result.stdout)
                break
            time.sleep(1)
        server.https(server.configuration())
        with r.lock(project):
            result = d.deploy(server, images[1], 'd' * 40, source, 'successful-release')
        r.require(result['status'] == 'succeeded', 'Deployment did not succeed.')
        r.require(php(server, proof) == before, 'Customer, upload or APP_KEY changed.')
        r.require(php(server, r"echo (int)\Illuminate\Support\Facades\Schema::hasTable('deployment_proof');") == '1', 'New migration did not run.')
        backup = Path(result['backup_directory'])
        manifest = r.verify(backup)
        r.require(manifest['application_image'] == source, 'Backup did not preserve the previous release.')
        key_before = server.container('web')['Created']
        migration_count = php(server, r"echo \Illuminate\Support\Facades\DB::table('migrations')->count();")
        with r.lock(project):
            d.deploy(server, images[1], 'd' * 40, source, 'successful-release')
        r.require(server.container('web')['Created'] == key_before, 'Repeat replaced web.')
        r.require(php(server, r"echo \Illuminate\Support\Facades\DB::table('migrations')->count();") == migration_count, 'Repeat changed migration history.')
        r.require(len(list((work / 'backups').iterdir())) == 1, 'Repeat took another backup.')
        with r.lock(project):
            try:
                d.deploy(server, images[2], 'e' * 40, images[1], 'failing-release')
                raise AssertionError('Controlled migration unexpectedly succeeded.')
            except ValueError:
                pass
        failure = json.loads((record_dir / 'failing-release.json').read_text())
        r.require(failure['status'] == 'failed' and failure['phase'] == 'migrations' and failure['cleanup_succeeded'], 'Failure record is inaccurate.')
        r.require((record_dir / 'incomplete.json').exists(), 'Failure did not retain its review marker.')
        r.require(all(not server.container(role)['State']['Running'] for role in ('proxy', 'web', 'worker', 'scheduler')), 'Failed release still serves traffic or runs writers.')
        r.require(server.container('postgres')['State']['Running'], 'Failure stopped the database.')
        r.require(php(server, proof, tools=True) == before, 'Failed migration changed the customer, upload or application key.')
        with r.lock(project):
            try:
                d.deploy(server, images[2], 'e' * 40, images[1], 'another-release')
                raise AssertionError('Incomplete deployment was bypassed.')
            except ValueError as error:
                r.require('incomplete' in str(error), 'Unexpected retry refusal.')
        succeeded = True
        print('Deployment rehearsal passed: actual new migration, verified previous-image backup, preserved DB/upload/key, no-op repeat, failed migration closes access and blocks retry.')
    finally:
        # This harness generated and checked this project before creating it.
        result = subprocess.run(server.compose + ['down', '--volumes', '--remove-orphans'], env=server.environment,
                                stdout=subprocess.DEVNULL, stderr=subprocess.PIPE)
        if result.returncode:
            raise ValueError('Rehearsal cleanup failed; private settings retained.')
        for image in images[1:]:
            subprocess.run(['docker', 'image', 'rm', image], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        if succeeded:
            shutil.rmtree(work)
            shutil.rmtree(record_dir)
            for name in ('previous-image', 'current-image', 'last-image-change'):
                (ROOT / '.release' / (project + '.' + name)).unlink(missing_ok=True)
        else:
            print('Private rehearsal diagnostics retained at ' + str(work), file=sys.stderr)


if __name__ == '__main__':
    main()
