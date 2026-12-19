# Acceptance Criteria — e-issuance Platform

**Derived from:** PROJECT_SPEC.md, FEATURES.md, IMPLEMENTATION_PLAN.md  
**Format:** Each criterion is testable, binary (PASS/FAIL), and traced to a feature/phase.

---

## 1. Installation & Setup (Phase 0)

| AC-ID | Criterion | Test Method | Phase |
|-------|-----------|-------------|-------|
| AC-001 | `setup-demo.bat` runs without manual intervention on clean Windows + XAMPP | Execute on fresh VM; verify app at `http://localhost:8000` | 0 |
| AC-002 | `setup-demo.sh` runs without manual intervention on Linux/macOS + XAMPP | Execute on fresh container; verify app | 0 |
| AC-003 | MariaDB 10.4.32 connected; `php artisan migrate:fresh --force` creates 87 tables, 0 errors | Run command; count tables | 0 |
| AC-004 | `php artisan migrate:status` shows all migrations "Ran" | Run command | 0 |
| AC-005 | Mailpit running on :1025/:8025; Laravel test email caught | Send test email; check Mailpit UI | 0 |
| AC-006 | `.env.example` contains all required keys (MariaDB, Mailpit, feature flags) | Visual inspection | 0 |
| AC-007 | README.md has complete setup guide (prerequisites, XAMPP, .env, migrate, build, serve, test, Mailpit) | Visual inspection | 0 |

---

## 2. Test Suite & Code Quality (Phase 1)

| AC-ID | Criterion | Test Method | Phase |
|-------|-----------|-------------|-------|
| AC-101 | `php artisan test` → 0 failures on MariaDB (all 40+ feature, 8 integration, 1 unit) | Run command | 1 |
| AC-102 | `php artisan test tests/Feature/UserAuthenticationTest.php` → 0 failures | Run command | 1 |
| AC-103 | `vendor/bin/phpstan analyse --level=5` → 0 errors | Run command | 1 |
| AC-104 | `vendor/bin/pint --test` → 0 violations | Run command | 1 |
| AC-105 | `php artisan dusk` → 0 failures (3 smoke tests: citizen flow, employee flow, admin flow) | Run command | 1 |
| AC-106 | Pre-commit hook runs Pint + PHPStan; fails commit on violations | Attempt commit with violation | 1 |

---

## 3. Email/SMS/OTP & Notifications (Phase 2)

| AC-ID | Criterion | Test Method | Phase |
|-------|-----------|-------------|-------|
| AC-201 | Citizen registration → OTP email caught by Mailpit | Register → check Mailpit | 2 |
| AC-202 | Password reset → email caught by Mailpit | Trigger reset → check Mailpit | 2 |
| AC-203 | Document issued → notification email caught by Mailpit | Issue document → check Mailpit | 2 |
| AC-204 | Appointment reminder (24h before) → notification email caught by Mailpit | Book appt for tomorrow → run reminder → check Mailpit | 2 |
| AC-205 | `/dev/sms-log` shows all sent OTPs (registration, password recovery, wallet payment) with timestamp, phone, code | Visit page after triggers | 2 |
| AC-206 | `RegistrationSms` contract logs to SMS simulator | Register citizen → check `/dev/sms-log` | 2 |
| AC-207 | `LocalPasswordRecovery` logs OTP to SMS simulator | Trigger recovery → check `/dev/sms-log` | 2 |
| AC-208 | Citizen can book appointment → appears in calendar view | Book → visit `/citizen/appointments` | 2 |
| AC-209 | Citizen can cancel appointment (>2h before) → slot freed, notification sent | Book → cancel → verify | 2 |
| AC-210 | `php artisan appointments:remind` finds next-24h appointments, sends notifications | Run command → check notifications | 2 |

---

## 4. Accessibility (WCAG 2.2 AA) (Phase 3)

| AC-ID | Criterion | Test Method | Phase |
|-------|-----------|-------------|-------|
| AC-301 | `npx playwright test a11y.spec.ts` → 0 Critical violations on 10 key pages | Run command | 3 |
| AC-302 | `npx playwright test a11y.spec.ts` → 0 Serious violations on 10 key pages | Run command | 3 |
| AC-303 | `npx playwright test a11y.spec.ts` → <5 Minor violations total (documented) | Run command | 3 |
| AC-304 | All 4 PDF types (Identity, Passport, Driving License, Birth Certificate) generate tagged PDF (`SetTagged(true)`) | Generate each → inspect with PAC 3 | 3 |
| AC-304 | All 4 PDFs pass PAC 3 basic accessibility checks | PAC 3 manual test | 3 |
| AC-305 | All JS animations (toasts, modals, dropdowns, skeletons) respect `prefers-reduced-motion: reduce` | Emulate in dev tools | 3 |
| AC-306 | Keyboard navigation: all interactive elements reachable, operable, focus visible | Manual Tab test | 3 |
| AC-306 | Screen reader (NVDA): key pages announce correctly, no silent failures | NVDA manual test | 3 |
| AC-307 | Color contrast: all text meets 4.5:1 (normal) / 3:1 (large) | axe-playwright + manual | 3 |
| AC-308 | Form labels: every input has explicit `<label for>` or `aria-label` | axe-playwright | 3 |
| AC-309 | Heading hierarchy: h1 → h2 → h3, no skipped levels | axe-playwright | 3 |
| AC-310 | ARIA live regions: toasts, notifications, dynamic content announced | Manual test | 3 |

---

## 5. UI/UX & Form Validation (Phase 4)

| AC-ID | Criterion | Test Method | Phase |
|-------|-----------|-------------|-------|
| AC-401 | Alpine.js installed via NPM, bundled by Vite, loads on all pages | `npm list alpinejs`; check network tab | 4 |
| AC-402 | All forms show inline validation error on blur (required, email, numeric, etc.) | Fill form → blur field | 4 |
| AC-403 | Password strength meter shows on registration and password reset | Type in password field | 4 |
| AC-404 | All form submit buttons show `.btn-loading` spinner on click | Click submit | 4 |
| AC-405 | All tables show skeleton rows while loading | Slow network throttle | 4 |
| AC-406 | All empty list views show illustration + action button | Visit empty lists | 4 |
| AC-407 | No horizontal overflow at 320px, 768px, 1024px, 1440px | Dev tools device toolbar | 4 |
| AC-408 | Forms stack correctly on mobile; sidebar collapses; nav usable | Dev tools device toolbar | 4 |
| AC-408 | `DESIGN_SYSTEM.md` documents: colors, spacing, typography, radii, shadows, components | Visual inspection | 4 |
| AC-409 | IDs, document numbers, phone, OTP use Western digits (0123456789) | Visual inspection | 4 |
| AC-410 | Display counters, statistics use Eastern Arabic digits (٠١٢٣٤٥٦٧٨٩) | Visual inspection | 4 |

---

## 6. PDF Generation & Document Verification (Phase 5)

| AC-ID | Criterion | Test Method | Phase |
|-------|-----------|-------------|-------|
| AC-501 | Identity Card PDF (first issue) renders: Arabic RTL, photo, QR, all fields | Generate → visual | 5 |
| AC-502 | Identity Card PDF (renewal) renders correctly | Generate → visual | 5 |
| AC-503 | Identity Card PDF (replacement) renders correctly | Generate → visual | 5 |
| AC-504 | Passport PDF renders correctly | Generate → visual | 5 |
| AC-505 | Driving License PDF renders correctly (class, blood type, QR) | Generate → visual | 5 |
| AC-506 | Birth Certificate PDF renders correctly | Generate → visual | 5 |
| AC-507 | QR code on PDF scans → `/verify/{token}` shows correct status, expiry, holder | Phone scan | 5 |
| AC-508 | Public verification page (`/verify/{token}`) shows: type, number, status, expiry, holder | Visit URL | 5 |
| AC-509 | Digital wallet (`/citizen/digital-documents`) shows scannable SVG QR for all 4 doc types | Visit page → scan | 5 |
| AC-510 | PDF generation memory limit 256M; unique temp files; 30s timeout | Check code + generate large | 5 |
| AC-511 | PDF responses have `Cache-Control: max-age=3600, private` | Check headers | 5 |

---

## 7. Appointments, Payments, Reports (Phase 6)

| AC-ID | Criterion | Test Method | Phase |
|-------|-----------|-------------|-------|
| AC-601 | Citizen appointment calendar view (month/week table) renders at `/citizen/appointments` | Visit page | 6 |
| AC-602 | Citizen can cancel appointment (>2h before) → slot freed, notification sent | Book → cancel | 6 |
| AC-603 | Citizen payment history at `/citizen/payments` shows all payments with status, receipt download | Visit page | 6 |
| AC-604 | Employee payment reconciliation at `/employee/payments` filters by date/service/status, exports CSV | Visit page → export | 6 |
| AC-605 | Report: Service Volume by Type/Month renders chart/table | Visit reports | 6 |
| AC-606 | Report: Rejection Reasons Analysis (groups by reason, counts, %) | Visit reports | 6 |
| AC-607 | Report: Average Processing Time by Service (submitted→completed) | Visit reports | 6 |
| AC-608 | All report exports produce valid CSV | Click export | 6 |
| AC-609 | Appointment reminder command works end-to-end | Book tomorrow → run reminder → notification | 6 |

---

## 8. Documentation & Demo (Phase 7)

| AC-ID | Criterion | Test Method | Phase |
|-------|-----------|-------------|-------|
| AC-701 | `ARCHITECTURE.md` renders Mermaid C4 Context, Container, Component, sequences | GitHub/GitLab markdown viewer | 7 |
| AC-702 | `DESIGN_SYSTEM.md` documents colors, spacing, typography, radii, shadows, components | Visual inspection | 7 |
| AC-703 | `DEPLOYMENT.md` covers local (XAMPP, Mailpit, setup) + future production | Visual inspection | 7 |
| AC-704 | `DEMO_SCRIPT.md` matches 10-min timed flow from Q11.2 exactly | Read through | 7 |
| AC-705 | ERD diagram (Mermaid `erDiagram`) shows 13 core tables + relationships | Render in markdown | 7 |
| AC-706 | Architecture diagram (Mermaid C4 Context + Container) renders | Render in markdown | 7 |
| AC-708 | Feature Matrix table (Service × Role × Status) renders | Render in markdown | 7 |
| AC-709 | `DemoDataSeeder` runs idempotently; creates all demo data (Q10.4) | `php artisan db:seed --class=DemoDataSeeder` | 7 |
| AC-710 | After seeder: all demo accounts login, apps exist, PDFs generate | Manual test | 7 |
| AC-711 | README.md has complete setup guide (Q10.3) | Visual inspection | 7 |
| AC-712 | All existing docs updated to final state (SYSTEM, DATABASE, API, TEST, FINAL) | Visual inspection | 7 |

---

## 9. Final Verification (Phase 8)

| AC-ID | Criterion | Test Method | Phase |
|-------|-----------|-------------|-------|
| AC-801 | `php artisan test` → 0 failures on MariaDB | Run command | 8 |
| AC-802 | `php artisan dusk` → 0 failures | Run command | 8 |
| AC-803 | `npx playwright test a11y.spec.ts` → 0 Critical, 0 Serious, <5 Minor | Run command | 8 |
| AC-804 | `vendor/bin/phpstan analyse --level=5` → 0 errors | Run command | 8 |
| AC-805 | `vendor/bin/pint --test` → 0 violations | Run command | 8 |
| AC-806 | Manual demo run (10 min) follows `DEMO_SCRIPT.md` exactly — zero errors | Execute script | 8 |
| AC-807 | PDF generation <5s; page load <2s (measured in dev tools) | Dev tools Network tab | 8 |
| AC-808 | Security: CSP headers present; rate limits trigger; audit log populated | Manual checks | 8 |
| AC-809 | `setup-demo.bat` works on clean machine/VM (fresh install → running app <5 min) | Test on VM | 8 |
| AC-810 | `TEST_REPORT.md` updated with all results (PASS/FAIL, dates) | Visual inspection | 8 |

---

## 10. Cross-Cutting (All Phases)

| AC-ID | Criterion | Test Method | Phase |
|-------|-----------|-------------|-------|
| AC-X01 | No `TODO`, `FIXME`, `XXX`, `HACK`, `BUG` comments in production code | `grep -r` | All |
| AC-X02 | No console errors in browser on any page | Dev tools Console | All |
| AC-X03 | No PHP errors/warnings in `storage/logs/laravel.log` during demo | Check logs | All |
| AC-X04 | All feature flags documented in `.env.example` with comments | Visual inspection | All |
| AC-X05 | All routes accessible per role (citizen/employee/admin/postal) | Manual + Dusk | All |
| AC-X06 | Database FK constraints enforced (no orphan records) | `php artisan migrate:fresh` | All |
| AC-X07 | File uploads: MIME + size + extension + magic bytes validated | Test malicious uploads | All |
| AC-X08 | Audit log captures: login, document issue, review decision, profile change, failed verification | Trigger each → check `audit_events` | All |
| AC-X09 | Demo data seeder idempotent (safe to re-run) | Run twice | All |
| AC-X10 | All sensitive actions require CSRF token | Dev tools Network | All |

---

## Traceability Matrix (Sample)

| Feature | AC IDs | Phase |
|---------|--------|-------|
| Citizen Registration | AC-001, AC-101, AC-201, AC-402, AC-403 | 0,1,2,4 |
| Identity Card First Issue | AC-101, AC-501, AC-507, AC-508, AC-509 | 1,5 |
| Lost Card Replacement | AC-101, AC-205, AC-503, AC-507 | 1,2,5 |
| Employee Review Queue | AC-101, AC-301, AC-306, AC-404 | 1,3,4 |
| Document Verification Portal | AC-507, AC-508, AC-301, AC-306 | 5,3 |
| Appointment Booking | AC-208, AC-209, AC-601, AC-602 | 2,6 |
| PDF Generation | AC-501-506, AC-510, AC-511, AC-304 | 5,3 |
| Accessibility | AC-301-310, AC-407, AC-409 | 3,4 |

---

**Acceptance = All ACs PASS.** Any FAIL blocks phase completion. Document failures in `TEST_REPORT.md` with root cause and fix plan.