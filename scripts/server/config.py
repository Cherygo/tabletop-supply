#!/usr/bin/env python3
"""Create private server settings, or validate Compose without starting services."""
import base64
import ipaddress
import json
import os
from pathlib import Path
import re
import secrets
import subprocess
import sys

ROOT = Path(__file__).resolve().parents[2]
REPOSITORY = "988038089335.dkr.ecr.eu-north-1.amazonaws.com/tabletop-supply"
IMAGE = re.compile(re.escape(REPOSITORY) + r"@sha256:[a-f0-9]{64}\Z")
HOST = re.compile(r"(?=.{1,253}\Z)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{0,62}\Z")


def require(condition, message):
    if not condition:
        raise ValueError(message)


def initialize(image, host, path):
    require(IMAGE.fullmatch(image), "Use this project's ECR repository@sha256 digest, not a tag.")
    require(HOST.fullmatch(host) and not host.endswith('.invalid'), "Use a verified DNS hostname without scheme, port or path.")
    content = (ROOT / '.env.server.example').read_text()
    replacements = {
        'RELEASE_IMAGE': image,
        'SERVER_HOST': host,
        'APP_KEY': 'base64:' + base64.b64encode(secrets.token_bytes(32)).decode(),
        'DB_PASSWORD': secrets.token_hex(32),
    }
    for key, value in replacements.items():
        content = re.sub(r'^' + key + r'=.*$', lambda _: key + '=' + value, content, flags=re.M)
    # Exclusive creation preserves existing keys/passwords, even on repeated setup.
    descriptor = os.open(path, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600)
    with os.fdopen(descriptor, 'w') as target:
        target.write(content)
    print('Created private server settings. Preserve these secrets across releases and backups.')


def validate(config):
    services = config['services']
    expected = {'proxy', 'postgres', 'web', 'worker', 'scheduler', 'tools', 'mailpit'}
    require(set(services) == expected, 'Unexpected server services.')
    host = services['proxy']['environment']['SERVER_HOST']
    require(HOST.fullmatch(host) and not host.endswith('.invalid'), 'Set the verified DNS hostname.')
    ingress = ipaddress.ip_network(config['networks']['ingress']['ipam']['config'][0]['subnet'])
    proxy = services['proxy']['networks']['ingress']['ipv4_address']
    address = ipaddress.ip_address(proxy)
    require(ingress.is_private and address in ingress and address not in (ingress.network_address, ingress.broadcast_address), 'Proxy IP must be a usable address in the private ingress subnet.')
    web = ipaddress.ip_address(services['web']['networks']['ingress']['ipv4_address'])
    require(web in ingress and web not in (ingress.network_address, ingress.broadcast_address, address), 'Web must have its own usable address in the ingress subnet.')
    for name in ('web', 'worker', 'scheduler', 'tools'):
        service = services[name]
        require(IMAGE.fullmatch(service['image']), 'Application images must use the tested ECR digest.')
        require(service['image'] == services['web']['image'], 'All application processes must use the same image.')
        environment = service['environment']
        for key, value in {
            'APP_ENV': 'production', 'APP_DEBUG': 'false', 'APP_URL': 'https://' + host,
            'TRUSTED_PROXIES': proxy, 'SESSION_SECURE_COOKIE': 'true', 'DB_HOST': 'postgres',
            'DB_URL': '', 'QUEUE_CONNECTION': 'database',
        }.items():
            require(environment.get(key) == value, 'Unsafe server application configuration: ' + key)
        require(environment.get('SESSION_DOMAIN', '') in ('', None), 'Use host-only session cookies.')
        key = environment.get('APP_KEY', '')
        require(key.startswith('base64:') and len(base64.b64decode(key[7:], validate=True)) == 32, 'Supply a valid persistent application key.')
        require(len(environment.get('DB_PASSWORD', '')) >= 24, 'Supply a generated database password.')
    database = services['postgres']['environment']
    application = services['web']['environment']
    require(all(database.get(pg) == application.get(app) for pg, app in (
        ('POSTGRES_DB', 'DB_DATABASE'), ('POSTGRES_USER', 'DB_USERNAME'), ('POSTGRES_PASSWORD', 'DB_PASSWORD'),
    )), 'Database initialization settings must match the application settings.')
    for name, service in services.items():
        require('build' not in service, 'Server must use prebuilt images.')
        require(not service.get('privileged') and service.get('network_mode') != 'host', 'Use isolated container networking.')
        require(not service.get('ports') or name == 'proxy', 'Only the HTTPS proxy may publish ports.')
        require(service.get('logging', {}).get('options', {}).get('max-size') == '10m', 'Bound container logs.')
    ports = services['proxy']['ports']
    require({(str(port['published']), port['target']) for port in ports} == {('80', 80), ('443', 443)}, 'Proxy must publish only HTTP/HTTPS.')
    require(set(config['volumes']) == {'postgres-data', 'uploads', 'caddy-data', 'caddy-config'}, 'Preserve all persistent server volumes.')


def check():
    path = Path(os.environ.get('SERVER_ENV_FILE', ROOT / '.env.server')).resolve()
    require(path.is_file(), 'Create private .env.server settings first; see docs/STAGE11.md.')
    require(path.stat().st_mode & 0o077 == 0, 'Server settings must be private: chmod 600 the environment file.')
    project = os.environ.get('SERVER_PROJECT', 'tabletop-server')
    require(re.fullmatch(r'tabletop-server(?:-[a-z0-9][a-z0-9-]*)?', project), 'Use a dedicated tabletop-server or tabletop-server-* project.')
    environment = os.environ.copy()
    environment['SERVER_ENV_FILE'] = str(path)
    # Never print resolved Compose JSON: it contains the runtime secrets.
    result = subprocess.run([
        'docker', 'compose', '--env-file', str(path), '--project-name', project,
        '-f', str(ROOT / 'compose.server.yaml'), '--profile', 'tools', 'config', '--format', 'json',
    ], env=environment, cwd=ROOT, capture_output=True, text=True)
    require(result.returncode == 0, 'Compose could not resolve server configuration; check the private settings and Compose installation.')
    validate(json.loads(result.stdout))
    print('Server configuration validated. No services started; no image pulled.')


if __name__ == '__main__':
    try:
        if len(sys.argv) in (4, 5) and sys.argv[1] == 'init':
            initialize(sys.argv[2], sys.argv[3], Path(sys.argv[4]) if len(sys.argv) == 5 else ROOT / '.env.server')
        elif sys.argv[1:] == ['check']:
            check()
        else:
            raise ValueError('Usage: config.py init ECR_DIGEST HOSTNAME [ENV_FILE] | check')
    except (ValueError, OSError, KeyError) as error:
        sys.exit(str(error))
