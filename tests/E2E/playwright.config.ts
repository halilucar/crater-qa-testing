import fs from 'fs';
import path from 'path';
import { defineConfig, devices } from '@playwright/test';

function resolvePhpBin(): string {
  if (process.env.CRATER_PHP_BIN && fs.existsSync(process.env.CRATER_PHP_BIN)) {
    return process.env.CRATER_PHP_BIN;
  }
  const portableWin = path.resolve(__dirname, '../../../crater-tools/php81/php.exe');
  if (fs.existsSync(portableWin)) {
    return portableWin;
  }
  return 'php';
}

const phpBin = resolvePhpBin();

export default defineConfig({
  testDir: './tests',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  timeout: 60000,
  expect: {
    timeout: 12000,
  },
  reporter: [
    ['list'],
    ['html', { open: 'never', outputFolder: 'playwright-report' }],
    ['json', { outputFile: 'test-results/results.json' }],
  ],
  use: {
    baseURL: 'http://127.0.0.1:8000',
    viewport: { width: 1440, height: 900 },
    trace: 'on',
    video: 'on',
    screenshot: 'on',
    acceptDownloads: true,
    actionTimeout: 15000,
    navigationTimeout: 30000,
  },
  projects: [
    {
      name: 'UI & E2E Tests',
      testMatch: /.*\.ui\.spec\.ts/,
      use: { ...devices['Desktop Chrome'], viewport: { width: 1440, height: 900 } },
    },
    {
      name: 'System & Lifecycle Tests',
      testMatch: /.*\.system\.spec\.ts/,
      use: { ...devices['Desktop Chrome'], viewport: { width: 1440, height: 900 } },
    },
  ],
  webServer: {
    command: `"${phpBin}" ../../artisan serve --host=127.0.0.1 --port=8000`,
    url: 'http://127.0.0.1:8000/api/ping',
    reuseExistingServer: true,
    timeout: 30000,
  },
});
