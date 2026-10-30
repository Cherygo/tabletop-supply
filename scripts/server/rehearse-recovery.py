#!/usr/bin/env python3
"""Disposable real PostgreSQL/files recovery rehearsal. Never targets EC2."""
import importlib.util
import json
import os
from pathlib import Path
import subprocess
import sys
import time

ROOT = Path(__file__).resolve().parents[2]
spec = importlib.util.spec_from_file_location('recovery', ROOT / 'scripts/server/recovery.py')
r = importlib.util.module_from_spec(spec)
spec.loader.exec_module(r)


def php(compose, code):
    script = "require 'vendor/autoload.php'; $app=require 'bootstrap/app.php'; $app->make(\\Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); " + code
    return r.output(compose + ['exec', '-T', 'web', 'php', '-r', script])


def main():
    image = sys.argv[1]
    os.chdir(ROOT)
    os.umask(0o077)
    for key in list(os.environ):
        if key.startswith(('SERVER_', 'RELEASE_', 'RECOVERY_', 'DB_', 'APP_', 'COMPOSE_')):
            del os.environ[key]
    suffix = str(int(time.time())) + '-' + str(os.getpid())
    source = 'tabletop-server-test-recovery-' + suffix
    target = 'tabletop-recovery-test-' + suffix
    work = ROOT / '.release/recovery-tests' / suffix
    work.mkdir(parents=True)
    env_file = work / 'runtime.env'
    r.run(['python3', 'scripts/server/config.py', 'init',
           '988038089335.dkr.ecr.eu-north-1.amazonaws.com/tabletop-supply@sha256:' + 'a' * 64,
           'shop.example.test', str(env_file)])
    os.environ.update(SERVER_TEST_IMAGE=image, SERVER_ENV_FILE=str(env_file),
                      SERVER_PROXY_SUBNET='172.29.112.0/28', SERVER_PROXY_IP='172.29.112.2',
                      SERVER_WEB_IP='172.29.112.3')
    compose = ['docker', 'compose', '--env-file', str(env_file), '-p', source,
               '-f', 'compose.server.yaml', '-f', 'tests/infrastructure/compose.server.yaml']
    restored_env = ROOT / '.release/recoveries' / (target + '.env')
    restored = r.recovery_compose(target, restored_env)
    # Both names are generated here; never clean up caller-provided projects.
    for project in (source, target):
        for command in (['docker', 'ps', '-aq'], ['docker', 'volume', 'ls', '-q']):
            r.require(not r.output(command + ['--filter', 'label=com.docker.compose.project=' + project]).strip(),
                      'Generated rehearsal project already exists.')
    try:
        r.run(compose + ['up', '-d', '--wait', '--wait-timeout', '120', 'postgres', 'mailpit'])
        r.run(compose + ['run', '--rm', '-T', '--no-deps', 'tools', 'php', 'artisan', 'migrate', '--force', '--no-interaction'])
        r.run(compose + ['up', '-d', '--wait', '--wait-timeout', '120', 'web'])
        php(compose, r"""
\App\Models\User::create(['name'=>'Recovery fixture','email'=>'recovery@example.test','password'=>'RecoveryFixture123']);
\Illuminate\Support\Facades\Storage::disk('public')->put('recovery-proof.txt','persistent-upload-fixture');
\Illuminate\Support\Facades\DB::table('jobs')->insert(['queue'=>'default','payload'=>'pending-recovery-fixture','attempts'=>0,'reserved_at'=>null,'available_at'=>time(),'created_at'=>time()]);
""")
        before = php(compose, r"echo hash('sha256',config('app.key'));")
        config = json.loads(r.output(compose + ['--profile', 'tools', 'config', '--format', 'json']))
        with r.lock(source):
            r.backup(compose, config, work / 'backups', source, env_file)
        backup = next((work / 'backups').iterdir())
        # A mid-backup failure must resume the source and publish no partial dump.
        try:
            r.backup(compose, config, work / 'failed-backups', source, work / 'missing.env')
            raise AssertionError('Injected backup failure unexpectedly succeeded.')
        except FileNotFoundError:
            pass
        r.require(not list((work / 'failed-backups').iterdir()), 'Partial backup was retained.')
        archive = work / 'transport.tar.gz'
        r.pack(backup, archive)
        backup = work / 'unpacked'
        r.unpack(archive, backup)
        # Validate source web was resumed after backup, without touching its data.
        r.require('recovery@example.test' == php(compose, r"echo \App\Models\User::first()->email;"), 'Source did not resume.')
        # Destroy the fixture after backing up: recovery must come from the archive.
        php(compose, r"\Illuminate\Support\Facades\Storage::disk('public')->delete('recovery-proof.txt'); \App\Models\User::query()->delete();")
        # Real CLI restore sanitizes inherited settings and never starts jobs.
        subprocess.run(['python3', 'scripts/server/recovery.py', 'restore', str(backup), target, '--port', '18083'], check=True)
        after = php(restored, r"echo hash('sha256',config('app.key'));")
        r.require(before == after, 'Application key changed during restore.')
        restored_data = json.loads(php(restored, r"echo json_encode([\App\Models\User::first()->email, \Illuminate\Support\Facades\Storage::disk('public')->get('recovery-proof.txt'), \Illuminate\Support\Facades\DB::table('jobs')->count(), config('mail.mailers.smtp.host'), config('app.url')]);"))
        r.require(restored_data == ['recovery@example.test', 'persistent-upload-fixture', 1, 'mailpit', 'http://127.0.0.1:18083'], 'Restored data or isolation settings differ.')
        # Repeating a restore must fail rather than overwrite the existing target.
        repeat = subprocess.run(['python3', 'scripts/server/recovery.py', 'restore', str(backup), target, '--port', '18083'], capture_output=True)
        r.require(repeat.returncode != 0, 'Repeated restore unexpectedly succeeded.')
        services = r.output(restored + ['ps', '--services', '--status', 'running']).splitlines()
        r.require(set(services) == {'web', 'postgres', 'mailpit', 'preview'}, 'Unexpected restored processes.')
        r.output(['curl', '--noproxy', '*', '--connect-timeout', '5', '--max-time', '15', '--fail', '--silent', '--show-error', 'http://127.0.0.1:18083/ready'])
        print('Recovery rehearsal passed: verified backup, source resumed, DB/upload/key restored, pending job preserved, no background processes, repeat restore refused.')
    finally:
        success = True
        for command, private_env in ((compose, env_file), (restored, restored_env)):
            if private_env.exists():
                result = subprocess.run(command + ['down', '--volumes', '--remove-orphans'], stdout=subprocess.DEVNULL, stderr=subprocess.PIPE)
                if result.returncode:
                    success = False
                else:
                    private_env.unlink()
        r.require(success, 'Rehearsal cleanup failed; private configuration retained.')
        # Test backups contain only generated fixtures/secrets, not cloud data.
        if success:
            import shutil
            shutil.rmtree(work)


if __name__ == '__main__':
    main()
