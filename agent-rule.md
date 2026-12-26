# Agent Rules: Sanatan Mandir Foundation

Rules for any developer or AI agent working in this repository. Read this first.

## Project
- Devotional services platform for https://sanatanmandirfoundation.com
- Laravel 13, PHP 8.3+, MariaDB 10.4 (local XAMPP) / MySQL 8+ (production)
- Blade + Tailwind CSS 4 + Alpine.js. No SPA frameworks.
- Local URL: http://localhost/digitalsanatan (front controller is `index.php` in the project root)
- Current focus: **website and admin panel**. Mobile APIs (`/api/v1`) come next and must reuse the same services.
- Headline module: **Ardh Kumbh 2028, Prayagraj** (`/ardh-kumbh-2028`).

## Non-negotiables
1. Never trust a price or amount from the browser. Prices come from the database, on the server.
2. A booking or donation is paid only after the server verifies the Razorpay signature **and** the payment with Razorpay, or a signed webhook arrives. All of that lives in `App\Services\PaymentService`.
3. Payment state changes run in a DB transaction with a row lock and must be idempotent.
4. Financial records (payments, refunds, receipts, bookings, donations) are never hard deleted.
5. No hardcoded prices, campaigns, festival dates, statistics, credentials or API keys. Everything is admin managed.
6. Ardh Kumbh dates and advisories are published only when marked verified. Never invent dates.
7. Never sell or advertise government permits, bathing access or official accommodation.
8. Never claim 80G / tax exemption unless it is configured in admin settings.
9. Secrets are stored encrypted in `settings` or in `.env`, and are never echoed back to a form.

## Architecture
- Business logic lives in `app/Services`. Controllers stay thin.
- Admin CRUD is generic: add a class in `app/Admin/Resources` and register it in `app/Admin/Registry.php`. Do not copy controllers for plain CRUD.
- Puja, Chadhava and Kumbh Seva are one `services` table with a `type` column. Do not split them.
- Website settings are read with `setting('group.key')`.
- Every admin route checks a permission (`<resource>.view`, `<resource>.manage`).

## Performance
- Guest pages are served from the full page cache (`CachePage` middleware). Do not put per-user HTML on cached pages; load it by fetch (see `/me/state`).
- Models that change public content use the `FlushesPageCache` trait.
- Uploaded images go through `App\Services\MediaService` (resize + WebP). Render them with `<x-img>`.
- Images and iframes are lazy loaded. Videos use `preload="none"`.
- No new frontend dependency without a clear size justification.
- Paginate every list. Eager load relations.

## UI
- Palette: bhagwa `#E8620C`, maroon `#7A1418`, gold `#D9A128`, ivory `#FFF9EF`, ink `#28231F`.
- Mobile first. Check 375px width before calling a page done.
- Lucide icons via `<x-lucide-*>`. No popups that open by themselves.
- Logo is admin managed; `public/images/brand/` holds only the defaults.

## Before finishing any change
- `php artisan test`
- `npm run build` if views or assets changed
- `php artisan optimize:clear`
- Open the page you changed at http://localhost/digitalsanatan
