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
}

test.describe('WCAG 2.2 AA automated accessibility audit (10 key pages)', () => {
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
});
