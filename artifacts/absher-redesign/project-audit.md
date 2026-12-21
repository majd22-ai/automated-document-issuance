# Phase 4 — Laravel Project Audit (Read-Only)

**Date:** 2026-12-21  
**Workspace:** `c:\Users\w3h333\e-issuance`  
**Audit Method:** Graphify knowledge graph (`graphify-out/graph.json`, `5,531` nodes) + read-only inspection of `package.json`, `vite.config.js`, layouts, components, CSS/JS, and routes. **Zero files modified.**

---

## 1. Core Stack & Versions

| Component | Verified Value |
| --- | --- |
| **Laravel** | `12.77.0` |
| **PHP** | `8.2.12` |
| **Database** | MariaDB `10.4.32` (XAMPP) / SQLite (Unit/Feature tests) |
| **CSS Framework** | Tailwind CSS `^4.0.0` (`@tailwindcss/vite ^4.0.0`) + custom CSS tokens (`platform-colors.css`, `portal-theme.css`, `design-system.css`) |
| **Build Tool** | Vite `7.3.8` (`laravel-vite-plugin ^2.0.0`) |
| **Frontend JS** | Vanilla JS (44 modular scripts in `public/js/`) — **No Livewire, No Inertia, No Bootstrap, No Vue/React** |
| **Testing & A11y** | PHPUnit `11.5` (655 Unit/Feature + 20 Integration), Playwright `^1.66.1`, `@axe-core/playwright ^4.14.1` |
| **Routes** | `352` routes split across `routes/web.php`, `routes/admin.php`, `routes/postal.php`, `routes/demo_registry.php` |
| **Auth Guards** | Dual session guards: `web` (`citizen`, `employee`, `admin`) + `postal` (`PostalCollector`) |

---

## 2. Layouts, Components & Views Inventory

- **Layouts (`resources/views/layouts/`):**
  - [public.blade.php](file:///c:/Users/w3h333/e-issuance/resources/views/layouts/public.blade.php) — Primary RTL shell (`lang="ar" dir="rtl"`) used by public, citizen, employee, and admin pages.
  - `auth.blade.php` — Extends `layouts.public` for login/register/recovery.
  - `operations-tool-fragment.blade.php` — Partial shell for operations drawer fragments.
  - `resources/views/postal/layout.blade.php` — Standalone layout for Postal Collector portal.
- **Reusable Blade Components (`resources/views/components/`):** **52** Blade components, including:
  - `public-header.blade.php` (top disclaimer strip + main nav with 4 dropdowns + `account-navigation`)
  - `public-footer.blade.php` (3-column collapsible mobile footer + copyright)
  - `service-banner.blade.php` & `page-banner.blade.php` (agency emblems + Yemeni official imagery)
  - `workspace-dashboard.blade.php`, `workspace-heading.blade.php`, `workspace-quick-links.blade.php`, `operations-sidebar.blade.php`, `operations-tools.blade.php`
  - `confirm-dialog.blade.php`, `responsive-image.blade.php`, `icon.blade.php`
- **Public Views (`resources/views/public/`):** 15 views (`home.blade.php`, `e-services.blade.php`, `inquiries.blade.php`, `inquiry.blade.php`, `verify.blade.php`, `contact.blade.php`, `appointments.blade.php`, `platform-info.blade.php`, and 6 service guide/catalog views).
- **Dashboards:** `citizen/dashboard.blade.php`, `employee/dashboard.blade.php`, `admin/dashboard.blade.php` + `admin/reports/index.blade.php`, `postal/home.blade.php`.

---

## 3. Files Responsible for Current Visual Identity (MUST PRESERVE)

| Identity Element | Source Files | Exact Values / Assets |
| --- | --- | --- |
| **Brand Color Palette** | `public/css/platform-colors.css`, `resources/css/design-system.css` | Primary Cyan `#149fbe`, Hover `#107f98`, Soft `#edf9fc`, Official Gold `#d9b83f`, Soft Gold `#f5e9b9`, Ink `#30343b`, Surface `#ffffff` |
| **Official Logos & Imagery** | `public/assets/images/banner/*`, `public/assets/images/logos/*`, `public/assets/images/services/*` | Yemeni Republic emblem, MOI logo, Unified Issuance logo, `platform-interior.webp`, `unified-issuance-building.webp`, document photos |
| **Header & Footer Identity** | `resources/views/components/public-header.blade.php`, `resources/views/components/public-footer.blade.php`, `public/css/portal-theme.css`, `public/css/service-banner.css` | Academic disclaimer strip, RTL nav bar, agency banner, 3-column dark footer |
| **Typography** | `resources/css/design-system.css`, `public/css/portal-theme.css` | System Arabic RTL stack (`system-ui, sans-serif`), `16px` body (`line-height: 1.7`) — works 100% offline |

---

## 4. Key UI/UX Gaps Identified in Current Implementation

1. **Inline Styles in Key Catalog Pages:** `resources/views/public/e-services.blade.php` uses repeated inline `style="..."` blocks instead of reusable Blade card components and dedicated CSS classes.
2. **No Instant Service Search / Sector Filter:** On `/e-services` (19 services across multiple sectors) and `/`, users must scroll through all cards without an instant client-side filter or sector tabs.
3. **Top-Level Discovery of `/verify`:** The public Document Verification Portal (`/verify`) is not directly exposed as a primary quick-action on the homepage hero/quick-strip or main navigation bar.
4. **WCAG 2.2 AA Contrast Findings (Verified via `e2e/a11y.spec.js`):**
   - `home` (`/`): 2 nodes with `SERIOUS color-contrast` violation.
   - `employee-dashboard` (`/employee/dashboard`): 5 nodes with `SERIOUS color-contrast` violation.
   - *(All other 8 audited pages already have 0 violations!)*
5. **CSS Cascade Fragmentation:** `platform-colors.css` overrides tokens from `design-system.css`, and `portal-theme.css` overrides border-radius tokens (documented in `HCI_PHASE2_DESIGN_TOKENS.md`). Any new UI polish should consume existing canonical CSS variables without altering brand colors.
