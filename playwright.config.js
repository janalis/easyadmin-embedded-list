import { defineConfig, devices } from '@playwright/test';

// The test application runs under PHP's built-in server; `make e2e` prepares its database and assets first.
const port = process.env.APP_PORT || '8740';

export default defineConfig({
  testDir: 'tests/playwright',
  // Scenarios share one database: they run one at a time, and those that delete restore it.
  workers: 1,
  fullyParallel: false,
  forbidOnly: Boolean(process.env.CI),
  retries: process.env.CI ? 1 : 0,
  timeout: 30_000,
  expect: { timeout: 10_000 },
  reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : 'list',
  use: {
    ...devices['Desktop Chrome'],
    baseURL: `http://127.0.0.1:${port}`,
    httpCredentials: { username: 'admin', password: 'admin' },
    trace: 'retain-on-failure',
  },
  webServer: {
    command: `${process.env.PHP || 'php'} -S 127.0.0.1:${port} -t tests/Application/public tests/Application/public/index.php`,
    url: `http://127.0.0.1:${port}/admin`,
    reuseExistingServer: !process.env.CI,
    stdout: 'ignore',
    stderr: 'pipe',
    env: { APP_ENV: 'e2e', PHP_CLI_SERVER_WORKERS: '4' },
  },
});
