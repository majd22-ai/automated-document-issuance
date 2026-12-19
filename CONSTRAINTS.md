# Constraints & Quality Bar — e-issuance Platform

**Purpose:** Non-negotiable standards that must not be weakened during implementation. Any change to these constraints requires explicit approval.

---

## 1. Architecture Constraints

| Constraint | Description | Enforcement |
|------------|-------------|-------------|
| **C-ARCH-01** | No rebuild. Enhance existing Laravel 12 codebase only. | Code review |
| **C-ARCH-02** | Preserve all existing working features (338 routes, 87 tables, 40+ tests). | Regression tests |
| **C-ARCH-03** | No Vue/React/Inertia. Blade + Alpine.js only. | Lint rule / review |
| **C-ARCH-04** | No Docker. XAMPP MariaDB only. | Setup script |
| **C-ARCH-05** | Service Layer pattern: Controllers → Services → Models. No business logic in controllers. | PHPStan + review |
| **C-ARCH-06** | Form Requests for all validation. No inline validation in controllers. | PHPStan rule |
| **C-ARCH-07** | Policies/Gates for all authorization. No `if ($user->role === ...)` in controllers. | Review |
| **C-ARCH-08** | Database: MariaDB 10.4.32 (XAMPP). SQLite only for isolated test runs. | CI config |

---

## 2. Database Constraints

| Constraint | Description | Enforcement |
|------------|-------------|-------------|
| **C-DB-01** | Primary DB: MariaDB 10.4.32 via XAMPP. All migrations must pass on this version. | `php artisan migrate:fresh --force` |
| **C-DB-02** | No destructive migrations without explicit approval. `migrate:fresh` only on disposable DB. | Process gate |
| **C-DB-03** | All FK constraints enforced. No `ON DELETE SET NULL` where RESTRICT is correct. | Migration review |
| **C-DB-04** | JSON columns (`conditions`, `verification_rules`, etc.) must have schema validation in FormRequest. | PHPStan + tests |
| **C-DB-05** | UUIDs stored as `CHAR(36)` with unique indexes. No auto-increment for public IDs. | Migration review |
| **C-DB-06** | `utf8mb4_unicode_ci` collation for all tables. | `schema.sql` |
| **C-DB-07** | Row-level locking (`lockForUpdate()`) for all critical sections (issuance, payment, review). | Code review |

---

## 3. Security Constraints

| Constraint | Description | Enforcement |
|------------|-------------|-------------|
| **C-SEC-01** | CSP header on all HTML responses: `script-src 'self'; style-src 'self' 'unsafe-inline'; ...` | `SecurityHeaders` middleware |
| **C-SEC-02** | Rate limiting on all auth, payment, submission, OTP routes. Global `throttle:100,1`. | Middleware |
| **C-SEC-03** | All file uploads: MIME + size + extension + magic bytes (`%PDF-`, PNG/JPEG headers) validated. | `ValidateAttachmentFile` |
| **C-SEC-04** | File storage: SHA256 hash, obfuscated path, no direct public access. | `AttachmentSubmission` |
| **C-SEC-05** | PDF generation: tagged output, metadata, alt text for images. | `PdfGenerator` |
| **C-SEC-06** | Audit trail on all sensitive actions (login, issue, review, payment, profile change). | `AuditTrail` service |
| **C-SEC-07** | Row-level locking (`lockForUpdate()`) + `operation_token` uniqueness for issuance/payment. | `IssueDocuments`, `MockPaymentGateway` |
| **C-SEC-08** | CSRF on all forms. No `@csrf` exceptions. | Middleware |
| **C-SEC-09** | Bcrypt rounds = 12. No MD5/SHA1 for passwords. | Config + review |
| **C-SEC-10** | No hardcoded secrets. All via `.env`. `.env.example` documents all keys. | `git-secrets` / review |

---

## 4. Testing Constraints

| Constraint | Description | Enforcement |
|------------|-------------|-------------|
| **C-TEST-01** | All tests run on MariaDB (not just SQLite). `phpunit.xml` uses `sqlite` for isolation but Phase 1+ runs on MariaDB. | Phase gate |
| **C-TEST-02** | Full PHPUnit suite must pass (0 failures) before any phase completes. | Phase gate |
| **C-TEST-03** | Larastan Level 5 = 0 errors before phase complete. | Phase gate |
| **C-TEST-04** | Laravel Pint = 0 violations before phase complete. | Phase gate |
| **C-TEST-05** | Dusk smoke tests (3 flows) pass before phase complete. | Phase gate |
| **C-TEST-06** | axe-playwright: 0 Critical, 0 Serious, <5 Minor on 10 pages before Phase 3+ complete. | Phase gate |
| **C-TEST-07** | No `RefreshDatabase` on MariaDB — use transactions + rollback in tests. | TestCase base |
| **C-TEST-08** | Test factories match production validation (e.g., 4-part Arabic names). | Factory review |

---

## 5. Code Quality Constraints

| Constraint | Description | Enforcement |
|------------|-------------|-------------|
| **C-CODE-01** | Larastan Level 5 = 0 errors. | `vendor/bin/phpstan analyse --level=5` |
| **C-CODE-02** | Laravel Pint = 0 violations. | `vendor/bin/pint --test` |
| **C-CODE-03** | No `TODO`, `FIXME`, `XXX`, `HACK`, `BUG` in production code. | `grep` check |
| **C-CODE-04** | No console errors in browser on any page. | DevTools check |
| **C-CODE-05** | No PHP errors/warnings in `storage/logs/laravel.log` during demo. | Log check |
| **C-CODE-06** | All routes grouped by role middleware (`citizen`, `employee`, `admin`, `postal`). | Route review |
| **C-CODE-07** | Controllers thin: delegate to Services. Max 50 lines per method. | PHPStan + review |
| **C-CODE-08** | Services single-responsibility. No god services. | Review |
| **C-CODE-09** | Type hints on all public methods (PHP 8.2). | PHPStan |
| **C-CODE-10** | Enum-backed status fields (e.g., `ServiceRequestStatus`, `RequirementState`). | Model review |

---

## 6. Frontend & UX Constraints

| Constraint | Description | Enforcement |
|------------|-------------|-------------|
| **C-FE-01** | Alpine.js only for client-side interactivity. No Vue/React. | `package.json` + review |
| **C-FE-02** | All forms: real-time validation on blur, inline errors, password strength meter. | Alpine.js |
| **C-FE-03** | Loading states: `.btn-loading` spinner on submit; skeleton rows for tables. | CSS/JS |
| **C-FE-04** | Empty states: illustration + action button for all list views. | Blade component |
| **C-FE-05** | Responsive: 320px, 768px, 1024px, 1440px — no horizontal overflow. | Device toolbar test |
| **C-FE-06** | RTL + Arabic: Western digits for IDs/phone/OTP; Eastern for display counters. | Visual check |
| **C-FE-07** | WCAG 2.2 AA: 0 Critical, 0 Serious, <5 Minor (axe-playwright). | Axe scan |
| **C-FE-08** | PDF tagged + PAC 3 pass. | PAC 3 |
| **C-FE-09** | `prefers-reduced-motion` respected for all animations. | Emulation test |
| **C-FE-10** | Design tokens documented in `DESIGN_SYSTEM.md`. | Doc review |

---

## 7. Documentation Constraints

| Constraint | Description | Enforcement |
|------------|-------------|-------------|
| **C-DOC-01** | All docs updated to final state before Phase 8. | Phase gate |
| **C-DOC-02** | `README.md` enables clean install on fresh machine. | VM test |
| **C-DOC-03** | `DEMO_SCRIPT.md` matches 10-min rehearsed flow. | Rehearsal |
| **C-DOC-04** | Architecture diagrams (Mermaid C4) render in GitHub/GitLab. | Viewer check |
| **C-DOC-05** | ERD (Mermaid) shows 13 core tables + relationships. | Viewer check |
| **C-DOC-06** | Feature matrix table complete. | Viewer check |

---

## 8. Performance Constraints

| Constraint | Description | Enforcement |
|------------|-------------|-------------|
| **C-PERF-01** | PDF generation < 5 seconds (measured). | DevTools |
| **C-PERF-02** | Page load < 2 seconds (local). | DevTools |
| **C-PERF-03** | No N+1 queries on key pages (dashboard, review, reports). | Telescope/DB::listen |
| **C-PERF-04** | PDF memory limit 256M; unique temp files; 30s timeout. | Code review |
| **C-PERF-05** | Asset caching: `Cache-Control: max-age=31536000, immutable` for versioned assets. | Headers check |
| **C-PERF-06** | Gzip/deflate enabled in XAMPP Apache. | Config check |

---

## 9. Process Constraints (How We Work)

| Constraint | Description |
|------------|-------------|
| **C-PROC-01** | No phase starts until previous phase gate passes (all ACs ✅). |
| **C-PROC-02** | One task at a time. Update status in `IMPLEMENTATION_PLAN.md` in real-time. |
| **C-PROC-03** | No destructive DB operations without explicit approval. |
| **C-PROC-04** | No scope creep: only tasks in `IMPLEMENTATION_PLAN.md`. New tasks = new phase or explicit approval. |
| **C-PROC-05** | Daily commit with conventional messages (`feat:`, `fix:`, `refactor:`, `test:`, `docs:`). |
| **C-PROC-06** | Pre-commit hook runs Pint + PHPStan. Commit fails on violations. |
| **C-PROC-07** | All ACs in `ACCEPTANCE_CRITERIA.md` must PASS for phase completion. |
| **C-PROC-08** | Document all deviations from plan in `IMPLEMENTATION_PLAN.md` with rationale. |
| **C-PROC-09** | No silent failures. Every error logged, surfaced, or tested. |
| **C-PROC-10** | If stuck >2 hours on a task → escalate, don't guess. |

---

## 10. Change Control (Modifying This Document)

Any change to CONSTRAINTS.md requires:
1. Explicit request with rationale
2. Impact analysis (which phases, ACs, features affected)
3. Explicit approval before implementation
4. Updated CONSTRAINTS.md committed with `docs:` prefix

---

**Violating a constraint = blocking issue.** Fix before proceeding. No "we'll fix it later."