// @ts-check
import { test, expect } from '@playwright/test';

/**
 * Phase 0.5 smoke tests against the real Laravel application.
 * Public pages only: no login submission, no database writes,
 * no mock credentials, and no external services.
 */
function trackBrowserProblems(page) {
  const captured = {
    consoleErrors: [],
    pageErrors: [],
    failedSameOriginResponses: [],
  };

  page.on('console', (message) => {
    if (message.type() !== 'error') return;
    const text = message.text();
    // A missing favicon is not an application JavaScript error.
    if (text.includes('favicon')) return;
    captured.consoleErrors.push(text);
  });

  page.on('pageerror', (error) => {
    captured.pageErrors.push(error.message);
  });

  page.on('response', (response) => {
    const url = response.url();
    if (!url.startsWith('http://127.0.0.1:8017')) return;
    if (url.includes('favicon')) return;
    if (response.status() >= 400) {
      captured.failedSameOriginResponses.push(`${response.status()} ${url}`);
    }
  });

  return captured;
}

test.describe('public smoke tests', () => {
  test('home page loads real content', async ({ page }, testInfo) => {
    const problems = trackBrowserProblems(page);

    const response = await page.goto('/');
    expect(response, 'home navigation should produce a response').not.toBeNull();
    expect(response.status()).toBe(200);

    await expect(page).toHaveTitle(/منصة الإصدار الآلي/);
    await expect(page.getByRole('main')).toBeVisible();
    // The page banner heading renders before <main> in the shared layout.
    await expect(page.locator('h1:visible').first()).toBeVisible();

    await page.screenshot({ path: testInfo.outputPath('home.png') });

    expect(problems.pageErrors).toEqual([]);
    expect(problems.consoleErrors).toEqual([]);
    expect(problems.failedSameOriginResponses).toEqual([]);
  });

  test('login page loads its form without submitting it', async ({ page }, testInfo) => {
    const problems = trackBrowserProblems(page);

    const response = await page.goto('/login');
    expect(response, 'login navigation should produce a response').not.toBeNull();
    expect(response.status()).toBe(200);

    await expect(page).toHaveTitle(/تسجيل الدخول/);
    await expect(page.locator('form.auth-form')).toBeVisible();

    const identifier = page.getByLabel('مُعرّف الدخول', { exact: true });
    const password = page.getByLabel('كلمة المرور', { exact: true });

    await expect(identifier).toBeVisible();
    await expect(identifier).toBeEnabled();
    await expect(password).toBeVisible();
    await expect(password).toBeEnabled();
    await expect(page.getByRole('button', { name: 'دخول', exact: true })).toBeVisible();

    await page.screenshot({ path: testInfo.outputPath('login.png') });

    expect(problems.pageErrors).toEqual([]);
    expect(problems.consoleErrors).toEqual([]);
    expect(problems.failedSameOriginResponses).toEqual([]);
  });

  test('public pages have no unjustified horizontal overflow', async ({ page }) => {
    for (const path of ['/', '/login']) {
      await page.goto(path);
      const overflow = await page.evaluate(
        () => document.documentElement.scrollWidth - document.documentElement.clientWidth,
      );
      expect(overflow, `${path} horizontal overflow`).toBeLessThanOrEqual(1);
    }
  });
});
