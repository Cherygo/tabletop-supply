"""Offline configuration safety checks; Docker Compose required, daemon optional."""
import importlib.util
import json
import os
from pathlib import Path
import subprocess
import tempfile
import unittest

ROOT = Path(__file__).resolve().parents[2]
spec = importlib.util.spec_from_file_location('server_config', ROOT / 'scripts/server/config.py')
server = importlib.util.module_from_spec(spec)
spec.loader.exec_module(server)


class ServerConfigurationTest(unittest.TestCase):
    def setUp(self):
        self.directory = tempfile.TemporaryDirectory()
        self.addCleanup(self.directory.cleanup)
        self.path = Path(self.directory.name) / 'server.env'
        self.image = server.REPOSITORY + '@sha256:' + 'a' * 64
        server.initialize(self.image, 'shop.example.test', self.path)
        self.environment = os.environ.copy()
        for line in (ROOT / '.env.server.example').read_text().splitlines():
            if line and not line.startswith('#') and '=' in line:
                self.environment.pop(line.split('=', 1)[0], None)
        self.environment.update(SERVER_ENV_FILE=str(self.path), SERVER_PROJECT='tabletop-server-config-test')
        result = subprocess.run([
            'docker', 'compose', '--env-file', str(self.path), '-p', 'tabletop-server-config-test',
            '-f', str(ROOT / 'compose.server.yaml'), '--profile', 'tools', 'config', '--format', 'json',
        ], env=self.environment, capture_output=True, text=True, check=True)
        self.config = json.loads(result.stdout)

    def test_valid_configuration_and_private_stable_secrets(self):
        server.validate(self.config)
        before = self.path.read_bytes()
        with self.assertRaises(FileExistsError):
            server.initialize(self.image, 'shop.example.test', self.path)
        self.assertEqual(before, self.path.read_bytes())
        self.assertEqual(0, self.path.stat().st_mode & 0o077)
        result = subprocess.run(['python3', str(ROOT / 'scripts/server/config.py'), 'check'], env=self.environment, capture_output=True, text=True)
        self.assertEqual(0, result.returncode, result.stderr)
        self.assertNotIn('base64:', result.stdout)

    def test_tags_and_mismatched_process_images_are_rejected(self):
        self.config['services']['web']['image'] = server.REPOSITORY + ':latest'
        with self.assertRaises(ValueError):
            server.validate(self.config)
        self.config['services']['web']['image'] = self.image
        self.config['services']['worker']['image'] = server.REPOSITORY + '@sha256:' + 'b' * 64
        with self.assertRaises(ValueError):
            server.validate(self.config)

    def test_exposed_database_and_inbox_are_rejected(self):
        for name, port in [('postgres', 5432), ('mailpit', 8025), ('web', 8080)]:
            with self.subTest(service=name):
                self.config['services'][name]['ports'] = [{'target': port, 'published': str(port)}]
                with self.assertRaises(ValueError):
                    server.validate(self.config)
                del self.config['services'][name]['ports']

    def test_proxy_address_must_match_application_trust(self):
        self.config['services']['web']['environment']['TRUSTED_PROXIES'] = '*'
        with self.assertRaises(ValueError):
            server.validate(self.config)

    def test_web_address_cannot_collide_with_proxy_or_leave_the_subnet(self):
        for address in ('172.29.110.2', '172.29.110.0', '172.29.110.15', '172.29.111.3'):
            with self.subTest(address=address):
                self.config['services']['web']['networks']['ingress']['ipv4_address'] = address
                with self.assertRaises(ValueError):
                    server.validate(self.config)

    def test_development_project_and_readable_secrets_are_rejected(self):
        self.environment['SERVER_PROJECT'] = 'tabletop-release'
        command = ['python3', str(ROOT / 'scripts/server/config.py'), 'check']
        self.assertNotEqual(0, subprocess.run(command, env=self.environment, capture_output=True).returncode)
        self.environment['SERVER_PROJECT'] = 'tabletop-server-config-test'
        self.path.chmod(0o644)
        self.assertNotEqual(0, subprocess.run(command, env=self.environment, capture_output=True).returncode)

    def test_hostname_injection_and_missing_key_are_rejected(self):
        with self.assertRaises(ValueError):
            server.initialize(self.image, 'https://shop.example.test/extra', self.path)
        self.config['services']['web']['environment']['APP_KEY'] = ''
        with self.assertRaises(ValueError):
            server.validate(self.config)


if __name__ == '__main__':
    unittest.main()
