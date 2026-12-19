# Features Registry — e-issuance Platform

**Source:** PROJECT_SPEC.md + Codebase Audit + Interview Decisions  
**Status Legend:** ✅ Complete | 🔧 Needs Fix/Completion | 📋 Planned | ❌ Out of Scope

---

## 1. Authentication & Account Management

| ID | Feature | Status | Notes |
|----|---------|--------|-------|
| F1.1 | Citizen registration with 4-part Arabic name validation | ✅ | Factory fixed to match validation |
| F1.2 | Email verification (Mailpit) | 🔧 | Enable Mailpit, verify flow |
| F1.3 | Account activation (mock fingerprint + remote) | ✅ | Simulation modes work |
| F1.4 | Login with national ID / username / email / phone | ✅ | Multi-identifier login works |
| F1.5 | Role-based redirect after login (citizen/employee/admin/postal) | ✅ | |
| F1.6 | Local password recovery (dev only) | ✅ | Shows code in UI + logs |
| F1.7 | Session security (regeneration, CSRF, secure cookies) | ✅ | |
| F1.8 | Postal collector separate auth guard | ✅ | `/postal` routes |

---

## 2. Citizen Portal

| ID | Feature | Status | Notes |
|----|---------|--------|-------|
| F2.1 | Dashboard — profile, expiring docs, notifications, quick links, recent apps | ✅ | |
| F2.2 | Profile edit (contact, nationality, address) | ✅ | |
| F2.3 | Digital documents wallet with QR codes | ✅ | Verify all 4 doc types |
| F2.4 | Family/dependents management (add/edit/delete) | ✅ | |
| F2.5 | Vehicles & traffic violations (add vehicle, pay violation) | ✅ | |
| F2.6 | Citizen reports (official summary) | ✅ | |
| F2.7 | Applications list + detail + timeline | ✅ | |
| F2.8 | Appointments list + book/change/cancel | 🔧 | Add cancel + calendar view |
| F2.9 | Payments history + receipt PDF | 🔧 | Verify history + employee reconciliation |
| F2.10 | Notifications center (read/open/all) | ✅ | |
| F2.11 | Lost card report → police → newspaper → replacement | ✅ | Tests pass |
| F2.12 | Identity card first issue wizard | ✅ | |
| F2.13 | Identity card renewal | ✅ | |
| F2.14 | Passport first issue | 🔧 | Run test, fix |
| F2.15 | Driving license journey | ✅ | Tests pass |
| F2.16 | Birth certificate | 🔧 | Run test, fix |
| F2.17 | Identity attestation (simulation) | ✅ | |
| F2.18 | Account status page (activation progress) | ✅ | |

---

## 3. Employee Portal

| ID | Feature | Status | Notes |
|----|---------|--------|-------|
| F3.1 | Dashboard — assigned apps, stats, quick actions | ✅ | |
| F3.2 | Application review queue (filter by service, status, assigned) | ✅ | |
| F3.3 | Application detail — eligibility report, fingerprint, registry lookup | ✅ | |
| F3.4 | Review decisions (start/accept/return/reject/approve) | ✅ | |
| F3.5 | Assignment to employee | ✅ | |
| F3.6 | Deficiency resolution | ✅ | |
| F3.7 | Identity step review (photo, witnesses, previous card) | ✅ | |
| F3.8 | Document issuance review → issue → PDF | ✅ | |
| F3.9 | Delivery management (choose method, status updates) | ✅ | |
| F3.10 | Appointment slots management (create/edit) | ✅ | |
| F3.11 | Medical exam recording | ✅ | |
| F3.12 | Driving test recording (theory/practical) | ✅ | |
| F3.13 | Payment recording (manual + mock wallet) | ✅ | |
| F3.14 | Attachment review (approve/reject) | ✅ | |
| F3.15 | Citizen search + detail | ✅ | |
| F3.16 | Operational reports (index + export) | 🔧 | Add 3 new reports |
| F3.17 | Notifications center | ✅ | |
| F3.18 | Account activation review (remote + mock) | ✅ | |
| F3.19 | Document preview + PDF download | ✅ | |
| F3.20 | Identity card renewal pickup appointment | ✅ | |

---

## 4. Admin Portal

| ID | Feature | Status | Notes |
|----|---------|--------|-------|
| F4.1 | Dashboard — system stats, recent activity | ✅ | |
| F4.2 | User management (create/edit/deactivate, roles) | ✅ | |
| F4.3 | Employee permissions (per-service granular) | ✅ | |
| F4.4 | Service catalog management (20 services, JSON rules) | ✅ | |
| F4.5 | Review permissions matrix | ✅ | |
| F4.6 | Audit logs (view + export CSV) | 🔧 | Add export |
| F4.7 | Operational reports | ✅ | |
| F4.8 | Mock civil registry (CRUD persons, families, records, documents) | ✅ | |
| F4.9 | Neighborhood officials directory | ✅ | |
| F4.10 | Postal network management | ✅ | |
| F4.8 | Mock payments overview | ✅ | |
| F4.9 | Demo civil registry audits | ✅ | |
| F4.10 | Oversight feedback | ✅ | |

---

## 5. Postal Collector Portal

| ID | Feature | Status | Notes |
|----|---------|--------|-------|
| F5.1 | Collector login (separate guard) | ✅ | |
| F5.2 | Collections home + list | ✅ | |
| F5.3 | Record payment (cash/mock) | ✅ | |
| F5.4 | Logout | ✅ | |

---

## 6. Public / Unauthenticated

| ID | Feature | Status | Notes |
|----|---------|--------|-------|
| F6.1 | Home page (hero, services, stats) | ✅ | |
| F6.2 | Service catalog (20 services, requirements, guides) | ✅ | |
| F6.3 | Document verification portal (`/verify`) | 🔧 | QR scan → status page |
| F6.4 | Inquiry by reference number | ✅ | |
| F6.5 | Inquiry by national ID (my requests) | ✅ | |
| F6.5 | Contact forms (general, report, complaint, technical) | ✅ | |
| F6.6 | Appointment booking guidance | ✅ | |
| F6.7 | Civil registry guides (identity, birth, death, corrections) | ✅ | |
| F6.8 | Terms / privacy / data protection pages | ✅ | |

---

## 7. Document Generation & Verification

| ID | Feature | Status | Notes |
|----|---------|--------|-------|
| F7.1 | Identity card PDF (first issue, renewal, replacement) | 🔧 | Verify all variants |
| F7.2 | Passport PDF | 🔧 | Verify |
| F7.3 | Driving license PDF | 🔧 | Verify |
| F7.4 | Birth certificate PDF | 🔧 | Verify |
| F7.5 | QR code on PDF → `/verify/{token}` | 🔧 | End-to-end test |
| F7.6 | Digital wallet QR (SVG, base64) | ✅ | |
| F7.7 | Public verification page (status, expiry, holder) | 🔧 | UI complete |
| F7.8 | Document copies (electronic HTML) | ✅ | |
| F7.9 | Payment receipt PDF | ✅ | |
| F7.10 | Document regeneration (preserve history) | ✅ | |

---

## 8. Core Services & Business Logic

| ID | Feature | Status | Notes |
|----|---------|--------|-------|
| F8.1 | Service eligibility evaluation (citizen + service + request) | ✅ | `ServiceEligibility` |
| F8.2 | Approval readiness check (payments, exams, attachments) | ✅ | `ApprovalReadiness` |
| F8.3 | Document issuance with locking, duplicate prevention | ✅ | `IssueDocuments` + `operation_token` |
| F8.4 | Lost card workflow (report → police → newspaper → replacement) | ✅ | `LostCardWorkflow` |
| F8.5 | Mock wallet payments (OTP, idempotency, status) | ✅ | `MockPaymentGateway` |
| F8.6 | Mock civil registry (persons, families, records, documents) | ✅ | |
| F8.7 | Identity journey (visit evidence, fingerprint, admin decision) | ✅ | `IdentityJourney` |
| F8.8 | Appointment booking + slots + reminders | 🔧 | Add reminders + calendar |
| F8.9 | Notifications (in-app + email via Mailpit) | 🔧 | Enable Mailpit |
| F8.10 | Audit trail (all sensitive actions) | ✅ | `AuditTrail` |
| F8.11 | File attachment management (validation, hash, review) | ✅ | |
| F8.12 | Document renewal logic (previous doc, supersede) | ✅ | `DocumentRenewal` |

---

## 9. Infrastructure & DevOps

| ID | Feature | Status | Notes |
|----|---------|--------|-------|
| F9.1 | MariaDB 10.4.32 via XAMPP | 🔧 | Verify migrations |
| F9.2 | `.env.example` with MariaDB + Mailpit config | 🔧 | Update |
| F9.3 | `setup-demo.bat` / `setup-demo.sh` one-command setup | 📋 | Create |
| F9.4 | `DemoDataSeeder` (idempotent, realistic data) | 📋 | Create |
| F9.5 | Mailpit integration (SMTP catcher) | 📋 | Add to setup |
| F9.6 | SMS simulator page (`/dev/sms-log`) | 📋 | Create |
| F9.7 | Laravel Dusk browser tests | 📋 | Install + 3 key flows |
| F9.8 | axe-playwright accessibility tests | 📋 | Install + 10 pages |
| F9.9 | Larastan Level 5 static analysis | 📋 | Run + fix |
| F9.10 | Laravel Pint code style | 📋 | Run + fix |
| F9.11 | PHPUnit test suite on MariaDB | 📋 | All pass |
| F9.12 | Asset build (Vite) + versioned cache | ✅ | |

---

## 10. Documentation

| ID | Feature | Status | Notes |
|----|---------|--------|-------|
| F10.1 | `SYSTEM_DOCUMENTATION.md` | ✅ | Update final |
| F10.2 | `DATABASE_DOCUMENTATION.md` | ✅ | Update final |
| F10.3 | `API_DOCUMENTATION.md` | ✅ | Update final |
| F10.4 | `TEST_REPORT.md` | ✅ | Update final |
| F10.5 | `FINAL_REPORT.md` | ✅ | Update final |
| F10.6 | `ARCHITECTURE.md` (C4 + sequences) | 📋 | Create |
| F10.7 | `DESIGN_SYSTEM.md` | 📋 | Create |
| F10.8 | `DEPLOYMENT.md` | 📋 | Create |
| F10.9 | `DEMO_SCRIPT.md` (10-min timed) | 📋 | Create |
| F10.10 | ERD diagram (Mermaid) | 📋 | Create |
| F10.11 | Architecture diagram (Mermaid C4) | 📋 | Create |
| F10.12 | Feature matrix table | 📋 | Create |
| F10.13 | README.md (complete setup guide) | 🔧 | Update |

---

## Summary

| Category | Total | ✅ Complete | 🔧 Needs Fix | 📋 Planned | ❌ Out of Scope |
|----------|-------|-------------|--------------|------------|-----------------|
| Auth & Account | 8 | 7 | 1 | 0 | 0 |
| Citizen Portal | 18 | 14 | 4 | 0 | 0 |
| Employee Portal | 20 | 17 | 3 | 0 | 0 |
| Admin Portal | 10 | 8 | 2 | 0 | 0 |
| Postal Portal | 4 | 4 | 0 | 0 | 0 |
| Public | 8 | 7 | 1 | 0 | 0 |
| Document Gen | 10 | 2 | 6 | 2 | 0 |
| Core Services | 12 | 10 | 2 | 0 | 0 |
| Infrastructure | 12 | 1 | 1 | 10 | 0 |
| Documentation | 13 | 5 | 1 | 7 | 0 |
| **TOTAL** | **115** | **75** | **20** | **20** | **0** |

**Target:** 100% ✅ or 🔧 (resolved) before defense. 📋 items become ✅ during implementation phases.