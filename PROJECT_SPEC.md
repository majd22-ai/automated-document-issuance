# Project Specification — e-issuance Platform

**Project:** Automated Official Document Issuance Platform (e-issuance)  
**Type:** Local Academic Demo for Graduation Defense  
**Framework:** Laravel 12 / PHP 8.2.12  
**Database:** MariaDB 10.4.32 (via XAMPP)  
**Frontend:** Blade Templates + Tailwind CSS v4 + Vite + Alpine.js  
**Status:** Complete existing codebase — enhance, fix, complete, document

---

## 1. Vision & Scope

A fully functional, professional-quality government services simulation platform demonstrating end-to-end document issuance workflows for **Identity Cards, Passports, Driving Licenses, and Birth Certificates**. The application runs locally via XAMPP MariaDB, requires no external services, and is ready for graduation defense demonstration.

**Core Principle:** Enhance the existing codebase — no rebuild. Preserve all working features, fix gaps, complete workflows, verify quality, and document thoroughly.

---

## 2. Target Users & Roles

| Role | Description | Key Capabilities |
|------|-------------|------------------|
| **Citizen** | Public user applying for documents | Register, activate account, apply for services, upload attachments, track applications, book appointments, view/download documents, digital wallet with QR, report lost cards, manage dependents/vehicles |
| **Employee** | Government staff processing applications | Review queue (filtered by permissions), verify eligibility, accept/return/reject/approve, issue documents, manage appointments/slots, record medical exams/driving tests, handle payments, verify documents |
| **Admin** | Platform administrator | Manage users/employees/roles/permissions, configure service catalog, view audit logs, run reports, manage mock civil registry, oversee postal network |
| **Postal Collector** | Independent fee collector | Separate login, view collections, record payments for identity card pickup |

---

## 3. Functional Scope — 20 Government Services

| Sector | Services (Codes) |
|--------|------------------|
| **Identity / Civil Registry** | `identity-first-issue`, `identity-renewal`, `identity-replacement`, `identity-lost`, `birth-certificate-first-issue`, `birth-certificate-copy`, `marriage-registration`, `marriage-certificate`, `divorce-registration`, `divorce-certificate`, `death-registration`, `death-certificate`, `family-registration`, `family-card`, `civil-data-correction`, `civil-restriction` |
| **Passports** | `passport-first-issue`, `passport-renewal` |
| **Traffic / Driving Licenses** | `license-first-issue`, `license-renewal` |
| **Public Security** | `firearm-license`, `criminal-clearance`, `airgun-loss-report`, `security-statement` |

---

## 4. Core Workflows (Must Work End-to-End)

1. **Citizen Registration & Activation** → Register → Email verification (Mailpit) → Account activation (mock fingerprint/remote) → Active citizen
2. **Identity Card First Issue** → Wizard (data, photo, witnesses) → Submit → Employee review → Accept → Issue → PDF download → QR verification
3. **Identity Card Renewal** → Start → Select previous card → Review → Accept → Issue → Pickup appointment → PDF
4. **Lost Card Replacement** → Report loss → Police report → Newspaper notice → Replacement request → OTP verification → Pay → Issue → PDF
5. **Passport First Issue** → Apply → Review → Accept → Issue → Delivery → PDF
6. **Driving License Journey** → Medical exam → Theory test (retake) → Practical test → Training → Payment → PDF → Delivery
7. **Birth Certificate** → Apply → Review → Issue → PDF with QR
8. **Document Verification Portal** → Public `/verify` → Enter document number or scan QR → Shows status, expiry, holder
9. **Digital Documents Wallet** → Citizen dashboard → QR codes for all issued documents
10. **Appointments** → Book slot → Confirm → Reminder notification → Complete
11. **Payments** → Mock wallet → OTP → Verify → Receipt PDF → History
12. **Admin/Employee Workflows** → User management, service config, audit logs, reports, mock civil registry

---

## 5. Non-Functional Requirements

| Requirement | Target |
|-------------|--------|
| **Database** | MariaDB 10.4.32 (XAMPP) — all migrations pass, FKs enforced |
| **Tests** | Full suite PASS on MariaDB (SQLite only for isolated CI) |
| **Static Analysis** | PHPStan/Larastan Level 5 — zero errors |
| **Code Style** | Laravel Pint — zero violations |
| **Accessibility** | WCAG 2.2 AA — 0 critical, 0 serious, <5 minor (documented) |
| **Browser Tests** | Laravel Dusk — key flows covered |
| **Security** | CSP headers, rate limiting, input validation, audit logging, secure file uploads |
| **Performance** | No N+1 queries on key pages; PDF generation <5s; asset caching |
| **Installation** | One-command setup (`setup-demo.bat`/`setup-demo.sh`) |
| **Documentation** | Complete technical + demo script + architecture + ERD |
| **Demo Data** | Idempotent seeder with realistic accounts, applications, documents |

---

## 6. Technical Stack (Preserved)

| Layer | Technology |
|-------|------------|
| **Backend** | Laravel 12, PHP 8.2.12, Eloquent ORM, Policies/Gates, Form Requests |
| **Frontend** | Blade, Tailwind CSS v4, Vite, Alpine.js (NPM), Vanilla JS |
| **Database** | MariaDB 10.4.32 (InnoDB, utf8mb4_unicode_ci) via XAMPP |
| **PDF** | `barryvdh/laravel-dompdf` (mPDF), `endroid/qr-code` |
| **Testing** | PHPUnit (feature/unit), Laravel Dusk (browser), axe-playwright (a11y) |
| **Static Analysis** | Larastan (PHPStan), Laravel Pint |
| **Email (Dev)** | Mailpit (SMTP catcher at `localhost:1025`, UI at `localhost:8025`) |
| **SMS (Dev)** | Simulator page at `/dev/sms-log` |
| **Assets** | Vite bundles (`design-system.css`, `citizen.css`, `app.js` + per-role CSS) |

---

## 7. Out of Scope

- ❌ Real email/SMS providers (Mailpit + simulator only)
- ❌ Cloud hosting, Docker, Kubernetes
- ❌ Real payment gateways (mock wallet only)
- ❌ Real fingerprint/biometric hardware (simulators only)
- ❌ Vue/React/Inertia — Blade + Alpine.js only
- ❌ Multi-language (Arabic RTL only)
- ❌ Production monitoring (Sentry, Prometheus, etc.)
- ❌ Automated CI/CD pipeline (local scripts only)
- ❌ Virus scanning for uploads (documented for future)
- ❌ Scheduled email reports (manual run documented)

---

## 8. Success Criteria for Graduation Defense

1. **One-command setup** works on clean machine with XAMPP
2. **All 40+ tests pass** on MariaDB
3. **Zero critical/serious a11y violations** on 10 key pages
4. **All 4 PDF types** render perfectly with scannable QR codes
5. **Complete demo flow** runs in 10 minutes without errors
4. **Documentation** enables any evaluator to install, run, and understand the system
5. **Code quality** passes Larastan Level 5 and Pint

---

*This specification derives from the comprehensive audit and interview. All decisions are traceable to the questionnaire responses.*