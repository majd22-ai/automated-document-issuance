# Phase 2 — Live Reference Website Analysis (`https://www.absher.sa/`)

**Date:** 2026-12-21  
**Target Reference URL:** `https://www.absher.sa/` → redirected to `https://www.absher.sa/portal/landing.html?v=1`  
**Host-Verified Origin:** `https://www.absher.sa` (via VPN, browser subagent `7acdbe57-e542-499d-947c-d9af875748e3`)

---

## 1. Access Scope & Honest Disclosure

- **Gateway Page (`https://www.absher.sa/portal/landing.html?v=1`):** **Fully loaded and inspected live** across Desktop (`1440×900`), Tablet (`1024×768`), and Mobile (`390×844`), including live DOM, computed styles (`landing/css/styles_new.css?v=3.7.50`), interactive language toggle (`ar` ↔ `en`), keyboard focus, and hover transitions.
- **Inner Portal (`/wps/portal/individuals/Home/homepublic/...`):** **Blocked by upstream policy firewall** returning `HTTP 503 Service Unavailable` (`"Application Blocked ... Application: google-antigravity"`). Per strict rules, no bypass was attempted and inner `/wps/portal/` paths were not retried.
- **Host-Verified Evidence Screenshot:** `C:/Users/w3h333/.gemini/antigravity/brain/fcab755d-c514-4f52-9791-f82eeeae7271/browser_evidence/7acdbe57-e542-499d-947c-d9af875748e3/final_step_20.png`

---

## 2. Live Findings Across All 14 UI/UX Dimensions (`landing.html?v=1`)

| # | Dimension | Exact Live Measurements & Observations from `absher.sa` |
| ---: | --- | --- |
| **1** | **Header Structure** | `#nav` (`max-width: 1400px`, `margin: 0 auto`) with `.nav-items` (`height: 80px`, `margin: 0 40px`, `padding: 20px 0`, `justify-content: space-between`). RTL start: Absher logo (`70px` height desktop, `55px` mobile). RTL end: utility language toggle (`#switchLang`) + MOI logo (`50px`) + Vision 2030 logo (`50px`) separated by `border-inline-start: 1px solid #aaa; padding-inline-start: 8px`. |
| **2** | **Main Navigation Hierarchy** | Minimalist gateway: zero cluttered top-level menus on `landing.html` — only `#switchLang` utility link + 3 primary portal cards. Deep navigation lives behind `/wps/portal/` (HTTP 503 blocked). |
| **3** | **Hero / Portal Entry** | Subtle full-bleed background + faint top geometric grid SVG (`.animBG`, `opacity: 0.35`). Clean right-aligned intro block (`.top-text`, `width: 35%` desktop): `h1` "أهلاً بكم في أبشر" + concise 1-sentence subtitle, followed by a `50px` vertical gap into 3 equal portal cards (Individuals `#00663d`, Business `#05a`, Government `#9b773a`). |
| **4** | **Page Layout & Spacing** | Centered `.container` (`max-width: 1200px`) wrapping `#mid-content` (`flex-direction: column; gap: 50px; margin: 0 40px`). Calm whitespace with zero visual clutter. |
| **5** | **Service / Portal Cards** | Desktop `351.6 × 168.6px`, `border-radius: 1rem` (`16px`), crisp subtle border (`0.5px solid #e3e3e3`), soft airy shadow (`0px 17px 33px -2px rgba(28, 39, 49, 0.05)`), internal padding `32px 24px 40px`, icon on RTL-start (`40px`), `h2` + `p` stacked, and pinned bottom-end CTA `.go-link` ("دخول" + `14px` arrow at `bottom: 0; left: 25px`). |
| **6** | **Search & Filtering** | Not present on the gateway page (inner portal search blocked by HTTP 503). |
| **7** | **Login / Registration Entry** | Each full-card `<a>` acts as the clear entry point ("دخول") to its dedicated portal. Inner login forms blocked by HTTP 503. |
| **8** | **Buttons & Interactions** | Full-card clickable anchors (`cursor: pointer`) with explicit inline directional CTA ("دخول" + arrow). Client-side `#switchLang` toggles `ar`/`en` in-place. |
| **9** | **Typography Hierarchy (RTL)** | `h1`: `36px` (desktop) → `28px` (`≤991px`) → `24px` (`≤767px`) → `22px` (`≤576px`), `line-height: 1.5`. `h2`: `24px` → `18px` (`≤576px`). Body `p`: `16px` (`#555`, `line-height: 1.5`) → `14px` (`≤576px`). |
| **10** | **Spacing & Alignment** | `32px` horizontal grid gap between cards (`40px` outer margin) on Desktop (`1440px`) and Tablet (`1024px`); `30px` vertical gap on Mobile (`390px`, `85%` centered card width). |
| **11** | **Responsive Behavior** | `1440px`: 3 horizontal cards (`351.6×168.6px`) + right-aligned hero. `1024px`: 3 narrower horizontal cards (`293.3×192.6px`). `≤991px`: hero centers (`100%`). `390px`: single-column vertical stack where cards compact into sleek horizontal rows (`102–123px` height, icon right + text left, `.go-link` hidden to save vertical space). |
| **12** | **Footer Organization** | No `<footer>` on `landing.html?v=1` (inner portal footer blocked by HTTP 503). |
| **13** | **Accessibility & Usability** | Strong text contrast (`#000`/`#555` on `#fff` ≥ `7.4:1`), clear keyboard Tab focus ring. **Gap we will NOT copy:** Absher's gateway uses `0` semantic HTML5 landmarks (`<div>` instead of `<header>/<nav>/<main>/<footer>`) and omits HTML `dir="rtl"`. Our Laravel project keeps its superior semantic landmarks and `dir="rtl"`. |
| **14** | **Hover States & Transitions** | Smooth `transition: background 0.3s ease` full-card fill on hover: card background transitions to portal theme color, text (`h2`, `p`, `.go-link`) flips to `#fff`, and arrow/icon invert cleanly. |

---

## 3. Distilled Absher UX Principles to Adapt (Without Copying Branding)

1. **Airy, High-Trust Card Anatomy:** `16px` (`1rem`) radius, subtle `1px` border, soft elevation (`0 17px 33px -2px rgba(28, 39, 49, 0.05)`), `32px` desktop grid gap, and pinned bottom-end directional CTA (`تقديم / عرض` + arrow).
2. **Smooth Full-Card / Accent Hover Feedback:** `0.25s–0.3s ease` hover transition adapted to **our** canonical cyan `#149fbe` / `#107f98` and gold `#d9b83f` palette (never Absher's green), with `prefers-reduced-motion: reduce` support.
3. **Calm RTL Typographic Scale:** Clear `h1` (`32–36px` → `22–24px` mobile) → `h2` (`22–24px` → `18px` mobile) → `p` (`15–16px` → `14px` mobile) with `line-height: 1.5–1.7` and `≥7:1` body contrast.
4. **Compact Mobile Card Pattern (`390px`):** Horizontal icon-start + stacked-text compact cards on mobile so users see more choices without excessive scrolling.
5. **Keep Our Strengths Over Absher:** Preserve our semantic `<header>/<nav>/<main>/<footer>` landmarks, `dir="rtl"`, full 3-column footer, agency emblems, and add instant service search/filtering on `/e-services` (19 services).
