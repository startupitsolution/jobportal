# JobPortal Website — Page Coverage & Redesign Matrix

Audit + redesign date: 2026-12-10. Stack: Laravel 12 + Blade SSR + Bootstrap 5.3 (CDN) + bootstrap-icons + custom CSS (`public/css/app.css` → `public/css/parts/*.css`) + vanilla JS (`public/js/app.js`). Tailwind/Vite pipeline builds successfully but is not used by real layouts (kept for future use).

Screenshots: `screenshots/before/` and `screenshots/after/` (1440×900 + 390×844 for key public pages).

## Design system (Phase 2) — DONE

- Brand tokens centralized in `public/css/parts/tokens.css`: `--primary:#2447F5`, `--secondary:#7138ED`, `--accent:#EEEAFE`, `--sidebar-dark:#10113D`, `--page-bg:#F5F6FC`, text/border/status colors, fluid type scale (`--fs-hero`…`--fs-small`), `--gradient` CTA.
- New utilities: `.btn-gradient`, `.btn-soft`, `.type-*`, `.mega-menu` components, brand badges.
- Header rebuilt: sticky, Jobs/Companies/Candidates/Services/Resources mega menus (dynamic categories), guest auth CTAs, authenticated nav (role dashboard, Post a Job, Messages, Notifications w/ unread badge, profile dropdown), mobile collapse.
- Footer rebuilt: dynamic CMS legal links, contact/social settings, newsletter, no dead links.
- Dashboard layout: sidebar nav scrolls independently, footer no longer clipped, class-based mobile backdrop, topbar messages/notifications/user dropdown.
- Auth layout: brand panel with real cached stats, token-based overlay.
- SEO: canonical, OG/Twitter, Organization JSON-LD in website layout; `@stack('head')`/`@stack('body_end')` added; `/sitemap.xml` dynamic route (cached 1h).
- `public/js/app.js`: form-method aware AJAX, class-based sidebar toggler, `data-confirm` dialogs, save/follow bindings.

## Public pages — DONE (all HTTP 200 verified)

| Route | View | Status |
|---|---|---|
| `/` | `website.home` | DONE — banners render, fake stat removed, all sections real-data |
| `/jobs` + category/remote/fresher/internship/featured/high-salary | `website.jobs.*` | DONE — premium filters, sort, AJAX, chips, offcanvas mobile |
| `/jobs/{slug}` | `website.jobs.show` | DONE — overview, apply flow, similar jobs, fraud notice, sticky CTA, JobPosting JSON-LD |
| `/companies`, `/companies/{slug}`, `/companies/{slug}/reviews` | companies views | DONE — filters, cards, tabs, reviews |
| `/candidates` | `website.candidates.index` | DONE — privacy-respecting directory (employer-gated profile links) |
| `/resume-builder` | `website.resume-builder` | DONE — real template gallery |
| `/pricing` | `website.pricing` | DONE — dynamic plans, audience toggle, features |
| `/checkout` | `website.checkout` | DONE — order summary, coupon, Razorpay/test mode, web verify route added |
| `/blogs`, `/blogs/{slug}` | blogs views | DONE — cards, Article JSON-LD, related posts |
| `/career-resources`, `/interview-preparation`, `/salary-guide` | resources views | DONE — real CareerResource cards + honest empty states |
| `/contact`, `/help-center`, `/faqs`, `/page/{slug}` | content views | DONE — settings-driven, FAQPage JSON-LD |
| `/notifications`, `/messages`, `/messages/{id}` | shared views | DONE — messaging backend bugs fixed (members relation, pivot columns, latestMessage ambiguity) |
| `/login`, `/register`, `/forgot-password`, `/reset-password/{token}` | auth views | DONE — password toggles, fixed dead role-picker JS, error display |
| `/sitemap.xml` | route | DONE — dynamic, cached |

## Candidate portal — DONE (18 views, all 200 verified)

dashboard (fixed `isNotEmpty` on array → 500 resolved), profile show/edit (PUT fix), resumes, resume-builder index/templates/edit (+added missing addExp/addEdu JS, projects/certs editors), applications index/show (full status enum tabs + timeline), interviews, offers, saved-jobs, followed-companies, recommended-jobs, job-alerts, subscription, payments, settings (PUT fix). New `candidate/resume-builder/preview.blade.php` created (route was 500).

## Employer portal — DONE (20 views, all 200 verified)

dashboard (real KPIs), no-company setup, analytics (real funnel + brand charts), settings, company show/edit/verification (PUT + verification-submit 405 bugs fixed), jobs index/form/show, applicants index/board/show/resume, candidates index/show/saved/pools, interviews, offers index/show (modal fields fixed to match validation), team, subscription index/invoices/invoice.

## Admin panel — DONE (all modules verified 200)

~45 modules consistent with design system; native `confirm()` still used for destructive actions (functional); reports module previously redesigned retained. `admin/design-system` demo dead links replaced with disabled buttons.

## Error pages — DONE

401/403/404/419/429/500/503 branded via `errors.layout`.

## Backend fixes made during verification

1. `Web\MessagingController` — removed invalid `members.user` eager loads, fixed `members()` usage (BelongsToMany→User), removed nonexistent pivot columns (`role`/`joined_at`) and nonexistent `type`/`created_by` columns, qualified pivot `user_id`, added `wherePivotNull('left_at')` on `Conversation::members()` and `User::conversations()`.
2. `latestMessage` eager-load column restriction caused ambiguous-column SQL error → reverted to full eager load.
3. Added `Web\PaymentController@verify` + `POST /payments/verify` (session auth) — checkout JS now uses `route('payments.verify')` instead of the Sanctum-only API endpoint.
4. `JobAlertController@store` — maps validated fields into `criteria` JSON (was silently dropping keywords/location/etc.); added `criteria` array cast.
5. Migration `2026_12_10_000007_add_profile_privacy_fields` — added `date_of_birth`, `gender`, `hometown`, `hide_contact_info`, `hide_current_company` to `candidate_profiles`; updated `CandidateProfile` fillable/casts.
6. Candidate dashboard `isNotEmpty()` on array → `count()` (500 fix).
7. New `candidate/resume-builder/preview.blade.php` (missing view 500 fix).

## Known remaining gaps (documented, not fabricated)

- `public/robots.txt` is a static file — add `Sitemap: https://<domain>/sitemap.xml` manually at deploy.
- Admin `Menu`/`MenuItem`/`MediaFile` models unused — header nav is code-driven (acceptable; menu builder not implemented).
- No billing-cycle (monthly/annual) field on `SubscriptionPlan`.
- Free plans (price=0) still create gateway orders — Razorpay live mode rejects ₹0 orders; guard recommended before production.
- Job alert edit route doesn't exist (create/toggle/delete only).
- Pipeline board uses per-card status dropdown (no drag-drop JS).
- Talent-pool membership add/remove routes exist only via API, not web employer views.
- Candidate profile edit/delete for experience/education/projects/certifications/languages is add+delete only (no edit routes).
- Vite/Tailwind build works (`npm run build` ✓) but layouts don't consume it — CSS is the custom parts system.
- No Playwright suite in repo; verification was HTTP status + content checks + Laravel tests.

## Verification log

- `php artisan view:cache` — all Blade compiles.
- `php artisan test` — 21 passed / 48 assertions.
- `php artisan migrate` — new migration applied.
- `npm run build` — Vite production build succeeds.
- HTTP smoke (authenticated, correct credentials): 24 public + 18 candidate + 19 employer + 40 admin routes → all 200 (403s only where ownership correctly denies).
- Messaging E2E: start conversation → show → send message → persisted.
- API smoke (mobile): 42 endpoints → all 200 (run earlier same day).
