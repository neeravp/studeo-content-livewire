import { defineConfig, devices } from '@playwright/test';

import { port } from './tests/browser/support/host.mjs';

export default defineConfig({
    testDir: 'tests/browser',
    testMatch: '**/*.test.mjs',
    outputDir: 'build/test-results',
    forbidOnly: true,
    retries: 0,
    workers: Number(process.env.STUDEO_WORKERS || 1),
    reporter: 'list',
    use: { headless: true, baseURL: `http://127.0.0.1:${port}`, trace: 'retain-on-failure' },
    projects: [
        { name: 'chromium', use: { ...devices['Desktop Chrome'] } },
        { name: 'firefox', use: { ...devices['Desktop Firefox'] } },
        { name: 'webkit', use: { ...devices['Desktop Safari'] } },
    ],
    webServer: {
        command: 'node tests/browser/support/serve.mjs',
        url: `http://127.0.0.1:${port}/content-livewire-gallery`,
        reuseExistingServer: false,
        timeout: 180000,
        stdout: 'ignore',
        stderr: 'pipe',
    },
});
