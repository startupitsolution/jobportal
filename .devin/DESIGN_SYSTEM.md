# JobPortal Design System

Unified design language shared by the Laravel web portals (Bootstrap 5.3)
and the Flutter mobile app.

## Brand tokens

| Token | Value | Usage |
|---|---|---|
| Primary | `#7138E8` | CTAs, links, active states, brand mark |
| Primary dark | `#5B2BC4` | Hover/pressed |
| Secondary | `#3155EF` | Gradient end, info accents |
| Accent | `#13B8A6` | Success-adjacent highlights |
| Gradient | `135deg #7138E8 → #3155EF` | Hero surfaces, logo badge |
| Background | `#F6F7FB` | Page background |
| Surface | `#FFFFFF` | Cards, inputs |
| Border | `#E6E8F0` | Card/input borders |
| Text primary | `#1E293B` | Headings, body |
| Text secondary | `#64748B` | Meta, labels |
| Text muted | `#94A3B8` | Placeholders, hints |
| Success | `#16A34A` | Approved/paid/hired |
| Warning | `#F59E0B` | Pending/scheduled/trialing |
| Danger | `#DC2626` | Rejected/failed/cancelled |
| Info | `#2563EB` | Neutral statuses |

Flutter equivalents live in `mobile/lib/core/theme/app_theme.dart`
(`AppColors`, `AppTheme.light`). Web equivalents are CSS custom
properties in `backend/public/css/app.css` (`:root`).

## Typography

- Font: **Inter** (web: Google Fonts; Flutter: platform default).
- Scale: page titles 24–28px/800, section headers 16–18px/700,
  body 14px/400, meta 12–13px, badges 11px/600.

## Web components (Blade)

Reusable classes in `public/css/app.css` + partials:

- `.kpi-card` — dashboard stat tiles (icon, value, delta).
- `.status-badge` + `status-*` modifiers — status pills.
- `.candidate-avatar` — initials avatar.
- `.skill-chip` — skill tag.
- `.kanban-board` / `.kanban-column` — applicant pipeline board.
- `.empty-state` — icon + message + CTA.
- `.info-label` — uppercase meta label.
- `.card`, `.card-header`, `.card-body` — Bootstrap base.
- `.btn`, `.btn-primary`, `.btn-outline-*`, `.btn-soft`.

Layouts: `layouts.website` (public), `layouts.dashboard` (all
portals), `layouts.auth` (login/register/password). Sidebars:
`partials.sidebar-{candidate,employer,admin}`.

## Flutter components

`mobile/lib/core/widgets/app_widgets.dart`:

- `AppButton` — primary/outline CTA with loading state.
- `AppTextField` — labeled input with validation.
- `AppCard` — bordered rounded card, optional tap.
- `AppAvatar` — initials avatar with network image fallback.
- `StatusBadge` — status pill (`colorFor` maps backend statuses
  to semantic colors; keep in sync with web `.status-*`).
- `LoadingView`, `EmptyState`, `ErrorView` — async states.
- `SectionHeader`, `InfoRow` — dashboard/detail building blocks.
- `showApiError`, `showSuccess` — snackbar helpers.

Theme: `AppTheme.light` (Material 3, `AppColors`).

## Status color mapping (both platforms)

- Green/success: `active, approved, paid, success, hired, accepted, completed, verified`
- Amber/warning: `pending, in_review, scheduled, trialing, processing`
- Red/danger: `rejected, declined, failed, cancelled, expired, suspended`
- Grey/muted: `draft, withdrawn, closed`
- Blue/info: everything else

## API contract

- Base: `{host}/api/v1` — envelope `{ success, message, data }`;
  paginated endpoints return `data = { items, pagination }`.
- Auth: Sanctum bearer token (`Authorization: Bearer <token>`),
  obtained via `POST auth/login` / `auth/register`.
- Web portals use session auth + CSRF; API/mobile uses tokens.
