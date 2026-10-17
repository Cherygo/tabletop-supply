import { defineConfig } from '@playwright/test';
export default defineConfig({
    testDir: './tests/Browser',
    fullyParallel: false,
    workers: 1,
    timeout: 60000,
    use: { baseURL: 'http://127.0.0.1:8002', browserName: 'chromium', trace: 'retain-on-failure' },
    projects: [
        { name: 'desktop', use: { viewport: { width: 1280, height: 800 } } },
        { name: 'mobile', use: { viewport: { width: 390, height: 844 } } },
    ],
    webServer: { command: 'bash scripts/browser-test-server.sh', url: 'http://127.0.0.1:8002/up', reuseExistingServer: false, timeout: 120000 },
});
