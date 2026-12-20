// @ts-check
import { test, expect } from '@playwright/test';
import path from 'node:path';
import fs from 'node:fs';

const BASE_URL = 'http://127.0.0.1:8017';
const SHOT_DIR = path.resolve(process.cwd(), 'docs', 'e2e-2026-12-20');
fs.mkdirSync(SHOT_DIR, { recursive: true });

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

function assertClean(problems, label) {
  expect(problems.pageErrors, `${label} pageErrors`).toEqual([]);
  expect(problems.consoleErrors, `${label} consoleErrors`).toEqual([]);
  expect(problems.failedResponses, `${label} failedResponses`).toEqual([]);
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

async function shot(page, name) {
  await page.screenshot({ path: path.join(SHOT_DIR, name), fullPage: true });
}

test.describe.serial('closure E2E verification journeys', () => {
  test.beforeEach(({}, testInfo) => {
    test.skip(testInfo.project.name !== 'chromium', 'Closure journeys run once on desktop Chromium (with explicit mobile viewport check).');
    test.setTimeout(90000);
  });

  test('1. postal cash collection POST + receipt + double-collection block + input contrast fix', async ({ browser }) => {
    const ctx = await browser.newContext();
    const page = await ctx.newPage();
    const problems = trackProblems(page);

    await page.goto('/postal/login', { waitUntil: 'networkidle' });
    await page.locator('#username').fill('e2e_postal_collector');
    await page.locator('#password').fill('PostalTestPass123!');
    await Promise.all([
      page.waitForLoadState('networkidle'),
      page.getByRole('button', { name: 'تسجيل الدخول' }).click(),
    ]);
    await expect(page).toHaveURL(/\/postal$/);

    await page.goto('/postal/collections', { waitUntil: 'networkidle' });
    // Verify UI Fix #2: crisp visible border & white background on #invoice-search
    const inputStyle = await page.locator('#invoice-search').evaluate((el) => {
      const s = getComputedStyle(el);
      return { bg: s.backgroundColor, borderColor: s.borderColor, borderWidth: s.borderTopWidth };
    });
    expect(inputStyle.bg).toBe('rgb(255, 255, 255)');
    expect(parseFloat(inputStyle.borderWidth)).toBeGreaterThanOrEqual(1);
    await shot(page, 'desktop-postal-collections-fixed.png');

    // Search for the seeded due invoice INV-E2E-POST-2026
    await page.locator('#invoice-search').fill('INV-E2E-POST-2026');
    await Promise.all([
      page.waitForLoadState('networkidle'),
      page.getByRole('button', { name: /بحث/ }).click(),
    ]);
    await expect(page.locator('#postal-collection-form')).toBeVisible();
    await page.locator('input[name="cash_received"]').check();
    await page.getByRole('button', { name: 'تأكيد التحصيل وإصدار السند' }).click();
    await Promise.all([
      page.waitForLoadState('networkidle'),
      page.locator('#postal-cash-confirmation button', { hasText: 'تأكيد التحصيل' }).click(),
    ]);

    // Verify receipt issued
    await expect(page.locator('main')).toContainText('تم السداد');
    await expect(page.locator('main')).toContainText('POST-');
    await shot(page, 'desktop-postal-collected.png');

    // Verify double-collection is prevented on re-search
    await page.goto('/postal/collections?invoice=INV-E2E-POST-2026', { waitUntil: 'networkidle' });
    await expect(page.locator('#postal-collection-form')).toHaveCount(0);
    await expect(page.locator('main')).toContainText('لا تستلم النقد مرة أخرى');

    assertClean(problems, 'postal-collection-e2e');
    await ctx.close();
  });

  test('2. interactive fingerprint reception drawer journey', async ({ browser }) => {
    const ctx = await browser.newContext();
    const page = await ctx.newPage();
    const problems = trackProblems(page);

    await loginWeb(page, 'e2e_employee@test.local', 'EmpTestPass123!');
    await page.goto('/employee/dashboard', { waitUntil: 'networkidle' });

    // Open the floating operations tools drawer
    await page.locator('.operations-tools-launcher').click();
    await expect(page.locator('#operations-tools')).toBeVisible();
    await page.locator('[data-ops-view-button="fingerprint"]').click();
    await expect(page.locator('#fingerprint-reference')).toBeVisible();

    await page.locator('#fingerprint-reference').fill('E2E-IDREN-CLOSURE-01');
    await page.locator('[data-fingerprint-search] button[type="submit"]').click();
    await expect(page.locator('[data-ops-fingerprint-fragment]')).toContainText('E2E-IDREN-CLOSURE-01');
    // Click 'عرض' to load the interactive form details inside the drawer
    const viewBtn = page.locator('[data-ops-fingerprint-fragment] a, [data-ops-fingerprint-fragment] button', { hasText: 'عرض' }).first();
    if (await viewBtn.isVisible()) {
      await viewBtn.click();
      await page.waitForTimeout(800);
    }
    await shot(page, 'desktop-fingerprint-drawer.png');

    // Execute the simple visit checks OR arrival confirmation interactively
    const simpleForm = page.locator('[data-simple-identity-visit]');
    if (await simpleForm.count()) {
      for (const cb of await simpleForm.locator('input[type="checkbox"]').all()) {
        await cb.check();
      }
      await simpleForm.getByRole('button', { name: 'موافق' }).click();
      await page.waitForTimeout(1500);
      await shot(page, 'desktop-fingerprint-after.png');
    } else {
      const arrivalSummary = page.locator('details summary', { hasText: 'تسجيل حضور المواطن' });
      if (await arrivalSummary.count()) {
        await arrivalSummary.click();
        await shot(page, 'desktop-fingerprint-arrival-open.png');
      }
    }

    assertClean(problems, 'fingerprint-drawer-e2e');
    await ctx.close();
  });

  test('3. linked mock registration full 3-step flow (no CAPTCHA bypass)', async ({ browser }) => {
    const ctx = await browser.newContext();
    const page = await ctx.newPage();
    const problems = trackProblems(page);

    await page.goto('/register', { waitUntil: 'networkidle' });
    await page.locator('input[name="identity_path"][value="has_identity"]').check();
    await page.locator('#linked-name').fill('يوسف خالد سالم الاختباري');
    await page.locator('#linked-national_id').fill('98123456789');
    await page.locator('#linked-email').fill('e2e_reg_closure@test.local');
    await page.locator('#linked-phone').fill('775551234');
    await page.locator('input[name="terms"]').check();
    await Promise.all([
      page.waitForLoadState('networkidle'),
      page.getByRole('button', { name: 'التحقق من السجل والمتابعة' }).click(),
    ]);

    // Step 2: local mock OTP preview dialog (CITIZEN_MOCK_SYSTEMS=true)
    const otpInput = page.locator('#linked-code');
    if (await otpInput.isVisible()) {
      const openDialogBtn = page.locator('[data-dialog-open="linked-otp-preview"]');
      if (await openDialogBtn.isVisible()) {
        const dialog = page.locator('#linked-otp-preview');
        if (!(await dialog.evaluate((d) => d.open))) await openDialogBtn.click();
      }
      const otpVal = await page.locator('#linked-otp-preview [data-copy-value]').inputValue();
      expect(otpVal).toMatch(/^\d{6}$/);
      await shot(page, 'desktop-linked-reg-step2-otp.png');

      const closeBtn = page.locator('#linked-otp-preview button[aria-label="إغلاق"]');
      if (await closeBtn.isVisible()) await closeBtn.click();
      await otpInput.fill(otpVal);
      await Promise.all([
        page.waitForLoadState('networkidle'),
        page.getByRole('button', { name: 'تحقق وانتقل لكلمة المرور' }).click(),
      ]);

      // Step 3: username & password
      await expect(page.locator('#linked-username')).toBeVisible();
      await page.locator('#linked-username').fill('yousef_e2e');
      await page.locator('#linked-password').fill('YousefPass123!');
      await page.locator('#linked-password_confirmation').fill('YousefPass123!');
      await shot(page, 'desktop-linked-reg-step3-password.png');
      await Promise.all([
        page.waitForLoadState('networkidle'),
        page.getByRole('button', { name: 'إنشاء الحساب والانتقال لتسجيل الدخول' }).click(),
      ]);
      await expect(page).toHaveURL(/\/login/);

      // Verify login with the newly registered account (redirects to /citizen/account/status or /citizen/dashboard)
      await loginWeb(page, 'yousef_e2e', 'YousefPass123!');
      await expect(page).toHaveURL(/\/citizen\/(dashboard|account\/status)/);
      await shot(page, 'desktop-linked-reg-dashboard.png');
    } else {
      await shot(page, 'desktop-linked-reg-step1-result.png');
      throw new Error('Linked mock registration did not advance to step 2 OTP screen.');
    }

    assertClean(problems, 'linked-registration-e2e');
    await ctx.close();
  });

  test('4. verify UI/UX fixes on desktop admin reports & mobile citizen dashboard (390x844)', async ({ browser }) => {
    // Desktop: admin reports must show Arabic 'مستحقة' instead of raw 'due'
    const dCtx = await browser.newContext();
    const dPage = await dCtx.newPage();
    const dProb = trackProblems(dPage);
    await loginWeb(dPage, 'e2e_admin@test.local', 'AdminTestPass123!');
    await dPage.goto('/admin/reports', { waitUntil: 'networkidle' });
    const chargeTable = dPage.locator('article.card', { hasText: 'الرسوم المنشأة في الفترة بحسب الحالة' });
    await expect(chargeTable).toBeVisible();
    await expect(chargeTable).toContainText('مستحقة');
    expect(await chargeTable.innerText()).not.toMatch(/\bdue\b/i);
    await shot(dPage, 'desktop-admin-reports-fixed.png');
    assertClean(dProb, 'ui-fix-admin-reports');
    await dCtx.close();

    // Mobile 390x844: floating launcher is docked statically with zero overlap
    const mCtx = await browser.newContext({ viewport: { width: 390, height: 844 } });
    const mPage = await mCtx.newPage();
    const mProb = trackProblems(mPage);
    await loginWeb(mPage, 'e2e_citizen@test.local', 'CitizenPass123!');
    await mPage.goto('/citizen/dashboard', { waitUntil: 'networkidle' });
    const pos = await mPage.locator('.operations-tools-launcher').evaluate((el) => getComputedStyle(el).position);
    expect(pos).toBe('static');
    const overflow = await mPage.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    expect(overflow).toBeLessThanOrEqual(2);
    await shot(mPage, 'mobile-citizen-dashboard-fixed.png');
    assertClean(mProb, 'ui-fix-mobile-launcher');
    await mCtx.close();
  });
});
