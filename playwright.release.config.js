import { defineConfig } from '@playwright/test';
import { execFileSync } from 'node:child_process';

// Refuse to run shopping mutations unless the matching isolated CI app is present.
execFileSync('bash', ['scripts/ci/release.sh', 'guard'], { stdio: 'pipe' });

export default defineConfig({
    fullyParallel: false,
    workers: 1,
    timeout: 60000,
    outputDir: 'test-results/release',
    reporter: [['list'], ['html', { outputFolder: 'playwright-report/release', open: 'never' }]],
    use: {
        baseURL: `http://127.0.0.1:${process.env.RELEASE_HTTP_PORT || '18080'}`,
        browserName: 'chromium',
        trace: 'retain-on-failure',
    },
    projects: [
        { name: 'desktop', testDir: './tests/Browser', use: { viewport: { width: 1280, height: 800 } } },
        { name: 'mobile', testDir: './tests/Browser', use: { viewport: { width: 390, height: 844 } } },
        { name: 'background', testDir: './tests/Release', dependencies: ['desktop', 'mobile'] },
    ],
    // The prebuilt release is already running: never start the host test server
    // or reset its database from this configuration.
});
