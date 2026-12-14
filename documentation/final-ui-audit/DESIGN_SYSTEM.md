# Design System

## Source of truth
- Entry: `backend/public/css/app.css` — manifest of `@import`s only.
- Parts (loaded in cascade order):
  1. `tokens.css` — CSS custom properties (:root palette, radii, shadows, fonts)
  2. `base.css` — buttons, cards, forms, badges, tables (Bootstrap-coexisting)
  3. `website-core.css` — header, hero, sections, job/category/company cards
  4. `dashboard.css` — sidebar, topbar, KPI cards, filters, auth, timeline, kanban, chat
  5. `utilities.css` — spacing/text helpers
  6. `website-footer.css` — footer
  7. `dashboard-responsive.css` — mobile sidebar media queries
  8. `website-components.css` — all public-site components (status badges, job detail, pricing, chat, autocomplete, etc.)
  9. `interactions.css` — micro-interactions, focus states, skeletons, reduced-motion, print

## Palette (unchanged, verified)
- Primary #7138E8 · Secondary #3155EF · Accent #13B8A6 · Sidebar #19143D/#120E30
- Page bg #F7F8FC · Card #FFF · Text #111827/#64748B · Border #E5E7EB
- Success #22C55E · Warning #F59E0B · Danger #EF4444 · Info #3B82F6
- Gradient: linear-gradient(135deg,#7138E8,#3155EF)
- Fonts: Inter (body), Poppins (headings)

## Rules
- Never hardcode hex colors in views — use var(--token).
- Component classes documented in COMPONENT_INVENTORY.md.
- Internal reference: /admin/design-system (admin role only).
