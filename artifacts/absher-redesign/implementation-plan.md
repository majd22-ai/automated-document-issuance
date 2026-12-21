# Phase 6 — Professional Implementation Plan (Awaiting Approval)

**Date:** 2026-12-21  
**Status:** **PENDING HUMAN APPROVAL (Phase 7 Gate — ZERO project files modified yet)**

---

## A. Project Objectives
Elevate the UX clarity, service discoverability, visual polish, and WCAG 2.2 AA accessibility of the `e-issuance` Laravel 12 platform using Absher-inspired e-government UX patterns while **strictly preserving 100% of the project's existing Yemeni visual identity, colors, logos, images, header/footer identity, and backend architecture**.

## B. Current Design Assessment
- Strong foundation: 352 routes, RTL Arabic layout, 52 Blade components, 655 Unit/Feature + 20 Integration tests passing, 0 security vulnerabilities, 8/10 pages already 0-violation WCAG 2.2 AA.
- Concrete opportunities:
  1. Add instant search + sector filter tabs to `/e-services` (19 services) and replace inline card styles with a reusable Blade component.
  2. Add a task-first quick-action strip on `/` and surface `/verify` cleanly in top navigation.
  3. Remediate the 2 remaining WCAG 2.2 AA contrast findings (`home`: 2 nodes, `employee-dashboard`: 5 nodes) to reach **0 Critical / 0 Serious across all 10 audited pages**.
  4. Polish card elevation, focus rings, spacing rhythm, and `prefers-reduced-motion` support across Desktop (`1440px`), Tablet (`1024px`), and Mobile (`390px`).

## C. Live-Verified Absher UX Patterns to Adopt
*(Measured live on `https://www.absher.sa/portal/landing.html?v=1` at `1440px`, `1024px`, and `390px`; inner `/wps/portal/` was blocked by HTTP 503 and is NOT guessed.)*
- **Airy Card Anatomy:** `1rem` (`16px`) border-radius, subtle `1px` border, soft elevation (`0 17px 33px -2px rgba(28, 39, 49, 0.05)`), `32px` desktop/tablet grid gap, pinned bottom-end directional CTA (`arrow-left`).
- **Smooth Hover Transition:** `transition: background 0.25s ease, transform 0.2s ease` adapted to **our** cyan `#149fbe` / `#107f98` and gold `#d9b83f` palette (with `prefers-reduced-motion: reduce` support).
- **Compact Mobile Cards (`≤576px` / `390px`):** Horizontal icon-start + stacked-text layout so portal choices fit cleanly without vertical bloat.
- **Calm Responsive Typography Scale:** `h1` (`32–36px` → `22–24px`), `h2` (`22–24px` → `18px`), `p` (`15–16px` → `14px`) with `≥7:1` text contrast.
- **Task-First Discovery:** Quick-action strip on `/` + instant Arabic search & sector filter pills on `/e-services` (19 services).

## D. Existing Brand Elements to Preserve (Untouched)
- Color palette (`#149fbe`, `#107f98`, `#edf9fc`, `#d9b83f`, `#f5e9b9`, `#30343b`, `#ffffff`).
- All official Yemeni logos, emblems, `platform-interior.webp`, `unified-issuance-building.webp`, and service document photos.
- Existing header identity (`gov-contact-strip`, 4 dropdowns, `account-navigation`) and 3-column footer identity (`public-footer.blade.php`).
- System Arabic RTL typography (`system-ui, sans-serif`, 100% offline-capable).
- All 352 routes, controllers, policies, auth guards, migrations, PDF/QR generators, and tests.

## E. Proposed Component Improvements & G. Blade Components
- **Create:** `resources/views/components/service-catalog-card.blade.php` — reusable, accessible service card replacing inline styles in `e-services.blade.php`.
- **Update:** `resources/views/public/home.blade.php` — add compact 4-item quick-action strip (Verify, Track, E-Services, Appointments) preserving hero photo and divider.
- **Update:** `resources/views/public/e-services.blade.php` — add instant search bar, sector filter pills, live count, empty state, and use `<x-service-catalog-card>`.
- **Update:** `resources/views/components/public-header.blade.php` — add direct «التحقق من الوثائق» link to `/verify` without changing header structure or colors.

## F. Page-by-Page Implementation Plan
1. **Slice 1 — Accessibility Contrast Fix (`home` + `employee-dashboard`):** Inspect exact 7 nodes from `e2e/a11y.spec.js`, darken only failing text/badge contrast ratios in CSS, re-run `e2e/a11y.spec.js` to confirm **0 Critical, 0 Serious** across all 10 pages.
2. **Slice 2 — E-Services Catalog Upgrade (`/e-services`):** Extract `<x-service-catalog-card>`, add CSP-safe `public/js/service-catalog-filter.js` (live Arabic normalized search + sector filter pills + empty state), test on `1440px`, `1024px`, `390px`.
3. **Slice 3 — Homepage Quick-Action Strip & Header Verify Link (`/` + header):** Add quick-action strip below hero + `/verify` link in nav, verify zero horizontal overflow and preserved hero/header/footer identity.
4. **Slice 4 — Final QA & Visual Comparison:** Run Playwright (`smoke`, `full-journeys`, `demo-defense-verification`, `a11y`), PHPUnit regression, `pint --test`, `npm run build`, and generate `artifacts/absher-redesign/final-report.md` with before/after screenshots.

## H. CSS & JavaScript Changes
- **CSS:** Update `public/css/portal-theme.css` and `public/css/operations-workspace.css` (additive utility classes for quick-action strip, filter bar, service cards, `prefers-reduced-motion`, and contrast fixes on the 7 flagged nodes).
- **JS:** Create `public/js/service-catalog-filter.js` (strictly external file compliant with `Content-Security-Policy: script-src 'self'`, zero inline scripts, zero new npm dependencies).

## I. Responsive Implementation Strategy
- Fluid CSS Grid (`repeat(auto-fit, minmax(min(100%, 280px), 1fr))`).
- Verified at `1440×900` (Desktop), `1024×768` (Tablet), and `390×844` (Mobile) with `overflow <= 2px` and `>=44px` touch targets.

## J. Backend Compatibility Considerations
- **Zero backend changes:** No migrations, no route changes, no controller logic changes, no model changes, no auth guard changes.
- Progressive enhancement: `/e-services` remains 100% functional even if JavaScript is disabled.

## K. Complete List of Files That WILL Be Modified / Created (Upon Approval)
1. `resources/views/components/service-catalog-card.blade.php` *(new)*
2. `public/js/service-catalog-filter.js` *(new)*
3. `resources/views/public/e-services.blade.php` *(update)*
4. `resources/views/public/home.blade.php` *(update)*
5. `resources/views/components/public-header.blade.php` *(update)*
6. `public/css/portal-theme.css` *(update)*
7. `public/css/operations-workspace.css` *(update)*
8. `artifacts/absher-redesign/final-report.md` *(new after QA)*

## L. Complete List of Files That MUST Remain Untouched
- `public/css/platform-colors.css` (brand palette canonical file)
- `public/css/service-banner.css` & `resources/views/components/service-banner.blade.php`
- `resources/views/components/public-footer.blade.php`
- All files in `public/assets/images/` (logos, emblems, hero/service images)
- All files in `app/`, `routes/`, `database/`, `config/`
- `e_issuance` database (zero DB changes)

## M. Testing & Visual Verification Strategy
- Before/after Playwright screenshots at `1440px`, `1024px`, and `390px` on `/`, `/e-services`, `/employee/dashboard`, `/verify`.
- Re-run `e2e/smoke.spec.js`, `e2e/demo-defense-verification.spec.js`, and `e2e/a11y.spec.js` (targeting 0 Critical + 0 Serious on all 10 pages).
- Re-run `php vendor/bin/pint --test`, `php scripts/test_blade.php`, `npm run build`, and targeted PHPUnit feature tests (`Home`/`Public`/`Employee`).

## N. Risks & Rollback Strategy
- **Risk 1:** CSS selector specificity conflict with existing `portal-theme.css` or `operations-workspace.css`. *Mitigation:* Scope all new styles under dedicated `.gov-quick-actions`, `.gov-catalog-*` classes and verify visually on all 3 viewports.
- **Risk 2:** Inner Absher `/wps/portal/` pages returned `HTTP 503` ("Application Blocked") even over VPN, while the official gateway (`landing.html?v=1`) was fully inspected live across `1440px`/`1024px`/`390px`. *Mitigation:* All adopted measurements come strictly from the live gateway analysis + verified `e-issuance` UX gaps, with zero unverified assumptions.
- **Rollback:** All changes will be isolated in clean atomic Git commits on top of current `HEAD` (`98bb845`), reversible with a single `git revert`.

## O. Priorities & Phases
1. **Priority 1:** WCAG 2.2 AA contrast fixes (`home` + `employee-dashboard`).
2. **Priority 2:** `/e-services` reusable card component + instant search & sector filter pills.
3. **Priority 3:** Homepage quick-action strip + `/verify` top-nav link.
4. **Priority 4:** Full QA, screenshots, and `final-report.md`.

## P. Expected Results
- Cleaner, faster service discovery across all 19 services.
- **0 Critical & 0 Serious** WCAG 2.2 AA violations across all 10 audited pages.
- 100% preserved Yemeni visual identity, colors, images, header/footer, and Laravel backend.
- Zero regressions in PHPUnit, Playwright, CSP, or Vite build.

---

## Changes Requiring Explicit Approval Before Phase 8
1. Approving the 7 frontend files listed in Section K (zero backend/DB/route changes) based on the live `absher.sa` gateway analysis.
