# Implementation Plan — e-issuance Platform

**Approach:** Phased, verifiable milestones — each phase completes before the next begins  
**Tracking:** Update task statuses continuously (⬜ Not Started | 🔄 In Progress | ✅ Done | ⚠️ Blocked)  
**Validation:** Run specified test commands at phase end — all must pass

---

## Phase 0 — Environment & Database Foundation (1 Day)

**Objective:** MariaDB connected, migrations pass, setup script works, Mailpit running

| Task | Status | Acceptance Criteria | Skills | Test Command |
|------|--------|---------------------|--------|--------------|
| 0.1 Verify XAMPP MariaDB version & connectivity | ⬜ | `mysql --version` shows 10.4.32; `mysql -u root -e "SELECT 1"` succeeds | context-engineering | `& "C:\xampp\mysql\bin\mysql.exe" --version` |
| 0.2 Update `.env.example` with MariaDB + Mailpit config | ⬜ | File contains all keys from Q10.2 decision | spec-driven-development | Visual inspection |
| 0.3 Create database `e_issuance` if not exists | ⬜ | `SHOW DATABASES` includes `e_issuance` | incremental-implementation | `php artisan migrate:status` |
| 0.4 Run all migrations on MariaDB (fresh) | ⬜ | `php artisan migrate:fresh --force` → 0 errors, 87 tables created | test-driven-development | `php artisan migrate:fresh --force --seed` |
| 0.5 Verify all 60+ migrations applied correctly | ⬜ | `php artisan migrate:status` shows all "Ran" | debugging-and-error-recovery | `php artisan migrate:status` |
| 0.6 Create `setup-demo.bat` (Windows) | ⬜ | Script runs steps 1-10 from Q10.1 without manual intervention | shipping-and-launch | `setup-demo.bat` |
| 0.7 Create `setup-demo.sh` (Linux/macOS) | ⬜ | Same as .bat but for Unix | shipping-and-launch | `bash setup-demo.sh` |
| 0.8 Install & configure Mailpit | ⬜ | `mailpit` runs on :1025/:8025; Laravel sends test email caught by Mailpit | incremental-implementation | `php artisan tinker --execute="Mail::raw('test', fn(\$m)=>\$m->to('test@local'));"` |
| 0.9 Verify Mailpit catches Laravel emails | ⬜ | Test email visible at `http://localhost:8025` | test-driven-development | Open Mailpit UI |
| 0.10 Update README with MariaDB + Mailpit steps | ⬜ | README has complete setup guide per Q10.3 | documentation-and-adrs | Visual inspection |

**Phase 0 Gate:** All tasks ✅, migrations pass on MariaDB, `setup-demo` works, Mailpit catches email.

---

## Phase 1 — Core Fixes & Test Suite (2 Days)

**Objective:** 100% test pass on MariaDB, Larastan Level 5 clean, Pint clean, Dusk smoke tests

| Task | Status | Acceptance Criteria | Skills | Test Command |
|------|--------|---------------------|--------|--------------|
| 1.1 Fix `UserAuthenticationTest` factory for 4-part Arabic names | ⬜ | Factory generates `أحمد محمد علي عبدالله` format; 2 failing tests pass | test-driven-development | `php artisan test tests/Feature/UserAuthenticationTest.php` |
| 1.2 Run full test suite on MariaDB | ⬜ | All 40+ feature + 8 integration + 1 unit tests PASS | test-driven-development | `php artisan test` |
| 1.3 Install Larastan (PHPStan for Laravel) | ⬜ | `composer require --dev nunomaduro/larastan` | code-review-and-quality | `composer show nunomaduro/larastan` |
| 1.4 Configure Larastan Level 5 | ⬜ | `phpstan.neon` with Level 5, Laravel paths | code-review-and-quality | `vendor/bin/phpstan analyse --level=5` |
| 1.5 Fix all Larastan errors | ⬜ | `vendor/bin/phpstan analyse --level=5` → 0 errors | code-review-and-quality | `vendor/bin/phpstan analyse --level=5` |
| 1.6 Run Laravel Pint | ⬜ | `vendor/bin/pint --test` → 0 violations | code-review-and-quality | `vendor/bin/pint --test` |
| 1.7 Fix Pint violations | ⬜ | `vendor/bin/pint` applies fixes; re-test passes | code-review-and-quality | `vendor/bin/pint --test` |
| 1.8 Install Laravel Dusk | ⬜ | `composer require --dev laravel/dusk`; `php artisan dusk:install` | test-driven-development | `composer show laravel/dusk` |
| 1.9 Install ChromeDriver via Dusk | ⬜ | `php artisan dusk:chrome-driver` downloads matching version | debugging-and-error-recovery | `ls -la vendor/laravel/dusk/bin/` |
| 1.10 Write Dusk smoke tests (3 key flows) | ⬜ | Tests cover: citizen registration→application, employee review→issue, admin user management | test-driven-development | `php artisan dusk` |
| 1.11 Run Dusk tests | ⬜ | All Dusk tests PASS | test-driven-development | `php artisan dusk` |
| 1.12 Add pre-commit hook for Pint + PHPStan | ⬜ | `.git/hooks/pre-commit` runs both; fails commit on errors | git-workflow-and-versioning | `git commit` (test) |

**Phase 1 Gate:** Full PHPUnit suite PASS on MariaDB, Larastan Level 5 = 0 errors, Pint = 0 violations, Dusk smoke tests PASS.

---

## Phase 2 — Email/SMS/OTP + Notifications (1.5 Days)

**Objective:** Mailpit integrated, emails caught, SMS simulator page, appointment reminders work

| Task | Status | Acceptance Criteria | Skills | Test Command |
|------|--------|---------------------|--------|--------------|
| 2.1 Enable `CITIZEN_NOTIFICATION_MAIL_ENABLED=true` in `.env` | ⬜ | Email notifications sent and caught by Mailpit | incremental-implementation | Trigger notification → check Mailpit |
| 2.2 Verify all notification types send email (password reset, doc issued, status change, appointment reminder) | ⬜ | Each type appears in Mailpit with correct content | test-driven-development | Manual trigger each |
| 2.3 Create SMS Simulator page at `/dev/sms-log` | ⬜ | Route shows all sent OTPs with timestamp, phone, code | frontend-ui-engineering | Visit `/dev/sms-log` |
| 2.4 Wire `RegistrationSms` contract to log to SMS simulator | ⬜ | OTP sent during registration appears in `/dev/sms-log` | incremental-implementation | Register citizen → check page |
| 2.4 Wire `LocalPasswordRecovery` to log OTP to SMS simulator | ⬜ | Recovery code appears in `/dev/sms-log` | incremental-implementation | Trigger recovery → check page |
| 2.5 Create appointment reminder command | ⬜ | `php artisan appointments:remind` finds appointments in 24h, sends notification | incremental-implementation | `php artisan appointments:remind` |
| 2.6 Schedule reminder command (document for manual run) | ⬜ | Documented in README; can be run via scheduler | documentation-and-adrs | `php artisan schedule:run` |
| 2.7 Test citizen appointment booking → reminder notification | ⬜ | Book appointment for tomorrow → run reminder → notification appears | test-driven-development | Manual flow |
| 2.8 Test employee appointment slot management | ⬜ | Create/edit slots works; citizen can book | test-driven-development | Manual flow |

**Phase 2 Gate:** Mailpit catches all notification emails, `/dev/sms-log` shows OTPs, appointment reminders work end-to-end.

---

## Phase 3 — Accessibility Audit & Fixes (2 Days)

**Objective:** axe-playwright scan → 0 critical, 0 serious, <5 minor on 10 key pages

| Task | Status | Acceptance Criteria | Skills | Test Command |
|------|--------|---------------------|--------|--------------|
| 3.1 Install axe-playwright + Playwright | ⬜ | `npm install --save-dev @axe-core/playwright playwright` | accessibility-engineering | `npx playwright install chromium` |
| 3.2 Write a11y test script for 10 key pages | ⬜ | Script tests: home, register, login, citizen dashboard, employee review, admin dashboard, document verify, PDF preview, lost card form, driving license form | accessibility-engineering | `npx playwright test a11y.spec.ts` |
| 3.3 Run initial scan — document violations | ⬜ | JSON report with violation counts per page | accessibility-engineering | `npx playwright test a11y.spec.ts --reporter=json` |
| 3.4 Fix Critical violations (color contrast, missing labels, keyboard traps) | ⬜ | 0 Critical across all pages | accessibility-engineering | Re-run scan |
| 3.5 Fix Serious violations (heading order, ARIA misuse, focus management) | ⬜ | 0 Serious across all pages | accessibility-engineering | Re-run scan |
| 3.6 Fix Minor violations (document, justify) | ⬜ | <5 Minor total; remaining documented with justification | accessibility-engineering | Re-run scan |
| 3.7 Enable mPDF tagged PDF output | ⬜ | `SetTagged(true)`, metadata, alt text for QR/logo/photo | accessibility-engineering | Generate PDF → test with PAC 3 |
| 3.8 Verify PDF accessibility (PAC 3) | ⬜ | All 4 PDF types pass PAC 3 basic checks | accessibility-engineering | PAC 3 manual test |
| 3.9 Ensure `prefers-reduced-motion` respected in JS | ⬜ | Toasts, modals, dropdowns, skeletons instant when enabled | frontend-ui-engineering | Browser dev tools → emulate |
| 3.10 Test keyboard navigation on all interactive elements | ⬜ | Tab order logical, focus visible, all actions keyboard-accessible | accessibility-engineering | Manual keyboard test |
| 3.11 Test screen reader (NVDA) on key pages | ⬜ | Announcements correct, no silent failures | accessibility-engineering | NVDA manual test |

**Phase 3 Gate:** axe-playwright: 0 Critical, 0 Serious, <5 Minor; PDFs tagged + PAC 3 pass; keyboard + NVDA verified.

---

## Phase 4 — UI/UX Polish + Form Validation (2 Days)

**Objective:** Responsive fixes, loading/empty states, Alpine.js validation, design tokens doc

| Task | Status | Acceptance Criteria | Skills | Test Command |
|------|--------|---------------------|--------|--------------|
| 4.1 Install Alpine.js via NPM | ⬜ | `npm install alpinejs`; integrated in `resources/js/app.js` | frontend-ui-engineering | `npm list alpinejs` |
| 4.2 Add Alpine.js to Vite build | ⬜ | `import Alpine from 'alpinejs'; window.Alpine = Alpine; Alpine.start()` | frontend-ui-engineering | `npm run build` |
| 4.3 Add real-time form validation (on blur) to all forms | ⬜ | Inline error messages appear under fields on blur | frontend-ui-engineering | Manual form test |
| 4.4 Add password strength meter to registration/reset | ⬜ | Visual meter + requirements checklist | frontend-ui-engineering | Manual form test |
| 4.5 Add `.btn-loading` class with spinner | ⬜ | All form submit buttons show loading state on click | frontend-ui-engineering | Manual click test |
| 4.6 Add skeleton row loaders for all tables | ⬜ | Tables show skeleton rows while data loads | frontend-ui-engineering | Slow network test |
| 4.7 Add empty state component (illustration + action) | ⬜ | All list views show empty state when no data | designing-user-experience | Visit empty lists |
| 4.8 Fix responsive issues (320px, 768px, 1024px, 1440px) | ⬜ | No horizontal overflow; forms stack; sidebar collapses; nav usable | designing-user-experience | Browser dev tools device toolbar |
| 4.9 Audit color contrast (WCAG AA) | ⬜ | All text meets 4.5:1 (normal) / 3:1 (large) | accessibility-engineering | axe-playwright + manual |
| 4.10 Create `DESIGN_SYSTEM.md` | ⬜ | Documents colors, spacing, typography, radii, shadows, components | documentation-and-adrs | Visual inspection |
| 4.11 Verify RTL + Arabic typography (Western vs Eastern digits) | ⬜ | IDs/numbers/phone = Western; display counters = Eastern | designing-user-experience | Manual visual check |

**Phase 4 Gate:** Alpine.js validation works on all forms, loading/empty states present, responsive clean, design system documented.

---

## Phase 5 — PDF & Document Verification (1.5 Days)

**Objective:** All 4 PDFs render perfectly, QR verification end-to-end, digital wallet QR works

| Task | Status | Acceptance Criteria | Skills | Test Command |
|------|--------|---------------------|--------|--------------|
| 5.1 Test Identity Card PDF (first issue, renewal, replacement) | ⬜ | All 3 variants render correctly with Arabic, photo, QR, fields | test-driven-development | Generate each → visual |
| 5.2 Test Passport PDF | ⬜ | Renders correctly with Arabic, photo, QR, all fields | test-driven-development | Generate → visual |
| 5.3 Test Driving License PDF | ⬜ | Renders correctly with Arabic, photo, QR, license class, blood type | test-driven-development | Generate → visual |
| 5.4 Test Birth Certificate PDF | ⬜ | Renders correctly with Arabic, QR, all fields | test-driven-development | Generate → visual |
| 5.5 Fix any PDF layout/missing data issues | ⬜ | All 4 types perfect | debugging-and-error-recovery | Re-test |
| 5.6 Verify QR code on PDF → `/verify/{token}` | ⬜ | Scan QR → verify page shows correct status, expiry, holder name | test-driven-development | Phone scan + browser |
| 5.7 Verify public verification page UI | ⬜ | Shows document type, number, status, expiry, holder | test-driven-development | Visit `/verify/{token}` |
| 5.8 Test digital wallet QR (citizen.digital-documents) | ⬜ | SVG QR renders for all 4 doc types; scannable | test-driven-development | Scan from page |
| 5.9 Optimize PDF generation (memory, temp files, timeout) | ⬜ | `ini_set('memory_limit', '256M')`, unique temp names, 30s timeout | performance-optimization | Generate large PDF |
| 5.10 Add `Cache-Control: max-age=3600, private` for PDF responses | ⬜ | PDF preview/download headers set correctly | incremental-implementation | Check headers |

**Phase 5 Gate:** All 4 PDFs perfect, QR verification end-to-end works, digital wallet QR scannable, PDF responses cached.

---

## Phase 6 — Appointments, Payments, Reports (1.5 Days)

**Objective:** Calendar view, cancel appointment, payment history/reconciliation, 3 new reports

| Task | Status | Acceptance Criteria | Skills | Test Command |
|------|--------|---------------------|--------|--------------|
| 6.1 Add citizen appointment calendar view (month/week table) | ⬜ | `/citizen/appointments` shows calendar with booked slots | frontend-ui-engineering | Visit page |
| 6.2 Add "Cancel Appointment" for citizen (if before 2h) | ⬜ | Citizen can cancel; slot freed; notification sent | incremental-implementation | Book → cancel |
| 6.3 Verify citizen payment history at `/citizen/payments` | ⬜ | Shows all payments with status, receipt download | test-driven-development | Visit page |
| 6.4 Add employee payment reconciliation view | ⬜ | `/employee/payments` filters by date/service/status; export CSV | frontend-ui-engineering | Visit page |
| 6.5 Add Report: Service Volume by Type/Month | ⬜ | Admin/Employee reports shows chart/table | incremental-implementation | Visit reports |
| 6.6 Add Report: Rejection Reasons Analysis | ⬜ | Groups by reason code, counts, percentages | incremental-implementation | Visit reports |
| 6.7 Add Report: Average Processing Time by Service | ⬜ | Calculates submitted→completed duration | incremental-implementation | Visit reports |
| 6.8 Verify report export (CSV) works for all | ⬜ | Download button produces valid CSV | test-driven-development | Click export |
| 6.9 Test appointment reminder command end-to-end | ⬜ | Book for tomorrow → run reminder → notification sent | test-driven-development | Manual flow |

**Phase 6 Gate:** Calendar works, cancel works, payment views complete, 3 new reports render + export.

---

## Phase 7 — Documentation & Demo Prep (2 Days)

**Objective:** All docs complete, demo script ready, architecture diagrams, ERD, demo seeder

| Task | Status | Acceptance Criteria | Skills | Test Command |
|------|--------|---------------------|--------|--------------|
| 7.1 Create `ARCHITECTURE.md` (C4 + sequences) | ⬜ | Mermaid diagrams render in GitHub/GitLab | documentation-and-adrs | View in markdown viewer |
| 7.2 Create `DESIGN_SYSTEM.md` | ⬜ | Colors, spacing, typography, components documented | documentation-and-adrs | Visual inspection |
| 7.3 Create `DEPLOYMENT.md` (local + future) | ⬜ | Covers XAMPP, Mailpit, setup script, future prod | documentation-and-adrs | Visual inspection |
| 7.4 Create `DEMO_SCRIPT.md` (10-min timed flow) | ⬜ | Matches Q11.2 decision exactly | documentation-and-adrs | Read through |
| 7.5 Create ERD diagram (Mermaid) | ⬜ | `erDiagram` with all 13 core tables + relationships | documentation-and-adrs | Render in markdown |
| 7.6 Create Architecture diagram (C4 Context + Container) | ⬜ | Mermaid `C4Context` + `C4Container` | documentation-and-adrs | Render in markdown |
| 7.7 Create Feature Matrix table | ⬜ | Service × Role × Status (from FEATURES.md) | documentation-and-adrs | Render in markdown |
| 7.8 Create `DemoDataSeeder` (idempotent) | ⬜ | Creates all demo data per Q10.4; safe to re-run | incremental-implementation | `php artisan db:seed --class=DemoDataSeeder` |
| 7.9 Verify demo seeder produces valid data | ⬜ | All accounts login, apps exist, PDFs generate | test-driven-development | Run seeder → test |
| 7.10 Update README.md with complete setup guide | ⬜ | Matches Q10.3 exactly | documentation-and-adrs | Visual inspection |
| 7.11 Update all existing docs to reflect final state | ⬜ | SYSTEM_DOC, DATABASE_DOC, API_DOC, TEST_REPORT, FINAL_REPORT | documentation-and-adrs | Visual inspection |

**Phase 7 Gate:** All docs complete, diagrams render, demo seeder works, demo script rehearsed.

---

## Phase 8 — Final Verification (1 Day)

**Objective:** Full test suite PASS, manual demo run flawless, performance + security check

| Task | Status | Acceptance Criteria | Skills | Test Command |
|------|--------|---------------------|--------|--------------|
| 8.1 Run full PHPUnit suite on MariaDB | ⬜ | All tests PASS (40+ feature, 8 integration, 1 unit) | test-driven-development | `php artisan test` |
| 8.2 Run Dusk browser tests | ⬜ | All Dusk tests PASS | test-driven-development | `php artisan dusk` |
| 8.3 Run axe-playwright a11y tests | ⬜ | 0 Critical, 0 Serious, <5 Minor | accessibility-engineering | `npx playwright test a11y.spec.ts` |
| 8.4 Run Larastan Level 5 | ⬜ | 0 errors | code-review-and-quality | `vendor/bin/phpstan analyse --level=5` |
| 8.5 Run Pint | ⬜ | 0 violations | code-review-and-quality | `vendor/bin/pint --test` |
| 8.6 Manual demo run (10 min) | ⬜ | Follow `DEMO_SCRIPT.md` exactly — zero errors | shipping-and-launch | Execute script |
| 8.7 Performance check: PDF gen <5s, page load <2s | ⬜ | Measure with browser dev tools | performance-optimization | Dev tools Network tab |
| 8.8 Security scan: CSP headers, rate limits, audit log | ⬜ | Verify headers present; rate limit triggers; audit log populated | security-and-hardening | Manual checks |
| 8.9 Verify `setup-demo.bat` works on clean machine (or VM) | ⬜ | Fresh install → running app in <5 min | shipping-and-launch | Test on VM |
| 8.10 Final `TEST_REPORT.md` update with all results | ⬜ | Documents all test runs, PASS/FAIL, dates | documentation-and-adrs | Visual inspection |

**Phase 8 Gate:** All automated tests PASS, manual demo flawless, performance/security acceptable, setup script verified.

---

## Summary Timeline

| Phase | Duration | Cumulative | Key Deliverable |
|-------|----------|------------|-----------------|
| 0 | 1 day | Day 1 | MariaDB + setup script + Mailpit |
| 1 | 2 days | Day 3 | All tests PASS, static analysis clean |
| 2 | 1.5 days | Day 4.5 | Email/SMS/OTP + reminders |
| 3 | 2 days | Day 6.5 | WCAG 2.2 AA compliance |
| 4 | 2 days | Day 8.5 | UI/UX polished, Alpine.js validation |
| 5 | 1.5 days | Day 10 | Perfect PDFs + QR verification |
| 6 | 1.5 days | Day 11.5 | Appointments, payments, reports |
| 7 | 2 days | Day 13.5 | Complete documentation + demo prep |
| 8 | 1 day | Day 14.5 | Final verification + sign-off |

**Total: ~14.5 days**

---

## Risk Mitigation

| Risk | Likelihood | Impact | Mitigation |
|------|------------|--------|------------|
| MariaDB migration failures | Medium | High | Test each migration individually; fix before Phase 1 |
| Dusk ChromeDriver version mismatch | Medium | Medium | Pin Chrome version; document manual install |
| axe-playwright flakiness | Low | Medium | Retry logic; stable selectors |
| PDF generation memory issues | Low | High | Set 256M limit; test with large docs |
| Time overrun | Medium | High | Daily standup; cut scope if needed (Phase 6 reports → manual) |

---

*This plan will be updated daily. Task statuses change in real-time. No phase begins until previous phase gate passes.*