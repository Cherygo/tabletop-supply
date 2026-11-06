#!/usr/bin/env python3
"""Read a deployment journal and actual health without repairing or restarting anything."""
import fcntl
import importlib.util
import json
from pathlib import Path
import re
import sys

PROJECT = 'tabletop-server'
ECR = '988038089335.dkr.ecr.eu-north-1.amazonaws.com/tabletop-supply'
IMAGE = re.compile(re.escape(ECR) + r'@sha256:[a-f0-9]{64}\Z')
ID = re.compile(r'[a-z0-9][a-z0-9-]{0,79}\Z')
ROLES = ('web', 'worker', 'scheduler', 'proxy', 'postgres', 'mailpit')
PHASES = {'preflight', 'maintenance', 'backup', 'configuration', 'migrations', 'web', 'background', 'https', 'complete'}
ACTIONS = {
    'verified': 'Release and current health verified. Complete the shopping/background smoke checks.',
    'busy': 'A server operation holds the lock. Check again later; do not resubmit a deployment.',
    'refused': 'Preflight refused the request before maintenance. Review private diagnostics and correct the request with a new ID.',
    'recovery-required': 'Preserve data, backup and the marker. Review schema, jobs, actual processes and private diagnostics under the project lock. Do not restart or roll back blindly.',
    'superseded': 'This successful release has been replaced. Inspect the currently deployed release.',
    'unhealthy': 'The recorded release is not healthy now. Inspect current processes, settings and private diagnostics before changing services.',
    'unknown': 'No valid deployment record was found. Inspect the original SSM command and private server records; do not assume success.',
    'review-required': 'Evidence is incomplete or inconsistent. Inspect the private record and actual state before retrying.',
    'inspection-failed': 'Inspection could not finish. Check SSM and server access; no repair was attempted.',
}


def require(condition):
    if not condition:
        raise ValueError('Invalid private deployment evidence.')


def path_under(root, relative):
    path = root / relative
    require(not any(parent.is_symlink() for parent in (path, *path.parents)))
    return path


def read_record(root, deployment_id):
    path = path_under(root, '.release/deployments/' + PROJECT + '/' + deployment_id + '.json')
    if not path.exists():
        return None
    require(path.is_file() and path.stat().st_mode & 0o077 == 0 and path.stat().st_size <= 128_000)
    source = json.loads(path.read_text())
    require(source.get('format') == 1)
    request = source['request']
    require(request['deployment_id'] == deployment_id and IMAGE.fullmatch(request['image']) and
            IMAGE.fullmatch(request['expected_current']) and re.fullmatch(r'[a-f0-9]{40}', request['revision']))
    require(source['status'] in {'running', 'succeeded', 'failed'} and source['phase'] in PHASES)
    require(type(source['maintenance_started']) is bool and type(source['migration_started']) is bool)
    require(not source['migration_started'] or source['maintenance_started'])
    if source['status'] == 'succeeded':
        require(source['phase'] == 'complete' and source['maintenance_started'] and source['migration_started'])
    # Explicit projection: never return arbitrary errors, log content or added
    # record fields that could contain customer data or resolved configuration.
    return {'status': source['status'], 'phase': source['phase'],
            'request': {key: request[key] for key in ('deployment_id', 'image', 'expected_current', 'revision')},
            'maintenance_started': source['maintenance_started'], 'migration_started': source['migration_started'],
            'cleanup_succeeded': source.get('cleanup_succeeded') if type(source.get('cleanup_succeeded')) is bool else None,
            'backup_directory': source.get('backup_directory')}


def api_for(root):
    sys.dont_write_bytecode = True
    spec = importlib.util.spec_from_file_location('deployment_status_api', root / 'scripts/server/deploy.py')
    api = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(api)
    return api


def finish(report, state):
    report['state'] = state
    report['recommended_action'] = ACTIONS[state]
    return report


def collect(root, deployment_id, verify_backup=False, api=None):
    require(ID.fullmatch(deployment_id))
    root = root.absolute()
    report = {'format': 1, 'project': PROJECT, 'deployment_id': deployment_id,
              'record': None, 'current_image': None, 'containers': {}, 'checks': {},
              'backup': None, 'incomplete_marker': None, 'problems': []}
    try:
        lock_path = path_under(root, '.release/locks/' + PROJECT + '.lock')
        # Open an existing lock read-only. Inspection creates no host records.
        with lock_path.open('rb') as lock:
            try:
                fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
            except BlockingIOError:
                return finish(report, 'busy')
            return inspect_locked(root, deployment_id, verify_backup, api, report)
    except Exception:
        report['problems'].append('inspection-unavailable')
        return finish(report, 'recovery-required' if report['incomplete_marker'] else 'inspection-failed')


def inspect_locked(root, deployment_id, verify_backup, api, report):
    marker = path_under(root, '.release/deployments/' + PROJECT + '/incomplete.json')
    report['incomplete_marker'] = marker.exists()
    record = None
    try:
        record = read_record(root, deployment_id)
        if record:
            report['record'] = {key: value for key, value in record.items() if key != 'backup_directory'}
    except Exception:
        report['problems'].append('record-invalid')
    api = api or api_for(root)
    server = api.Server(PROJECT, root / '.env.server')
    resolved = None
    try:
        resolved = server.configuration()
        selected = resolved['services']['web']['image']
        require(IMAGE.fullmatch(selected))
        report['current_image'] = selected
        report['checks']['configuration'] = True
    except Exception:
        report['checks']['configuration'] = False
        report['problems'].append('configuration-unavailable')
    for role in ROLES:
        try:
            live = server.container(role)
            image = live['Config']['Image'] if role in ('web', 'worker', 'scheduler') else None
            revision = (live['Config'].get('Labels') or {}).get('org.opencontainers.image.revision')
            container_id = live['Id']
            require(re.fullmatch(r'[a-f0-9]{64}', container_id))
            require(image is None or IMAGE.fullmatch(image))
            require(role not in ('web', 'worker', 'scheduler') or re.fullmatch(r'[a-f0-9]{40}', revision or ''))
            health = live['State'].get('Health', {}).get('Status')
            require(health in (None, 'starting', 'healthy', 'unhealthy'))
            report['containers'][role] = {'id': container_id, 'running': live['State']['Running'] is True,
                                          'health': health, 'image': image,
                                          'revision': revision if role in ('web', 'worker', 'scheduler') else None}
        except Exception:
            report['containers'][role] = {'available': False}
            report['problems'].append('container-unavailable-' + role)
    if resolved:
        def processes():
            web = report['containers']['web']
            server.verify_processes(resolved, report['current_image'], web['revision'])

        for name, check in (('application_processes', processes),
                            ('infrastructure', lambda: server.verify_infrastructure(resolved)),
                            ('application_readiness', server.readiness), ('https', lambda: server.https(resolved))):
            try:
                check()
                report['checks'][name] = True
            except Exception:
                report['checks'][name] = False
                report['problems'].append('check-failed-' + name)
    if record and record['backup_directory'] is not None:
        try:
            backup = Path(record['backup_directory'])
            parent = path_under(root, '.release/server-backups')
            require(backup.parent == parent and re.fullmatch(r'[0-9]{8}T[0-9]{6}Z-[a-zA-Z0-9_-]+', backup.name))
            backup = path_under(parent, backup.name)
            require(backup.is_dir())
            report['backup'] = {'directory': str(backup), 'verified': False}
            if verify_backup:
                manifest = api.recovery.verify(backup)
                require(manifest['application_image'] == record['request']['expected_current'])
                report['backup']['verified'] = True
        except Exception:
            report['problems'].append('backup-unavailable-or-invalid')
    elif record and record['status'] == 'succeeded':
        report['problems'].append('backup-not-recorded')
    healthy = len(report['checks']) == 5 and all(report['checks'].values()) and all(
        report['containers'][role].get('running') and
        (role not in ('web', 'postgres', 'mailpit') or report['containers'][role].get('health') == 'healthy')
        for role in ROLES)
    if report['incomplete_marker'] or record and record['status'] == 'failed' and record['maintenance_started']:
        return finish(report, 'recovery-required')
    if record is None:
        return finish(report, 'unknown')
    if record['status'] == 'running':
        return finish(report, 'review-required')  # No process held the operation lock.
    if record['status'] == 'failed':
        return finish(report, 'refused' if healthy else 'review-required')
    if not healthy:
        return finish(report, 'unhealthy')
    if report['current_image'] != record['request']['image']:
        return finish(report, 'superseded')
    if any(report['containers'][role].get('revision') != record['request']['revision'] for role in ('web', 'worker', 'scheduler')):
        report['problems'].append('recorded-revision-mismatch')
    return finish(report, 'review-required' if report['problems'] else 'verified')
