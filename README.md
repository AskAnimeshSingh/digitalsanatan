# Sanatan Mandir Foundation

Devotional services platform: website + admin panel. Laravel 13, MariaDB/MySQL, Blade, Tailwind 4, Alpine.
Rules for contributors and AI agents: [agent-rule.md](agent-rule.md).

## Local setup (XAMPP)
1. Create database `digitalsanatan`, copy `.env.example` to `.env`, set `DB_*`.
2. `composer install && npm install`
3. `php artisan key:generate && php artisan migrate --seed && npm run build`
4. Open http://localhost/digitalsanatan (admin: `/admin`).

The first super admin uses `ADMIN_EMAIL` / `ADMIN_PASSWORD` from `.env`; if the password is empty one is generated and printed once.
Outside production, seeding also creates a test admin (see `DatabaseSeeder::localAdmin`).
Sample content for testing only: `php artisan db:seed --class=DemoSeeder`.
Starter temples and chadhava (confirm prices and temple arrangements): `php artisan db:seed --class=CatalogSeeder`.
Admin sign in: `/admin/login`.

## First steps in admin
Settings > General (logo, contacts) > Email (SMTP, then "Send test") > Razorpay (test keys, webhook secret) >
Receipts & Tax > System (turn on admin OTP after email works). Then add temples, pujas, campaigns and banners,
and review the policy pages with a legal adviser.

## Razorpay
- Webhook URL: `https://<domain>/webhooks/razorpay`, with the same secret as saved in admin.
- Events: payment.captured, payment.failed, order.paid, refund.created, refund.processed, refund.failed.
- Test in test mode end to end (success, failure, refund) before switching to live.

## Background work
Emails, SMS and WhatsApp are queued. Without a worker they are not sent.
- Linux cron: `* * * * * php /var/www/site/artisan schedule:run`
- Windows (local): `php artisan schedule:work`
- Production: also run `php artisan queue:work --tries=3` under Supervisor.

## Production deployment
- PHP 8.3+ (gd, intl, pdo_mysql, mbstring, zip, exif, **opcache**), MySQL 8 / MariaDB 10.6+, Redis, HTTPS.
- `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://sanatanmandirfoundation.com`,
  `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, `SESSION_SECURE_COOKIE=true`, `QUEUE_CONNECTION=redis`
  (needs the phpredis extension), `TRUSTED_PROXIES` when behind a CDN.
- Each release: `composer install --no-dev -o && npm ci && npm run build && php artisan migrate --force && php artisan db:seed --force && php artisan optimize && php artisan queue:restart`
- Never run the DemoSeeder in production. Never commit `.env`.

### Web server
Apache: the included `.htaccess` serves the app from the project root (`mod_rewrite`, `AllowOverride All`).
Enable `mod_headers`, `mod_expires`, `mod_deflate`.

Nginx ignores `.htaccess`, so point the root at `public/` and copy the front controller there, or use:
```
root /var/www/site;
location ~ ^/(build|images|sounds|storage|favicon\.ico) { root /var/www/site/public; expires 1y; try_files $uri =404; location ~ \.(php|phtml|phar)$ { deny all; } }
location / { include fastcgi_params; fastcgi_param SCRIPT_FILENAME /var/www/site/index.php; fastcgi_param SCRIPT_NAME /index.php; fastcgi_pass unix:/run/php/php-fpm.sock; }
```

## Handling heavy traffic
Guest pages are cached for `PAGE_CACHE_TTL` seconds and images are resized to WebP. For festival peaks also:
put a CDN (e.g. Cloudflare) in front of `/build`, `/storage`, `/images`; host long videos on YouTube or a video CDN;
size PHP-FPM workers to the server; and load test before Kumbh campaigns. Thousands of concurrent users have **not**
been load tested, and XAMPP on Windows is not suitable for that.

## Backup and recovery
Back up daily, off the server: the database, `public/uploads`, and `.env` (keep `APP_KEY` safe: without it the
saved secrets and PAN numbers cannot be decrypted).
```
mysqldump --single-transaction digitalsanatan | gzip > db-$(date +%F).sql.gz
```
Restore: import the dump, restore `public/uploads` and `.env`, run `php artisan optimize:clear`,
then check Admin > Finance against the Razorpay dashboard. Practise a restore before launch.

## Logs and monitoring
`storage/logs`, health check at `/up`, message delivery in Admin > Delivery Logs, staff actions in Admin > Activity Log.

## Tests
`php artisan test` (needs database `digitalsanatan_test`).

## Not built yet
Mobile REST APIs (`/api/v1`) and OpenAPI docs, FCM and browser push, multi-language UI, drag-and-drop page builder.
SMS (MSG91) and WhatsApp (Meta Cloud API) are wired but untested without provider accounts.
