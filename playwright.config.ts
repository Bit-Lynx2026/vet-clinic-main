import { defineConfig } from '@playwright/test';
export default defineConfig({
  testDir: './tests/e2e',
  timeout: 45000,
  use: { baseURL: process.env.BASE_URL, headless: true },
  reporter: 'list',
});
