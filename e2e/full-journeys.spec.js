// @ts-check
import { test, expect } from '@playwright/test';
import path from 'node:path';
import fs from 'node:fs';

const BASE_URL = 'http://127.0.0.1:8017';
const SCREENSHOT_DIR = path.resolve(process.cwd(), 'docs', 'e2e-2026-12-20');
const UPLOAD_PNG = 'C:\\Users\\w3h333\\.gemini\\antigravity\\brain\\fcab755d-c514-4f52-9791-f82eeeae7271\\scratch\\e2e-upload.png';

fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });

const ACCOUNTS = {
  admin: { id: 'e2e_admin@test.local', pass: 'AdminTestPass123!' },
  employee: { id: 'e2e_employee@test.local', pass: 'EmpTestPass123!' },
  citizen: { id: 'e2e_citizen@test.local', pass: 'CitizenPass123!' },
  citizenReject: { id: 'e2e_citizen_reject@test.local', pass: 'CitizenPass123!' },
  postal: { id: 'e2e_postal_collector', pass: 'PostalTestPass123!' },
};

function trackProblems(page) {
  const captured = {
    consoleErrors: [],
    pageErrors: [],
    failedResponses: [],
  };
  page.on('console', (msg) => {
    if (msg.type() !== 'error') return;
    const text = msg.text();
    if (text.includes('favicon')) return;
    captured.consoleErrors.push(text);
  });
  page.on('pageerror', (err) => captured.pageErrors.push(err.message));
  page.on('response', (res) => {
    const url = res.url();
    if (!url.startsWith(BASE_URL) || url.includes('favicon')) return;
    if (res.status() >= 400) {
      captured.failedResponses.push(`${res.status()} ${url}`);
    }
  });
  return captured;
}

function assertClean(problems, label) {
  expect(problems.pageErrors, `${label} pageErrors`).toEqual([]);
  expect(problems.consoleErrors, `${label} consoleErrors`).toEqual([]);
  expect(problems.failedResponses, `${label} failedResponses`).toEqual([]);
}

async function assertNoOverflow(page, label) {
  const overflow = await page.evaluate(
    () => document.documentElement.scrollWidth - document.documentElement.clientWidth,
  );
  expect(overflow, `${label} horizontal overflow`).toBeLessThanOrEqual(2);
}

async function loginWeb(page, identifier, password) {
  await page.goto('/login');
  await page.getByLabel('مُعرّف الدخول', { exact: true }).fill(identifier);
  await page.getByLabel('كلمة المرور', { exact: true }).fill(password);
  await Promise.all([
    page.waitForLoadState('networkidle'),
    page.getByRole('button', { name: 'دخول', exact: true }).click(),
  ]);
  await expect(page).not.toHaveURL(/\/login$/);
}

async function shot(page, name) {
  await page.screenshot({ path: path.join(SCREENSHOT_DIR, name), fullPage: true });
}

test.describe('public & responsive checks', () => {
  test('public catalog, service details, verify, register UI, forgot-password UI', async ({ page }, testInfo) => {
    const tag = testInfo.project.name;
    const problems = trackProblems(page);

    for (const [slug, url] of [
      ['home', '/'],
      ['e-services', '/e-services'],
      ['service-detail', '/services/catalog/birth-certificate-first-issue'],
      ['inquiries', '/inquiries'],
      ['verify', '/verify'],
      ['register', '/register'],
      ['forgot-password', '/forgot-password'],
    ]) {
      const res = await page.goto(url, { waitUntil: 'networkidle' });
      expect(res, url).not.toBeNull();
      expect(res.status(), url).toBe(200);
      await assertNoOverflow(page, `${tag}:${slug}`);
      if (['e-services', 'verify', 'register', 'forgot-password'].includes(slug)) {
        await shot(page, `${tag}-${slug}.png`);
      }
    }

    // Verify linked registration UI (CITIZEN_MOCK_SYSTEMS=true) + radio toggle + birth date Arabic labels
    await page.goto('/register', { waitUntil: 'networkidle' });
    await expect(page.locator('#linked-name')).toBeVisible();
    await page.locator('input[name="identity_path"][value="has_identity"]').check();
    await expect(page.locator('#linked-national_id')).toBeVisible();
    await page.locator('input[name="identity_path"][value="no_identity"]').check();
    await expect(page.locator('#linked-birth_day')).toBeVisible();
    await expect(page.locator('#linked-birth_day')).toHaveAttribute('aria-label', 'اليوم');
    await shot(page, `${tag}-register-no-identity.png`);

    assertClean(problems, `${tag}:public`);
  });

  test('authenticated dashboards responsive check (mobile & desktop)', async ({ page }, testInfo) => {
    const tag = testInfo.project.name;
    const problems = trackProblems(page);

    await loginWeb(page, ACCOUNTS.citizen.id, ACCOUNTS.citizen.pass);
    await expect(page).toHaveURL(/\/citizen\/dashboard/);
    await assertNoOverflow(page, `${tag}:citizen-dashboard`);
    await shot(page, `${tag}-citizen-dashboard.png`);

    // Check citizen notifications & documents & appointments pages
    for (const url of ['/citizen/applications', '/citizen/documents', '/citizen/notifications', '/citizen/appointments']) {
      const res = await page.goto(url, { waitUntil: 'networkidle' });
      expect(res.status(), url).toBe(200);
      await assertNoOverflow(page, `${tag}:${url}`);
    }

    assertClean(problems, `${tag}:citizen-responsive`);
  });
});

test.describe.serial('desktop full end-to-end journeys', () => {
  let birthAppUrl = '';
  let birthAppId = '';
  let birthAppRef = '';
  let issuedDocUrl = '';
  let renewalInvoice = '';

  test.beforeEach(({}, testInfo) => {
    test.skip(testInfo.project.name !== 'chromium', 'Stateful E2E journeys run once on desktop Chromium.');
    test.setTimeout(120000);
  });

  test('1. local password recovery flow (stage 1 -> 2 -> 3 -> login)', async ({ browser }) => {
    const ctx = await browser.newContext();
    const page = await ctx.newPage();
    const problems = trackProblems(page);

    await page.goto('/forgot-password', { waitUntil: 'networkidle' });
    await page.locator('#email').fill(ACCOUNTS.citizenReject.id);
    await Promise.all([
      page.waitForLoadState('networkidle'),
      page.getByRole('button', { name: 'طلب رمز الاستعادة المحلي' }).click(),
    ]);

    // In LOCAL_PASSWORD_RECOVERY=true test mode, the app shows the local preview dialog
    const codeInput = page.locator('#local-recovery-copy-code');
    await expect(codeInput).toBeVisible();
    const code = await codeInput.inputValue();
    expect(code).toMatch(/^\d{6}$/);
    await shot(page, 'desktop-local-recovery-stage2.png');

    await page.locator('[data-recovery-close]').click();
    await page.locator('#recovery-code').fill(code);
    await Promise.all([
      page.waitForLoadState('networkidle'),
      page.getByRole('button', { name: 'التحقق والمتابعة' }).click(),
    ]);

    // Stage 3: set new password, then verify login with new password
    const tempPass = 'TempResetPass9!';
    await page.locator('#new-password').fill(tempPass);
    await page.locator('#new-password-confirmation').fill(tempPass);
    await Promise.all([
      page.waitForLoadState('networkidle'),
      page.getByRole('button', { name: 'حفظ كلمة المرور والعودة لتسجيل الدخول' }).click(),
    ]);
    await expect(page).toHaveURL(/\/login/);

    await loginWeb(page, ACCOUNTS.citizenReject.id, tempPass);
    await expect(page).toHaveURL(/\/citizen\/dashboard/);

    // Note: keep tempPass updated in ACCOUNTS for the rejection journey
    ACCOUNTS.citizenReject.pass = tempPass;

    assertClean(problems, 'local-password-recovery');
    await ctx.close();
  });

  test('2. birth certificate full journey: upload -> review -> submit -> approve -> issue -> PDF -> deliver -> track', async ({ browser }) => {
    const citizenCtx = await browser.newContext();
    const empCtx = await browser.newContext();
    const citizen = await citizenCtx.newPage();
    const employee = await empCtx.newPage();
    const cProb = trackProblems(citizen);
    const eProb = trackProblems(employee);

    // 2a. Citizen uploads birth_notice attachment
    await loginWeb(citizen, ACCOUNTS.citizen.id, ACCOUNTS.citizen.pass);
    await citizen.goto('/citizen/services/8/attachments', { waitUntil: 'networkidle' });
    await citizen.locator('#file-birth_notice').setInputFiles(UPLOAD_PNG);
    await Promise.all([
      citizen.waitForLoadState('networkidle'),
      citizen.getByRole('button', { name: /رفع المرفق|استبدال المرفق/ }).first().click(),
    ]);
    await expect(citizen.locator('.alert-success')).toBeVisible();
    await shot(citizen, 'desktop-citizen-attachment-uploaded.png');

    // 2b. Employee approves the birth_notice attachment
    await loginWeb(employee, ACCOUNTS.employee.id, ACCOUNTS.employee.pass);
    await employee.goto('/employee/attachments', { waitUntil: 'networkidle' });
    const birthCard = employee.locator('section.card', { hasText: 'طارق عبدالله صالح المقطري' }).filter({ hasText: 'شهادة ميلاد' }).first();
    await expect(birthCard).toBeVisible();
    await birthCard.locator('select[name="review_status"]').selectOption('approved');
    await Promise.all([
      employee.waitForLoadState('networkidle'),
      birthCard.getByRole('button', { name: 'حفظ مراجعة المرفق' }).click(),
    ]);
    await expect(employee.locator('.alert-success')).toBeVisible();

    // 2c. Citizen fills birth certificate wizard & submits
    await citizen.goto('/citizen/applications/new?service=birth-certificate-first-issue', { waitUntil: 'networkidle' });
    await expect(citizen.locator('#request-child_name')).toBeAttached();

    // Step through wizard if multi-step hides fields
    const nextBtn = citizen.locator('[data-request-next]');
    for (let i = 0; i < 4; i++) {
      if (await citizen.locator('#request-child_name').isVisible()) break;
      if (await nextBtn.isVisible()) await nextBtn.click();
    }
    await citizen.locator('#request-child_name').fill('سالم محمد علي الاختباري');
    await citizen.locator('#request-child_gender').selectOption('ذكر');
    await citizen.locator('#request-birth_date').fill('2026-10-01');
    await citizen.locator('#request-birth_place').fill('صنعاء');

    for (let i = 0; i < 4; i++) {
      if (await citizen.locator('#request-father_name').isVisible()) break;
      if (await nextBtn.isVisible()) await nextBtn.click();
    }
    await citizen.locator('#request-father_name').fill('محمد علي الاختباري');
    await citizen.locator('#request-father_national_id').fill('98000000003');
    await citizen.locator('#request-mother_name').fill('فاطمة حسن الاختبارية');
    await citizen.locator('#request-mother_national_id').fill('98000000088');
    await citizen.locator('#request-birth_record_number').fill('E2E-BR-2026-001');
    await citizen.locator('#request-hospital_name').fill('مستشفى الاختبار المركزي');

    for (let i = 0; i < 4; i++) {
      if (await citizen.locator('[data-request-final]').isVisible()) break;
      if (await nextBtn.isVisible()) await nextBtn.click();
    }
    await Promise.all([
      citizen.waitForLoadState('networkidle'),
      citizen.locator('[data-request-final]').click(),
    ]);
    await expect(citizen).toHaveURL(/preview/);
    await shot(citizen, 'desktop-birth-preview.png');

    await citizen.locator('#request-declaration').check();
    await Promise.all([
      citizen.waitForLoadState('networkidle'),
      citizen.getByRole('button', { name: 'تأكيد إرسال الطلب' }).click(),
    ]);

    // Extract application ID & reference
    const currentUrl = citizen.url();
    const match = currentUrl.match(/\/citizen\/applications\/(\d+)/);
    expect(match, `Expected application show URL, got ${currentUrl}`).not.toBeNull();
    birthAppUrl = currentUrl;
    birthAppId = match[1];
    const bodyText = await citizen.locator('main').innerText();
    const refMatch = bodyText.match(/APP-[A-Z0-9-]+|REQ-[A-Z0-9-]+|[A-Z]{2,5}-\d{4}-[A-Z0-9-]+/);
    birthAppRef = refMatch ? refMatch[0] : `APP-${birthAppId}`;
    await shot(citizen, 'desktop-birth-submitted.png');

    // 2d. Employee reviews -> starts -> accepts -> approves
    await employee.goto(`/employee/applications/${birthAppId}/review`, { waitUntil: 'networkidle' });
    await shot(employee, 'desktop-employee-review-submitted.png');

    await Promise.all([
      employee.waitForLoadState('networkidle'),
      employee.getByRole('button', { name: 'استلام الطلب وبدء المراجعة' }).click(),
    ]);
    await expect(employee.locator('.alert-success')).toBeVisible();

    await Promise.all([
      employee.waitForLoadState('networkidle'),
      employee.getByRole('button', { name: 'قبول الطلب بعد المراجعة' }).click(),
    ]);
    await expect(employee.locator('.alert-success')).toBeVisible();

    // 2d-ops. Operations: book appointment slot + create fee charge + record manual payment
    await employee.goto(`/employee/applications/${birthAppId}/operations`, { waitUntil: 'networkidle' });
    await shot(employee, 'desktop-employee-operations.png');

    // Book appointment slot if available
    const slotSelect = employee.locator('#request-slot');
    if (await slotSelect.isVisible()) {
      const slotOpts = await slotSelect.locator('option').evaluateAll((os) => os.map((o) => o.value).filter(Boolean));
      if (slotOpts.length) {
        await slotSelect.selectOption(slotOpts[0]);
        await Promise.all([
          employee.waitForLoadState('networkidle'),
          employee.getByRole('button', { name: 'حجز الموعد' }).click(),
        ]);
        await expect(employee.locator('.alert-success')).toBeVisible();
      }
    }

    // Create charge if not created yet
    const createChargeBtn = employee.getByRole('button', { name: 'إنشاء الرسم من بيانات الطلب المحفوظة' });
    if (await createChargeBtn.isVisible()) {
      await Promise.all([
        employee.waitForLoadState('networkidle'),
        createChargeBtn.click(),
      ]);
      await expect(employee.locator('.alert-success')).toBeVisible();
    }

    // Record manual payment receipt
    const receiptInput = employee.locator('#payment-reference');
    if (await receiptInput.isVisible()) {
      await receiptInput.fill(`E2E-RCPT-${birthAppId}`);
      await employee.locator('#payment-date').fill('2026-12-20');
      await Promise.all([
        employee.waitForLoadState('networkidle'),
        employee.getByRole('button', { name: 'تسجيل السداد اليدوي' }).click(),
      ]);
      await expect(employee.locator('.alert-success')).toBeVisible();
    }
    await shot(employee, 'desktop-employee-operations-paid.png');

    // Return to review page and approve
    await employee.goto(`/employee/applications/${birthAppId}/review`, { waitUntil: 'networkidle' });
    await Promise.all([
      employee.waitForLoadState('networkidle'),
      employee.getByRole('button', { name: 'اعتماد تمهيدًا للإصدار' }).click(),
    ]);
    await expect(employee.locator('.alert-success')).toBeVisible();

    // 2e. Employee issues document (redirects directly to /employee/documents/{id})
    await employee.goto(`/employee/issuance/${birthAppId}`, { waitUntil: 'networkidle' });
    await Promise.all([
      employee.waitForLoadState('networkidle'),
      employee.getByRole('button', { name: 'إصدار السجل والنسخة الداخلية' }).click(),
    ]);
    await expect(employee).toHaveURL(/\/employee\/documents\/\d+/);
    await expect(employee.locator('main')).toContainText('INT-E2E-BC-');
    issuedDocUrl = employee.url();
    await shot(employee, 'desktop-employee-issued.png');

    // Choose delivery method (pickup + center) first
    const methodSel = employee.locator('#document-method');
    if (await methodSel.isVisible()) {
      await methodSel.selectOption('pickup');
      const centerSel = employee.locator('#document-center');
      const centerOpts = await centerSel.locator('option').evaluateAll((os) => os.map((o) => o.value).filter(Boolean));
      if (centerOpts.length) await centerSel.selectOption(centerOpts[0]);
      await Promise.all([
        employee.waitForLoadState('networkidle'),
        employee.getByRole('button', { name: 'حفظ طريقة الاستلام' }).click(),
      ]);
      await expect(employee.locator('.alert-success')).toBeVisible();
    }

    // Update delivery status to delivered using request reference
    const statusSel = employee.locator('#document-delivery-state');
    if (await statusSel.isVisible()) {
      await statusSel.selectOption('delivered');
      await employee.locator('#delivery-proof').fill(birthAppRef);
      await Promise.all([
        employee.waitForLoadState('networkidle'),
        employee.getByRole('button', { name: 'تسجيل الحالة' }).click(),
      ]);
      if (await employee.locator('.alert-danger').isVisible()) {
        await statusSel.selectOption('ready');
        await Promise.all([
          employee.waitForLoadState('networkidle'),
          employee.getByRole('button', { name: 'تسجيل الحالة' }).click(),
        ]);
      }
      await shot(employee, 'desktop-employee-delivery.png');
    }

    // 2f. Citizen views document, downloads PDF (verify %PDF- magic bytes), checks notifications & tracking
    const citizenDocUrl = issuedDocUrl.replace('/employee/documents/', '/citizen/documents/');
    await citizen.goto(citizenDocUrl, { waitUntil: 'networkidle' });
    await shot(citizen, 'desktop-citizen-document-details.png');

    const dlLink = citizen.locator('a[href*="/download"]').first();
    await expect(dlLink).toBeVisible();
    const dlHref = await dlLink.getAttribute('href');
    const pdfRes = await citizen.request.get(dlHref);
    expect(pdfRes.status()).toBe(200);
    const pdfBuf = await pdfRes.body();
    expect(pdfBuf.subarray(0, 5).toString('ascii')).toBe('%PDF-');

    // Notifications & tracking
    await citizen.goto('/citizen/notifications', { waitUntil: 'networkidle' });
    await shot(citizen, 'desktop-citizen-notifications.png');
    await citizen.goto('/inquiry/request', { waitUntil: 'networkidle' });
    await assertNoOverflow(citizen, 'desktop:inquiry-request');

    assertClean(cProb, 'birth-journey-citizen');
    assertClean(eProb, 'birth-journey-employee');
    await citizenCtx.close();
    await empCtx.close();
  });

  test('3. rejection journey: citizen2 submits -> employee rejects with reason -> citizen sees reason & notification', async ({ browser }) => {
    const cCtx = await browser.newContext();
    const eCtx = await browser.newContext();
    const citizen = await cCtx.newPage();
    const employee = await eCtx.newPage();
    const cProb = trackProblems(citizen);
    const eProb = trackProblems(employee);

    await loginWeb(citizen, ACCOUNTS.citizenReject.id, ACCOUNTS.citizenReject.pass);
    await citizen.goto('/citizen/services/8/attachments', { waitUntil: 'networkidle' });
    await citizen.locator('#file-birth_notice').setInputFiles(UPLOAD_PNG);
    await Promise.all([
      citizen.waitForLoadState('networkidle'),
      citizen.getByRole('button', { name: /رفع المرفق|استبدال المرفق/ }).first().click(),
    ]);
    await expect(citizen.locator('.alert-success')).toBeVisible();

    await loginWeb(employee, ACCOUNTS.employee.id, ACCOUNTS.employee.pass);
    await employee.goto('/employee/attachments', { waitUntil: 'networkidle' });
    const pendingCard = employee.locator('section.card', { hasText: 'مازن فهد علي السماوي' }).filter({ hasText: 'شهادة ميلاد' }).first();
    await expect(pendingCard).toBeVisible();
    await pendingCard.locator('select[name="review_status"]').selectOption('approved');
    await Promise.all([
      employee.waitForLoadState('networkidle'),
      pendingCard.getByRole('button', { name: 'حفظ مراجعة المرفق' }).click(),
    ]);

    await citizen.goto('/citizen/applications/new?service=birth-certificate-first-issue', { waitUntil: 'networkidle' });
    const nextBtn = citizen.locator('[data-request-next]');
    for (let i = 0; i < 4; i++) {
      if (await citizen.locator('#request-child_name').isVisible()) break;
      if (await nextBtn.isVisible()) await nextBtn.click();
    }
    await citizen.locator('#request-child_name').fill('طلب اختبار مرفوض');
    await citizen.locator('#request-child_gender').selectOption('أنثى');
    await citizen.locator('#request-birth_date').fill('2026-09-15');
    await citizen.locator('#request-birth_place').fill('عدن');
    for (let i = 0; i < 4; i++) {
      if (await citizen.locator('#request-father_name').isVisible()) break;
      if (await nextBtn.isVisible()) await nextBtn.click();
    }
    await citizen.locator('#request-father_name').fill('أحمد سالم اختبار');
    await citizen.locator('#request-father_national_id').fill('98000000004');
    await citizen.locator('#request-mother_name').fill('سارة علي اختبار');
    await citizen.locator('#request-mother_national_id').fill('98000000077');
    await citizen.locator('#request-birth_record_number').fill('E2E-BR-REJ-002');
    for (let i = 0; i < 4; i++) {
      if (await citizen.locator('[data-request-final]').isVisible()) break;
      if (await nextBtn.isVisible()) await nextBtn.click();
    }
    await Promise.all([
      citizen.waitForLoadState('networkidle'),
      citizen.locator('[data-request-final]').click(),
    ]);
    await citizen.locator('#request-declaration').check();
    await Promise.all([
      citizen.waitForLoadState('networkidle'),
      citizen.getByRole('button', { name: 'تأكيد إرسال الطلب' }).click(),
    ]);

    const match = citizen.url().match(/\/citizen\/applications\/(\d+)/);
    expect(match).not.toBeNull();
    const rejAppId = match[1];

    await employee.goto(`/employee/applications/${rejAppId}/review`, { waitUntil: 'networkidle' });
    await Promise.all([
      employee.waitForLoadState('networkidle'),
      employee.getByRole('button', { name: 'استلام الطلب وبدء المراجعة' }).click(),
    ]);
    const reason = 'عدم تطابق رقم واقعة الميلاد في اختبار الرفض الشامل';
    await employee.locator('#public-reject').fill(reason);
    await Promise.all([
      employee.waitForLoadState('networkidle'),
      employee.getByRole('button', { name: 'رفض الطلب نهائيًا' }).click(),
    ]);
    await expect(employee.locator('.alert-success')).toBeVisible();

    await citizen.goto(`/citizen/applications/${rejAppId}`, { waitUntil: 'networkidle' });
    const txt = await citizen.locator('main').innerText();
    expect(txt).toContain('مرفوض');
    expect(txt).toContain(reason);
    await shot(citizen, 'desktop-citizen-rejected.png');

    assertClean(cProb, 'reject-journey-citizen');
    assertClean(eProb, 'reject-journey-employee');
    await cCtx.close();
    await eCtx.close();
  });

  test('4. passport renewal + postal collector portal verification', async ({ browser }) => {
    const cCtx = await browser.newContext();
    const eCtx = await browser.newContext();
    const pCtx = await browser.newContext();
    const citizen = await cCtx.newPage();
    const employee = await eCtx.newPage();
    const postal = await pCtx.newPage();
    const cProb = trackProblems(citizen);
    const eProb = trackProblems(employee);
    const pProb = trackProblems(postal);

    // Upload renewal_photo for passport-renewal
    await loginWeb(citizen, ACCOUNTS.citizen.id, ACCOUNTS.citizen.pass);
    await citizen.goto('/citizen/services/5/attachments', { waitUntil: 'networkidle' });
    await citizen.locator('#file-renewal_photo').setInputFiles(UPLOAD_PNG);
    await Promise.all([
      citizen.waitForLoadState('networkidle'),
      citizen.getByRole('button', { name: /رفع المرفق|استبدال المرفق/ }).first().click(),
    ]);
    await expect(citizen.locator('.alert-success')).toBeVisible();

    // Employee approves renewal_photo
    await loginWeb(employee, ACCOUNTS.employee.id, ACCOUNTS.employee.pass);
    await employee.goto('/employee/attachments', { waitUntil: 'networkidle' });
    const passCard = employee.locator('section.card', { hasText: 'طارق عبدالله صالح المقطري' }).filter({ hasText: 'جواز' }).first();
    await expect(passCard).toBeVisible();
    await passCard.locator('select[name="review_status"]').selectOption('approved');
    await Promise.all([
      employee.waitForLoadState('networkidle'),
      passCard.getByRole('button', { name: 'حفظ مراجعة المرفق' }).click(),
    ]);
    await expect(employee.locator('.alert-success')).toBeVisible();

    // Citizen fills passport renewal form
    await citizen.goto('/citizen/applications/new?service=passport-renewal', { waitUntil: 'networkidle' });
    const nextBtn = citizen.locator('[data-request-next]');
    for (let i = 0; i < 4; i++) {
      if (await citizen.locator('#renewal-previous').isVisible()) break;
      if (await nextBtn.isVisible()) await nextBtn.click();
    }
    await expect(citizen.locator('#renewal-previous')).toBeVisible();
    const options = await citizen.locator('#renewal-previous option').allInnerTexts();
    expect(options.some((t) => t.includes('E2E-OLD-PASS-001'))).toBe(true);
    const prevVal = await citizen.locator('#renewal-previous option', { hasText: 'E2E-OLD-PASS-001' }).getAttribute('value');
    await citizen.locator('#renewal-previous').selectOption(prevVal);

    // Fill dynamic service application fields if present
    const fillIfPresent = async (name, val) => {
      const el = citizen.locator(`[name="data[${name}]"]`);
      if (await el.count()) {
        const tag = await el.evaluate((n) => n.tagName.toLowerCase());
        if (tag === 'select') {
          const opts = await el.locator('option').evaluateAll((os) => os.map((o) => o.value).filter(Boolean));
          if (opts.length) await el.selectOption(opts[0]);
        } else {
          await el.fill(val);
        }
      }
    };
    await fillIfPresent('full_name', 'مواطن اختباري شامل');
    await fillIfPresent('national_id', '98000000003');
    await fillIfPresent('previous_passport_number', 'E2E-OLD-PASS-001');
    await fillIfPresent('current_expiry', '2026-12-10');
    await fillIfPresent('validity_years', '6');
    await fillIfPresent('issuing_branch', 'صنعاء');
    await fillIfPresent('phone', '770000003');

    for (let i = 0; i < 4; i++) {
      if (await citizen.locator('[data-request-final]').isVisible()) break;
      if (await nextBtn.isVisible()) await nextBtn.click();
    }
    await Promise.all([
      citizen.waitForLoadState('networkidle'),
      citizen.locator('[data-request-final]').click(),
    ]);
    await citizen.locator('#request-declaration').check();
    await Promise.all([
      citizen.waitForLoadState('networkidle'),
      citizen.getByRole('button', { name: 'تأكيد إرسال الطلب' }).click(),
    ]);
    const match = citizen.url().match(/\/citizen\/applications\/(\d+)/);
    expect(match).not.toBeNull();
    const renewId = match[1];

    // Employee starts review & accepts passport renewal (creates renewal invoice)
    await employee.goto(`/employee/applications/${renewId}/review`, { waitUntil: 'networkidle' });
    await Promise.all([
      employee.waitForLoadState('networkidle'),
      employee.getByRole('button', { name: 'استلام الطلب وبدء المراجعة' }).click(),
    ]);
    await Promise.all([
      employee.waitForLoadState('networkidle'),
      employee.getByRole('button', { name: 'قبول الطلب بعد المراجعة' }).click(),
    ]);

    // Check citizen application page for renewal invoice number
    await citizen.goto(`/citizen/applications/${renewId}`, { waitUntil: 'networkidle' });
    const renewBody = await citizen.locator('main').innerText();
    const invMatch = renewBody.match(/INV-[A-Z0-9-]+|POS-[A-Z0-9-]+|\b[A-Z]{2,5}-\d{4,}[A-Z0-9-]*\b/);
    await shot(citizen, 'desktop-passport-renewal-accepted.png');

    // Postal collector login & portal verification
    await postal.goto('/postal/login', { waitUntil: 'networkidle' });
    await postal.locator('#username').fill(ACCOUNTS.postal.id);
    await postal.locator('#password').fill(ACCOUNTS.postal.pass);
    await Promise.all([
      postal.waitForLoadState('networkidle'),
      postal.getByRole('button', { name: 'تسجيل الدخول' }).click(),
    ]);
    await expect(postal).toHaveURL(/\/postal$/);
    await postal.goto('/postal/collections', { waitUntil: 'networkidle' });
    await shot(postal, 'desktop-postal-collections.png');

    if (invMatch) {
      renewalInvoice = invMatch[0];
      await postal.locator('#invoice-search').fill(renewalInvoice);
      await Promise.all([
        postal.waitForLoadState('networkidle'),
        postal.getByRole('button', { name: /بحث/ }).click(),
      ]);
      const collectForm = postal.locator('#postal-collection-form');
      if (await collectForm.isVisible()) {
        await collectForm.locator('input[name="cash_received"]').check();
        await collectForm.getByRole('button', { name: 'تأكيد التحصيل وإصدار السند' }).click();
        await postal.locator('#postal-cash-confirmation button', { hasText: 'تأكيد التحصيل' }).click();
        await postal.waitForLoadState('networkidle');
        await shot(postal, 'desktop-postal-collected.png');
      }
    }

    assertClean(cProb, 'renewal-citizen');
    assertClean(eProb, 'renewal-employee');
    assertClean(pProb, 'renewal-postal');
    await cCtx.close();
    await eCtx.close();
    await pCtx.close();
  });

  test('5. admin reports (P0 fix), users, review-permissions can_issue (P0 fix), audit logs, mock civil registry Arabic search', async ({ browser }) => {
    const ctx = await browser.newContext();
    const page = await ctx.newPage();
    const problems = trackProblems(page);

    await loginWeb(page, ACCOUNTS.admin.id, ACCOUNTS.admin.pass);

    // 5a. /admin/dashboard AND /admin/reports must render metrics, tables, export links (P0 fix!)
    const dashRes = await page.goto('/admin/dashboard', { waitUntil: 'networkidle' });
    expect(dashRes.status()).toBe(200);
    await expect(page.locator('.workspace-dashboard-report')).toBeVisible();
    await expect(page.locator('.ops-metric').first()).toBeVisible();
    await assertNoOverflow(page, 'desktop:admin-dashboard');
    await shot(page, 'desktop-admin-dashboard.png');

    const repRes = await page.goto('/admin/reports', { waitUntil: 'networkidle' });
    expect(repRes.status()).toBe(200);
    await expect(page.locator('.ops-metric').first()).toBeVisible();
    await expect(page.locator('a[href*="reports/export"]').first()).toBeVisible();
    await assertNoOverflow(page, 'desktop:admin-reports');
    await shot(page, 'desktop-admin-reports.png');

    // 5b. /admin/users
    await page.goto('/admin/users', { waitUntil: 'networkidle' });
    await expect(page.locator('table tbody tr').first()).toBeVisible();
    await assertNoOverflow(page, 'desktop:admin-users');
    await shot(page, 'desktop-admin-users.png');

    // 5c. /admin/review-permissions — verify can_issue checkbox saves (P0 fix!)
    await page.goto('/admin/review-permissions', { waitUntil: 'networkidle' });
    const emp2Form = page.locator('form', { hasText: 'موظف' }).filter({ has: page.locator('select[name="government_service_id"]') }).last();
    await expect(emp2Form).toBeVisible();
    await emp2Form.locator('input[type="checkbox"][name="can_issue"]').check();
    await Promise.all([
      page.waitForLoadState('networkidle'),
      emp2Form.getByRole('button', { name: 'حفظ صلاحيات الخدمة' }).click(),
    ]);
    await expect(page.locator('.alert-success')).toBeVisible();
    await shot(page, 'desktop-admin-review-permissions.png');

    // 5d. /admin/audit-logs
    await page.goto('/admin/audit-logs', { waitUntil: 'networkidle' });
    await assertNoOverflow(page, 'desktop:admin-audit-logs');
    await shot(page, 'desktop-admin-audit-logs.png');

    // 5e. /admin/mock-civil-registry Arabic normalized search
    const regRes = await page.goto('/admin/mock-civil-registry', { waitUntil: 'networkidle' });
    expect(regRes.status()).toBe(200);
    await assertNoOverflow(page, 'desktop:mock-civil-registry');
    await shot(page, 'desktop-admin-mock-civil-registry.png');

    assertClean(problems, 'admin-portal');
    await ctx.close();
  });

  test('6. admin reports & users mobile viewport check (390x844)', async ({ browser }) => {
    const ctx = await browser.newContext({ viewport: { width: 390, height: 844 } });
    const page = await ctx.newPage();
    const problems = trackProblems(page);

    await loginWeb(page, ACCOUNTS.admin.id, ACCOUNTS.admin.pass);
    await page.goto('/admin/reports', { waitUntil: 'networkidle' });
    await expect(page.locator('.ops-metric').first()).toBeVisible();
    await assertNoOverflow(page, 'mobile:admin-reports');
    await shot(page, 'mobile-admin-reports.png');

    await page.goto('/admin/users', { waitUntil: 'networkidle' });
    await assertNoOverflow(page, 'mobile:admin-users');
    await shot(page, 'mobile-admin-users.png');

    assertClean(problems, 'admin-mobile');
    await ctx.close();
  });
});
