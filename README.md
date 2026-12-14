# JobPortal — Recruitment Platform

A full-stack recruitment platform: Laravel 12 backend (web portals + REST API) and a Flutter mobile app.

## Repository layout

| Path | Contents |
|---|---|
| `backend/` | Laravel 12 application — website, candidate/employer/admin portals, `/api/v1` REST API |
| `mobile/` | Flutter app — candidate, employer, and public flows |
| `docs/` | UI/enterprise reports |
| `documentation/` | Final UI audit reports, test matrices, screenshots |
| `DEPLOYMENT.md` | Production deployment guide |

## Quick start

### Backend
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```
Web: http://127.0.0.1:8000 · API: http://127.0.0.1:8000/api/v1

Seeded logins (local only):
- Admin: `admin@jobportal.local` / `Admin@123`
- Employer: `employer1@technova-solutions.example.com` / `Employer@123`
- Candidate: `priya-sharma@example.com` / `Candidate@123`

### Mobile
```bash
cd mobile
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
# USB physical device: run `adb reverse tcp:8000 tcp:8000`, then use
# http://127.0.0.1:8000/api/v1 (or set Menu → API Server in the app).
```

## Verification status

- `php artisan route:list` — 423 routes, no errors
- `php artisan view:cache` — all Blade templates compile
- `php artisan test` — 21 tests passing
- `flutter analyze` — no issues
- Smoke-tested: all public pages (200), API public endpoints, and authenticated candidate/employer/admin endpoints
