# Website UI Fix & Redesign — Report

## Root cause of the broken UI

1. **Missing component CSS (primary cause).** The site does not actually use Vite —
   `vite.config.js`/Tailwind are configured but unused (no `@vite` in any Blade view,
   no `node_modules`, no `public/build`). Pages load Bootstrap 5.3 via CDN plus the
   hand-written `public/css/app.css`. A class audit found **hundreds of custom classes
   used in views but never defined** in `app.css`: `.status-badge` + all `status-*`
   modifiers, `.candidate-avatar`, `.info-label`, `.hero*`, `.search-field`,
   `.testimonial-*`, `.blog-*`, `.pricing-*`, `.job-card-header`, `.flag-*`,
   `.filter-panel`, `.company-*`, `.chat-*`, `.template-*`, `.role-*`, `.auth-*`, etc.
   Result: unstyled badges, invisible cards, broken hero, plain text everywhere.
2. **Dead interactive controls.** The job "Save" button and company "Follow" button
   had no working JS (`JP` helper was referenced but never defined; follow used a
   non-existent DELETE route). Both are now wired in `public/js/app.js` with a `JP`
   compatibility alias.
3. **Homepage ignored admin sections.** `homepage_sections` enables 21 sections but the
   view only rendered ~12 (no recommended jobs, resume promo, how-it-works, employer
   CTA, success stories, app promo, newsletter). All are now rendered.
4. **Minor**: `config('app.name')` nested inside a Blade string caused a 500;
   `resume_templates.thumbnail` → `preview_image`; hardcoded "J" logos → dynamic
   `site_name` initial; dead social-login buttons removed.

## Files modified

- `public/css/app.css` — grew 368 → ~830 lines; added ~40 component groups
  (status badges, hero, page-hero, search, chips, cards, testimonials, blogs,
  pricing, job detail, filters, chat, resume templates, auth, misc widgets).
- `public/js/app.js` — added save-job, follow-company handlers; `window.JP` alias.
- `resources/views/website/home.blade.php` — new hero (gradient headline, keyword
  chips, KPI stat cards), added 7 missing sections.
- `resources/views/website/partials/header.blade.php` — dynamic logo, messages link,
  Post-a-Job for all, nav polish.
- `resources/views/website/partials/footer.blade.php` — dynamic logo, Career
  Resources link.
- `resources/views/layouts/{website,dashboard,auth}.blade.php` — dynamic brand mark.
- `resources/views/website/companies/show.blade.php` — removed broken inline
  follow script (now global handler), added `data-following`.
- `resources/views/auth/login.blade.php` — removed dead social-login buttons.
- `resources/views/website/resume-builder.blade.php` — `preview_image` fix.

## Verification

- `php artisan view:cache` — all templates compile.
- `php artisan test` — 10 tests / 20 assertions pass.
- Smoke test (curl): `/`, `/jobs`, job detail, `/companies`, company detail,
  `/candidates`, `/pricing`, `/resume-builder`, `/blogs`, `/faqs`, `/help-center`,
  `/contact`, `/page/*`, `/career-resources`, `/salary-guide`, `/interview-preparation`,
  `/remote-jobs`, `/fresher-jobs`, `/high-salary-jobs`, `/login`, `/register`,
  `/forgot-password` — all 200. `/admin` + `/admin/jobs` — 200.
- Screenshots captured with headless Chrome
  (`screenshots/*.png`: home/jobs/pricing/companies/login/job-detail at 1440px,
  home/jobs at 390px).
- DOM dump verified: hero, KPI cards, job cards, footer, stylesheets all render.

## Known limitations / remaining issues

- **Visual QA was DOM + screenshot based** — images could not be inspected
  programmatically; please eyeball `screenshots/` for final sign-off.
- Playwright browser binaries would not download on this connection; headless
  Chrome was used instead.
- Vite/Tailwind remain unused by design (CDN Bootstrap + `public/css/app.css` is the
  actual pipeline). If a Vite build is desired later, it needs `npm install &&
  npm run build` + `@vite` directives — currently unnecessary.
- Hero right column uses abstract floating cards (no licensed photo asset was
  available); swap in an image via the hero section admin config if desired.
- App-store buttons on the app-download section are placeholders (`#`) until store
  URLs are configured.
