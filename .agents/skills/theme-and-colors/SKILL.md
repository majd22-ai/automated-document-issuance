---
name: theme-and-colors
description: Establishes harmonious color systems using the 60-30-10 rule, semantic CSS tokens, and WCAG 2.2 AA contrast. Use when designing palettes, unifying brand themes, reviewing color contrast, or refactoring hardcoded colors into design tokens.
---

# Theme & Color Systems (60-30-10 Rule)

## The 60-30-10 Rule
- **60% Dominant (Neutral Base):** Calm page backgrounds and open breathing room (e.g., pure white, soft ivory, cool off-white).
- **30% Secondary (Structure & Surfaces):** Cards, headers, footers, sidebars, typography, and structural dividers.
- **10% Accent (Action & Focus):** Primary buttons, active navigation states, key badges, and focus rings.

## Token Architecture
1. **Primitive tokens:** Raw palette values (`--slate-800`, `--gold-500`).
2. **Semantic tokens:** Purpose-driven aliases (`--bg-page`, `--surface-card`, `--text-primary`, `--brand-primary`, `--border-subtle`).
3. **Status tokens:** Distinct semantic colors for `success`, `warning`, `danger`, and `info` — always paired with text or an icon (never color alone).

## Contrast & Accessibility (WCAG 2.2 AA)
- Normal text (`< 18px`): minimum **4.5:1** contrast ratio against its background.
- Large text (`>= 18px` bold or `>= 24px`) & UI boundaries/icons: minimum **3:1**.
- Always check interactive states (`hover`, `active`, `focus-visible`, `disabled`).
- Avoid putting white text on pale yellow/gold/beige surfaces; pair light warm surfaces with deep charcoal/navy ink.
