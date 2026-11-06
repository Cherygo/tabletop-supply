#!/usr/bin/env python3
"""Inspect one deployment through human-authenticated SSM; never deploy or repair."""
import argparse
import base64
from datetime import datetime, timezone
import gzip
import importlib.util
import json
import os
from pathlib import Path
import re
import sys
import time

ROOT = Path(__file__).resolve().parents[2]
INSTANCE = 'i-0cbc6b61ba83481fc'
UUID = re.compile(r'[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}\Z')
PENDING = {'Pending', 'InProgress', 'Delayed', 'Cancelling'}
STATUSES = PENDING | {'Success', 'Cancelled', 'TimedOut', 'Failed'}


def module(name, path):
    spec = importlib.util.spec_from_file_location(name, path)
    result = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(result)
    return result


p = module('publisher', ROOT / 'scripts/release/publish.py')
r = module('report', ROOT / 'scripts/server/report.py')


def inspection_request(deployment_id, verify_backup):
    program = (ROOT / 'scripts/server/report.py').read_bytes()
    packed = base64.b64encode(gzip.compress(program, mtime=0)).decode()
    command = "PYTHONDONTWRITEBYTECODE=1 python3 - <<'TABLETOP_STATUS'\n" + '''import base64,gzip,json
from pathlib import Path
namespace={'__name__':'deployment_report'}
exec(compile(gzip.decompress(base64.b64decode(''' + repr(packed) + ''')),'reviewed-report.py','exec'),namespace)
print(json.dumps(namespace['collect'](Path('/opt/tabletop-supply'),''' + repr(deployment_id) + ',' + repr(verify_backup) + ''')))
TABLETOP_STATUS
'''
    p.require(len(command.encode()) <= 24_000, 'Status command is too large.')
    return {'DocumentName': 'AWS-RunShellScript', 'InstanceIds': [INSTANCE],
            'Comment': 'Read-only deployment journal and live readiness inspection',
            'TimeoutSeconds': 120, 'Parameters': {'commands': [command], 'executionTimeout': ['180']}}


def invocation(client, command_id):
    p.require(UUID.fullmatch(command_id), 'Use a full SSM command ID.')
    value = client.aws(['ssm', 'get-command-invocation', '--instance-id', INSTANCE, '--command-id', command_id])
    p.require(value['CommandId'] == command_id and value['InstanceId'] == INSTANCE and
              value['DocumentName'] == 'AWS-RunShellScript' and value['Status'] in STATUSES,
              'Unexpected SSM invocation identity/status.')
    return value


def inspect(client, deployment_id, command_id=None, inspection_id=None, verify_backup=False, wait_seconds=90):
    p.require(r.ID.fullmatch(deployment_id), 'Use a simple deployment ID.')
    p.require(command_id is None or UUID.fullmatch(command_id), 'Use a full original SSM command ID.')
    p.require(inspection_id is None or UUID.fullmatch(inspection_id), 'Use a full inspection command ID.')
    identity = client.aws(['sts', 'get-caller-identity'])
    p.require(identity['Account'] == p.ACCOUNT, 'AWS profile belongs to another account.')
    original = invocation(client, command_id) if command_id else None
    if inspection_id is None:
        request = inspection_request(deployment_id, verify_backup)
        response = client.aws(['ssm', 'send-command', '--cli-input-json', json.dumps(request)])
        inspection_id = response['Command']['CommandId']
    p.require(UUID.fullmatch(inspection_id), 'Invalid inspection command ID.')
    summary = {'deployment_id': deployment_id, 'instance_id': INSTANCE, 'inspection_command_id': inspection_id,
               'original_command': {'id': command_id, 'status': original['Status'], 'response_code': original['ResponseCode']} if original else None,
               'state': 'inspection-pending', 'report': None,
               'recommended_action': 'Resume this inspection using --inspection-command; do not resubmit a deployment.'}
    directory = ROOT / '.release/status' / inspection_id
    directory.mkdir(parents=True, exist_ok=True, mode=0o700)
    p.require(not directory.is_symlink() and directory.stat().st_mode & 0o077 == 0, 'Status records must be private.')
    path = directory / 'summary.json'
    p.write_json(path, summary)  # Preserve command identity even if polling is interrupted.
    print('Read-only inspection: ' + inspection_id, file=sys.stderr, flush=True)
    deadline = time.monotonic() + wait_seconds
    while True:
        try:
            result = invocation(client, inspection_id)
        except p.ReleaseError as error:
            if '(InvocationDoesNotExist)' not in str(error):
                raise
            result = None  # SSM can briefly lag immediately after submission.
        if result and result['Status'] not in PENDING:
            if result['Status'] == 'Success':
                report = json.loads(result['StandardOutputContent'])
                p.require(report['format'] == 1 and report['project'] == r.PROJECT and report['deployment_id'] == deployment_id and
                          report['state'] in r.ACTIONS, 'Unexpected server report identity/format.')
                summary.update(state=report['state'], report=report, recommended_action=report['recommended_action'])
                if original and original['Status'] in PENDING:
                    original = invocation(client, command_id)
                    summary['original_command'].update(status=original['Status'], response_code=original['ResponseCode'])
                if original and original['Status'] != 'Success' and report['state'] == 'verified':
                    summary.update(state='review-required', recommended_action='The server is healthy, but the original SSM command did not report success. Review that command before claiming a successful operation.')
                if verify_backup and report['state'] == 'verified' and not (report.get('backup') or {}).get('verified'):
                    summary.update(state='review-required', recommended_action='This inspection did not verify the backup. Start a new inspection with --verify-backup.')
            else:
                summary.update(state='inspection-failed', recommended_action=r.ACTIONS['inspection-failed'])
            break
        if time.monotonic() >= deadline:
            break
        time.sleep(2)
    summary['checked_utc'] = datetime.now(timezone.utc).isoformat()
    p.write_json(path, summary)
    return {**summary, 'summary_file': str(path)}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--deployment-id', required=True)
    parser.add_argument('--command', help='Original deployment SSM command ID, not the CI run ID')
    parser.add_argument('--inspection-command', help='Resume a previous read-only inspection rather than submit another')
    parser.add_argument('--verify-backup', action='store_true')
    parser.add_argument('--profile', default='tabletop-supply')
    args = parser.parse_args()
    os.umask(0o077)
    result = inspect(p.Publisher(args.profile), args.deployment_id, args.command, args.inspection_command, args.verify_backup)
    print(json.dumps(result, indent=2))
    return 0 if result['state'] == 'verified' else 2


if __name__ == '__main__':
    try:
        sys.exit(main())
    except p.ReleaseError as error:
        sys.exit(str(error))
    except KeyboardInterrupt:
        sys.exit('Inspection interrupted. Resume the saved inspection ID; no deployment or repair was attempted.')
    except Exception:
        sys.exit('Inspection failed; review the saved inspection ID and SSM access. No deployment or repair was attempted.')
