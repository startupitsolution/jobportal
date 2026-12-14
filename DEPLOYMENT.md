# Deployment Guide — JobPortal

## 1. Backend (Laravel 12, PHP 8.2+)

### Requirements
- PHP 8.2+ (extensions: pdo_mysql, mbstring, openssl, tokenizer, xml, ctype, json, bcmath, fileinfo)
- Composer 2.x
- MySQL 8 / MariaDB 10.6+
- Node.js 20+ (only if building frontend assets)

### Setup
```bash
cd backend
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Configure `.env`:
```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=jobportal
DB_USERNAME=...
DB_PASSWORD=...

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database
```

Payment gateways (optional, test mode works without keys):
```
RAZORPAY_KEY=...
RAZORPAY_SECRET=...
RAZORPAY_WEBHOOK_SECRET=...
FIREBASE_SERVER_KEY=...   # push notifications
```

### Database & seed
```bash
php artisan migrate --force
php artisan db:seed --force   # PlatformConfigSeeder + AccessControlSeeder + DemoDataSeeder (optional demo data)
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Web server
Point the docroot at `backend/public`. For Nginx:
```nginx
location / { try_files $uri $uri/ /index.php?$query_string; }
location ~ \.php$ { fastcgi_pass unix:/run/php/php8.2-fpm.sock; include fastcgi_params; }
```
Apache: enable `mod_rewrite`, use the shipped `public/.htaccess`.

### Queue & scheduler (required for notifications/jobs)
```bash
php artisan queue:work --daemon
# cron: * * * * * cd /path/backend && php artisan schedule:run >> /dev/null 2>&1
```

## 2. Mobile app (Flutter)

```bash
cd mobile
flutter pub get
flutter run                    # debug on emulator/device
flutter build apk --release    # Android
flutter build ipa              # iOS (macOS only)
```

Configure API endpoint at build time:
```bash
flutter run --dart-define=API_BASE_URL=https://your-domain.com/api/v1
flutter build apk --release --dart-define=API_BASE_URL=https://your-domain.com/api/v1
```
Default dev URL is `http://127.0.0.1:8000/api/v1` so USB debugging works after `adb reverse tcp:8000 tcp:8000`; the client also falls back to `http://10.0.2.2:8000/api/v1` for Android emulator → host. For Wi-Fi physical devices, set **Menu → API Server** in the app to `http://<PC-LAN-IP>:8000/api/v1`.

Android release signing: configure `android/key.properties` +
`android/app/build.gradle` signing config before `flutter build apk`.

## 3. Post-deploy checklist

- [ ] `php artisan migrate --force` (includes all additive schema fixes)
- [ ] `php artisan db:seed` for initial plans/settings/roles
- [ ] `storage:link` for uploaded logos/documents/resumes
- [ ] HTTPS enforced; `APP_DEBUG=false`
- [ ] Queue worker + scheduler running
- [ ] Razorpay webhook → `POST /api/v1/payments/webhook/razorpay`
- [ ] Feature flags in `/admin/feature-flags` match app capabilities
- [ ] Smoke test: login (all 3 roles), post job, apply, subscribe (test mode)

## 4. Roles & portals

| Role | Web portal | Mobile |
|---|---|---|
| Candidate | `/candidate/*` | candidate shell |
| Employer | `/employer/*` | employer shell |
| Admin | `/admin/*` | read-only notice (web only) |
