// End-to-end tests run against the local WAMP site. WAMP must be running.
//   npx playwright test
import { defineConfig } from '@playwright/test';

export default defineConfig({
  testDir: './tests/e2e',
  testMatch: /.*\.spec\.mjs$/,
  timeout: 90_000,
  expect: { timeout: 10_000 },
  fullyParallel: false,
  workers: 1,               // tests share one database and rate limits
  retries: 0,
  reporter: [['list']],
  globalSetup: './tests/e2e/global-setup.mjs',
  globalTeardown: './tests/e2e/global-setup.mjs',
  use: {
    baseURL: process.env.BASE || 'http://localhost/gravensoft/',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  outputDir: './tests/e2e/.results',
});
