#!/usr/bin/env python3
"""Prepare a reviewable SSM installation request locally; never submit it to AWS."""
import argparse
import base64
import gzip
import importlib.util
import json
import os
from pathlib import Path
import subprocess
import sys

ROOT = Path(__file__).resolve().parents[2]
INSTANCE = 'i-0cbc6b61ba83481fc'


def module(name, path):
    spec = importlib.util.spec_from_file_location(name, path)
    result = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(result)
    return result


publisher = module('publisher', ROOT / 'scripts/release/publish.py')
installer = module('installer', ROOT / 'scripts/server/install-tools.py')


def request(selection, files, program):
    bundle = {'format': 1, 'revision': selection['revision'],
              'install_id': f'tools-{selection["run_id"]}-{selection["attempt"]}', 'files': files}
    packed = base64.b64encode(gzip.compress(json.dumps({'program': program, 'bundle': bundle}).encode(), mtime=0)).decode()
    command = "python3 - <<'TABLETOP_INSTALL'\n" + '''import base64,gzip,json
from pathlib import Path
try:
    package=json.loads(gzip.decompress(base64.b64decode(''' + repr(packed) + ''')))
    namespace={'__name__':'tool_installer'}
    exec(compile(package['program'],'reviewed-install-tools.py','exec'),namespace)
    print(json.dumps(namespace['install'](Path('/opt/tabletop-supply'),package['bundle'])))
except Exception:
    print('Server-tool installation failed. Inspect the private installation record and incomplete marker; do not deploy or retry blindly.')
    raise SystemExit(1)
TABLETOP_INSTALL
'''
    publisher.require(len(command.encode()) <= 24_000, 'Installation request exceeds the supported SSM command size.')
    return {'DocumentName': 'AWS-RunShellScript', 'InstanceIds': [INSTANCE],
            'Comment': 'Install reviewed Stage 12 server tools; do not deploy the application',
            'TimeoutSeconds': 120, 'Parameters': {'commands': [command], 'executionTimeout': ['120']}}


def prepare(run_id):
    client = publisher.Publisher('tabletop-supply-publisher')
    selection = client.select(run_id)
    revision = selection['revision']
    files = {name: client.command(['git', '-C', str(ROOT), 'show', revision + ':' + name]).decode()
             for name in sorted(installer.UNCHANGED | installer.TARGETS)}
    program = (ROOT / 'scripts/server/install-tools.py').read_text()
    operation = request(selection, files, program)
    publisher.require(client.select(run_id) == selection, 'CI identity changed during installation preparation.')
    directory = ROOT / '.release/server-tools' / f'{run_id}-{selection["attempt"]}'
    directory.mkdir(mode=0o700, parents=True, exist_ok=True)
    publisher.require(not directory.is_symlink() and directory.stat().st_mode & 0o077 == 0,
                      'Installation request directory must be private.')
    manifest = {**selection, 'instance_id': INSTANCE, 'files': {name: installer.digest(value.encode()) for name, value in files.items()},
                'installer_digest': installer.digest(program.encode()), 'submission_performed': False}
    publisher.write_json(directory / 'manifest.json', manifest)
    publisher.write_json(directory / 'install-request.json', operation)
    return {'status': 'prepared', 'revision': revision, 'request_file': str(directory / 'install-request.json'),
            'manifest_file': str(directory / 'manifest.json'), 'submission_performed': False}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--run', type=int, required=True, help='Successful main CI run selecting the helper source files')
    args = parser.parse_args()
    publisher.require(args.run > 0, 'Use a positive CI run ID.')
    os.umask(0o077)
    print(json.dumps(prepare(args.run), indent=2))


if __name__ == '__main__':
    try:
        main()
    except (ValueError, OSError, KeyError, subprocess.SubprocessError):
        print('Could not prepare the installation request; check CI identity and local source availability.', file=sys.stderr)
        sys.exit(1)
