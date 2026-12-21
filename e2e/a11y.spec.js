// @ts-check
import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

async function loginWeb(page, id, pass) {
  await page.goto('/login', { waitUntil: 'networkidle' });
  await page.getByLabel('مُعرّف الدخول', { exact: true }).fill(id);
  await page.getByLabel('كلمة المرور', { exact: true }).fill(pass);
  await Promise.all([
    page.waitForLoadState('networkidle'),
    page.getByRole('button', { name: 'دخول', exact: true }).click(),
  ]);
}

async function scan(page, name) {
  const results = await new AxeBuilder({ page })
    .withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa'])
    .analyze();
  const byImpact = { critical: 0, serious: 0, moderate: 0, minor: 0 };
  for (const v of results.violations) {
    const k = v.impact || 'minor';
    byImpact[k] = (byImpact[k] || 0) + 1;
    console.log(`[A11Y][${name}] ${k.toUpperCase()} ${v.id}: ${v.help} (${v.nodes.length} nodes)`);
  }
  console.log(`[A11Y-SUMMARY][${name}] critical=${byImpact.critical} serious=${byImpact.serious} moderate=${byImpact.moderate} minor=${byImpact.minor}`);
  expect(byImpact.critical, `${name} critical a11y violations`).toBe(0);
  expect(byImpact.serious, `${name} serious a11y violations`).toBe(0);
}

test.describe('WCAG 2.2 AA automated accessibility audit (11 key pages)', () => {
  test.beforeEach(({}, testInfo) => {
    test.skip(testInfo.project.name !== 'chromium', 'A11y audit runs on desktop Chromium.');
    test.setTimeout(120000);
  });

  test('audit public, citizen, employee, admin, and postal pages', async ({ browser }) => {
    // Public pages (5)
    const pubCtx = await browser.newContext();
    const pub = await pubCtx.newPage();
    for (const [label, url] of [
      ['home', '/'],
      ['e-services', '/e-services'],
      ['login', '/login'],
      ['register', '/register'],
      ['verify', '/verify'],
    ]) {
      await pub.goto(url, { waitUntil: 'networkidle' });
      await scan(pub, label);
    }
    await pubCtx.close();

    // Citizen pages (2)
    const cCtx = await browser.newContext();
    const cPage = await cCtx.newPage();
    await loginWeb(cPage, 'demo_citizen@e-issuance.local', 'DemoCitizen123!');
    await cPage.goto('/citizen/dashboard', { waitUntil: 'networkidle' });
    await scan(cPage, 'citizen-dashboard');
    await cPage.goto('/citizen/documents', { waitUntil: 'networkidle' });
    await scan(cPage, 'citizen-documents');
    await cPage.goto('/citizen/appointments', { waitUntil: 'networkidle' });
    await cPage.waitForSelector('.ux-calendar .ux-cal-grid', { timeout: 10000 });
    await scan(cPage, 'citizen-appointments');
    await cCtx.close();

    // Employee page (1)
    const eCtx = await browser.newContext();
    const ePage = await eCtx.newPage();
    await loginWeb(ePage, 'demo_employee@e-issuance.local', 'DemoEmp123!');
    await ePage.goto('/employee/dashboard', { waitUntil: 'networkidle' });
    await scan(ePage, 'employee-dashboard');
    await eCtx.close();

    // Admin page (1)
    const aCtx = await browser.newContext();
    const aPage = await aCtx.newPage();
    await loginWeb(aPage, 'demo_admin@e-issuance.local', 'DemoAdmin123!');
    await aPage.goto('/admin/reports', { waitUntil: 'networkidle' });
    await scan(aPage, 'admin-reports');
    await aCtx.close();

    // Postal page (1)
    const pCtx = await browser.newContext();
    const pPage = await pCtx.newPage();
    await pPage.goto('/postal/login', { waitUntil: 'networkidle' });
    await scan(pPage, 'postal-login');
    await pCtx.close();
  });

  test('keyboard navigation, RTL landmarks, password strength meter, and appointments calendar', async ({ browser }) => {
    const ctx = await browser.newContext();
    const page = await ctx.newPage();
    const errors = [];
    page.on('pageerror', err => errors.push(err.message));

    // 1. Landmarks, RTL, skip-link focus & Escape dropdown close on homepage
    await page.goto('/', { waitUntil: 'networkidle' });
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await expect(page.locator('html')).toHaveAttribute('lang', 'ar');
    await expect(page.locator('header').first()).toBeVisible();
    await expect(page.locator('nav').first()).toBeVisible();
    await expect(page.locator('main#main-content')).toBeVisible();
    await expect(page.locator('footer').first()).toBeVisible();

    await page.keyboard.press('Tab');
    const focusedHref = await page.evaluate(() => document.activeElement?.getAttribute('href'));
    expect(focusedHref).toBe('#main-content');

    const dropdownBtn = page.locator('.gov-nav-dropdown > button').first();
    if (await dropdownBtn.isVisible()) {
      await dropdownBtn.click();
      await expect(dropdownBtn).toHaveAttribute('aria-expanded', 'true');
      await page.keyboard.press('Escape');
      await expect(dropdownBtn).toHaveAttribute('aria-expanded', 'false');
    }

    // 2. Live password strength meter on /reset-password (new-password field)
    await page.goto('/reset-password/demo-token?email=demo_citizen@e-issuance.local', { waitUntil: 'networkidle' });
    const pwInput = page.locator('input[type="password"][autocomplete="new-password"]').first();
    await expect(pwInput).toBeVisible();
    const meter = page.locator('.ux-pw-meter').first();
    const meterLabel = meter.locator('.ux-pw-meter__label');
    await expect(meter).toBeVisible();

    await pwInput.fill('abc');
    await expect(meter).toHaveAttribute('data-level', '1');
    await expect(meterLabel).toHaveText('ضعيفة');

    await pwInput.fill('Abc12345');
    await expect(meter).toHaveAttribute('data-level', '3');
    await expect(meterLabel).toHaveText('جيدة');

    await pwInput.fill('Abc@12345');
    await expect(meter).toHaveAttribute('data-level', '4');
    await expect(meterLabel).toHaveText('قوية');

    // 3. Visual monthly calendar interaction on /citizen/appointments (real portal)
    await loginWeb(page, 'demo_citizen@e-issuance.local', 'DemoCitizen123!');
    await page.goto('/citizen/appointments', { waitUntil: 'networkidle' });
    await expect(page.locator('.ux-calendar .ux-cal-grid')).toBeVisible();
    const calDay = page.locator('.ux-cal-day').first();
    const expectedDate = await calDay.getAttribute('data-cal-date');
    await calDay.click();
    await expect(page.locator('.ux-cal-summary')).toContainText(expectedDate || '');

    // 4. Visual monthly calendar interaction on /appointments/book (interactive demo)
    await page.goto('/appointments/book', { waitUntil: 'networkidle' });
    const demoToggle = page.locator('details summary').first();
    if (await demoToggle.isVisible()) {
      await demoToggle.click();
    }
    await expect(page.locator('.pd-calendar')).toBeVisible();
    const availableDay = page.locator('.pd-cal-day:not([disabled])').first();
    const demoDate = await availableDay.getAttribute('data-cal-date');
    await availableDay.click();
    await expect(page.locator('#pd-book input[name="date"]')).toHaveValue(demoDate || '');

    expect(errors, 'Zero runtime JS page errors').toEqual([]);
    await ctx.close();
  });
});
