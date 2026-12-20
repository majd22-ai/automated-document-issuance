// @ts-check
import { test, expect } from '@playwright/test';
import path from 'node:path';
import fs from 'node:fs';

const BASE_URL = 'http://127.0.0.1:8017';
const SHOT_DIR = path.resolve(process.cwd(), 'docs', 'e2e-2026-12-20');
fs.mkdirSync(SHOT_DIR, { recursive: true });

const DEMO_DOCS = [
  { code: 'identity', num: 'DEMO-ID-2026-0001', token: '1'.repeat(64) },
  { code: 'passport', num: 'DEMO-PASS-2026-0001', token: '2'.repeat(64) },
  { code: 'driving_license', num: 'DEMO-LIC-2026-0001', token: '3'.repeat(64) },
  { code: 'birth_certificate', num: 'DEMO-BC-2026-0001', token: '4'.repeat(64) },
];

function trackProblems(page) {
  const problems = { consoleErrors: [], pageErrors: [], failedResponses: [] };
  page.on('console', (msg) => {
    if (msg.type() === 'error' && !msg.text().includes('favicon')) problems.consoleErrors.push(msg.text());
  });
  page.on('pageerror', (err) => problems.pageErrors.push(err.message));
  page.on('response', (res) => {
    if (res.url().startsWith(BASE_URL) && !res.url().includes('favicon') && res.status() >= 400) {
      problems.failedResponses.push(`${res.status()} ${res.url()}`);
    }
  });
  return problems;
}

async function loginWeb(page, id, pass) {
  await page.goto('/login', { waitUntil: 'networkidle' });
  await page.getByLabel('مُعرّف الدخول', { exact: true }).fill(id);
  await page.getByLabel('كلمة المرور', { exact: true }).fill(pass);
  await Promise.all([
    page.waitForLoadState('networkidle'),
    page.getByRole('button', { name: 'دخول', exact: true }).click(),
  ]);
  await expect(page).not.toHaveURL(/\/login$/);
}

test.describe('defense demo accounts, 4 PDFs, and QR verify portal', () => {
  test.beforeEach(({}, testInfo) => {
    test.skip(testInfo.project.name !== 'chromium', 'Runs once on Desktop + explicit Mobile check.');
    test.setTimeout(90000);
  });

  test('1. all 4 demo accounts can authenticate into their portals', async ({ browser }) => {
    for (const [role, id, pass, urlRe] of [
      ['admin', 'demo_admin@e-issuance.local', 'DemoAdmin123!', /\/admin\/dashboard/],
      ['employee', 'demo_employee@e-issuance.local', 'DemoEmp123!', /\/employee\/dashboard/],
      ['citizen', 'demo_citizen@e-issuance.local', 'DemoCitizen123!', /\/citizen\/dashboard/],
    ]) {
      const ctx = await browser.newContext();
      const page = await ctx.newPage();
      const problems = trackProblems(page);
      await loginWeb(page, id, pass);
      await expect(page, role).toHaveURL(urlRe);
      expect(problems.pageErrors, role).toEqual([]);
      expect(problems.consoleErrors, role).toEqual([]);
      expect(problems.failedResponses, role).toEqual([]);
      await ctx.close();
    }

    // Postal collector separate guard
    const pCtx = await browser.newContext();
    const pPage = await pCtx.newPage();
    const pProb = trackProblems(pPage);
    await pPage.goto('/postal/login', { waitUntil: 'networkidle' });
    await pPage.locator('#username').fill('demo_postal');
    await pPage.locator('#password').fill('DemoPostal123!');
    await Promise.all([
      pPage.waitForLoadState('networkidle'),
      pPage.getByRole('button', { name: 'تسجيل الدخول' }).click(),
    ]);
    await expect(pPage).toHaveURL(/\/postal$/);
    expect(pProb.pageErrors).toEqual([]);
    expect(pProb.consoleErrors).toEqual([]);
    expect(pProb.failedResponses).toEqual([]);
    await pCtx.close();
  });

  test('2. all 4 issued document types download valid PDFs and pass QR /verify/{token}', async ({ browser }) => {
    const ctx = await browser.newContext();
    const page = await ctx.newPage();
    const problems = trackProblems(page);

    await loginWeb(page, 'demo_citizen@e-issuance.local', 'DemoCitizen123!');
    await page.goto('/citizen/documents', { waitUntil: 'networkidle' });
    await page.screenshot({ path: path.join(SHOT_DIR, 'demo-citizen-4-documents.png'), fullPage: true });

    for (const doc of DEMO_DOCS) {
      await expect(page.locator('main')).toContainText(doc.num);
      const docLink = page.locator('a', { hasText: doc.num }).first();
      const href = await docLink.getAttribute('href');
      expect(href, `Missing link for ${doc.num}`).toBeTruthy();

      const dlHref = href.replace(/\/$/, '') + '/download';
      const pdfRes = await page.request.get(dlHref);
      expect(pdfRes.status(), `PDF download status for ${doc.num}`).toBe(200);
      const buf = await pdfRes.body();
      expect(buf.subarray(0, 5).toString('ascii'), `PDF magic header for ${doc.num}`).toBe('%PDF-');
      expect(buf.length, `PDF byte size for ${doc.num}`).toBeGreaterThan(5000);
    }

    // Digital wallet with QR codes
    const walletRes = await page.goto('/citizen/digital-documents', { waitUntil: 'networkidle' });
    expect(walletRes.status()).toBe(200);
    await page.screenshot({ path: path.join(SHOT_DIR, 'demo-digital-wallet.png'), fullPage: true });

    // Public QR verification portal for all 4 tokens + document numbers
    for (const doc of DEMO_DOCS) {
      const res = await page.goto(`/verify/${doc.token}`, { waitUntil: 'networkidle' });
      expect(res.status(), `/verify/${doc.code}`).toBe(200);
      await expect(page.locator('main')).toContainText(doc.num);
    }
    await page.screenshot({ path: path.join(SHOT_DIR, 'demo-verify-birth-certificate.png'), fullPage: true });

    // Mobile 390x844 check on /verify/{token}
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(`/verify/${DEMO_DOCS[0].token}`, { waitUntil: 'networkidle' });
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    expect(overflow).toBeLessThanOrEqual(2);
    await page.screenshot({ path: path.join(SHOT_DIR, 'mobile-demo-verify-identity.png'), fullPage: true });

    expect(problems.pageErrors).toEqual([]);
    expect(problems.consoleErrors).toEqual([]);
    expect(problems.failedResponses).toEqual([]);
    await ctx.close();
  });
});
