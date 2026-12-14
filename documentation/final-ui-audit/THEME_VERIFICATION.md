# Theme Verification

## Baseline recorded BEFORE this audit's changes
Tokens live in `backend/public/css/parts/tokens.css` (extracted verbatim from the
previously approved `public/css/app.css` — the split preserved every declaration).

| Token | Value | Status |
|---|---|---|
| --primary | #7138E8 | UNCHANGED |
| --primary-dark | #5B2BC4 | UNCHANGED |
| --secondary | #3155EF | UNCHANGED |
| --accent | #13B8A6 | UNCHANGED |
| --sidebar-dark / -darker | #19143D / #120E30 | UNCHANGED |
| --page-bg / --card-bg | #F7F8FC / #FFFFFF | UNCHANGED |
| --text-primary / -secondary | #111827 / #64748B | UNCHANGED |
| --border | #E5E7EB | UNCHANGED |
| --success/--warning/--danger/--info | #22C55E/#F59E0B/#EF4444/#3B82F6 | UNCHANGED |
| --gradient | linear-gradient(135deg,#7138E8,#3155EF) | UNCHANGED |
| Fonts | Inter + Poppins | UNCHANGED |

## Propagation
- Website/auth/dashboard layouts all load the same `css/app.css` manifest → theme is
  single-source; admin Branding settings (Setting::get) drive site_name/logo.
- Flutter uses its own theme constants (mobile/lib/core/theme) — not modified.
- No seeder overwrites theme settings.
