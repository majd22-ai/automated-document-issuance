---
name: responsive-ui-design
description: Designs and audits responsive, mobile-first web and app interfaces across phone, tablet, and desktop breakpoints. Use when building responsive layouts, fixing horizontal overflow, adapting grids/tables/navigation for mobile, or verifying RTL responsiveness.
---

# Responsive UI Design (Mobile-First)

## Core Principles
- Design mobile-first starting at `360px–390px`, then progressively enhance upward (`640px`, `768px`, `1024px`, `1280px+`).
- Never use fixed pixel widths on containers that can overflow narrow viewports; prefer `min(100%, ...)` and `minmax(0, 1fr)`.
- Use CSS Grid and Flexbox with logical properties (`margin-inline`, `padding-inline`, `inset-inline-start`) for seamless RTL/LTR support.
- Wrap wide data tables in horizontally scrollable containers (`overflow-x: auto`) instead of breaking page layout.

## Breakpoints & Verification Checklist
1. **Mobile (`390×844`):** Zero horizontal scroll (`scrollWidth <= innerWidth`), single-column forms/cards, touch targets `>= 44×44px`, readable font sizes (`>= 16px` on inputs to avoid iOS zoom).
2. **Tablet (`768×1024`):** Clean 2-column grids, collapsible sidebar or drawer navigation.
3. **Desktop (`1280×800` / `1440×900`):** Balanced multi-column layouts with comfortable reading line lengths (`<= 75ch`).
4. **Media:** Always constrain images (`max-width: 100%; height: auto;`) and provide explicit `width`/`height` or `aspect-ratio` to prevent CLS.
5. **Safe Areas:** Respect `env(safe-area-inset-*)` for notched devices on sticky/fixed elements.
