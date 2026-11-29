import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
    testDir: './tests/E2E',
    fullyParallel: false,
    forbidOnly: true,
    retries: 0,
    reporter: [['list'], ['html', { open: 'never', outputFolder: 'storage/test-results/playwright-report' }]],
    outputDir: 'storage/test-results/playwright',
    use: {
        baseURL: process.env.FAMILY_CHRONICLES_BASE_URL || 'http://127.0.0.1:18080',
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
        video: 'retain-on-failure',
    },
    projects: [
        { name: 'desktop-chromium', use: { ...devices['Desktop Chrome'] } },
        { name: 'mobile-chromium', use: { ...devices['Pixel 7'] } },
    ],
});
