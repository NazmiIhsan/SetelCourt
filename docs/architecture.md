# SetelCourt architecture

How the code is organised and how a request moves through it. Read the [README](../README.md) first for what the product does. For servers and deploys, see [infra.md](infra.md).

---

## 1. The big picture

SetelCourt is a single Laravel 12 app (a "monolith"). Pages are rendered on the server with Blade, and there's no separate frontend app or API. Many venues share one database, and every venue's rows are marked with a `tenant_id`.

```
Browser
  │
  ▼
routes/web.php ──▶ middleware ──▶ controller ──▶ models ──▶ Blade view (HTML)
                   auth, role,       app/Http/       app/Models/     resources/views/
                   tenant.active     Controllers/        │
                                                         ├──▶ Mail (queued) ──▶ queue worker sends it
                                                         └──▶ Payments gateway (dummy for now)

Scheduler (every minute) ──▶ bookings:expire-pending   frees unpaid checkout holds
```

**Three kinds of people, three areas of the app:**

| Who | URLs | Login | Layout |
|---|---|---|---|
| Player | `/v/{slug}`, `/pay/{ref}`, `/ticket/{id}` | none | `layouts/public` (Tailwind) |
| Venue owner / staff | `/dashboard`, `/courts`, `/bookings`, `/settings`, `/check-in`, `/billing` | yes | `layouts/app` (Tabler) |
| Platform admin (`super_admin`) | `/admin/*` | yes | `layouts/app` (Tabler) |

**Main libraries:** Laravel 12 · PHP 8.4 · `spatie/laravel-permission` (roles) · `bacon/bacon-qr-code` (QR codes) · Laravel Breeze (login/register screens) · Tabler + Bootstrap 5, Select2, `qr-scanner` (frontend) · Vite (asset build) · `aws/aws-sdk-php` (SES email on servers).

---

## 2. Folder by folder

### Top level

| Folder / file | What it's for |
|---|---|
| `app/` | All PHP application code (details below). |
| `bootstrap/app.php` | App wiring: which route files load, the `/up` health check, middleware aliases (`role`, `tenant.active`), trusting the CloudFront proxy. |
| `config/` | Settings. Laravel's own files plus four of ours: `booking.php`, `plans.php`, `payments.php`, `admin.php`. |
| `database/` | Migrations (table structure), seeders (starting data), factories (fake data for tests). |
| `public/` | The web root. Only `index.php` and built assets (`public/build/`) are served. |
| `resources/` | Blade views, CSS and JS sources. Vite compiles CSS and JS into `public/build/`. |
| `routes/` | URL → controller mappings, and the scheduler. |
| `storage/` | Logs, cache and compiled views written at runtime. Not committed. |
| `tests/` | PHPUnit tests. Almost everything is a feature test (`tests/Feature`). |
| `docker/` | `docker/Dockerfile`: local dev image (Apache). `docker/prod/`: production images (php-fpm + nginx). |
| `deploy/` | What runs on a server: `compose.yaml`, `.env.example`, `deploy.sh`. See [infra.md](infra.md). |
| `.github/workflows/` | CI/CD. `deploy-staging.yml` builds and deploys on every push to `staging`. |
| `compose.yaml` (root) | Local Docker dev stack: app, queue, scheduler, MySQL 8.4 (published on `127.0.0.1:3307`). Not used on servers. |
| `docs/` | This file and the infrastructure runbook. |

### `app/`

| Folder | What's in it |
|---|---|
| `Http/Controllers/` | One controller per screen or area. Venue side: `Dashboard`, `Court`, `CourtRate`, `Booking`, `VenueSettings`, `Billing`, `CheckIn`. Public side: `PublicBooking`, `DummyPayment`, `Ticket`. Admin side: `AdminVenue`, `AdminUser`, `AdminBooking`, `AdminSettings`, `Impersonation`. `Auth/` and `Profile` come from Breeze. `Auth/RegisteredUserController` is customised so that signing up creates a venue. |
| `Http/Middleware/` | `EnsureTenantActive`: sends venues with an expired trial to `/billing`. `EnsureUserEnabled`: logs out users an admin has disabled (runs on every web request). |
| `Http/Requests/` | Form validation classes (only Breeze's at the moment; most controllers validate inline). |
| `Models/` | `Tenant` (a venue), `User`, `Court`, `CourtRate`, `Booking`. Most business logic lives here, not in controllers. |
| `Models/Concerns/BelongsToTenant.php` | Trait that makes a model venue-scoped (see section 4). |
| `Models/Scopes/TenantScope.php` | The global query filter the trait adds. |
| `Payments/` | `Gateway` interface, `DummyGateway` (fake checkout), `Payments` (picks the gateway from `PAYMENT_DRIVER`). |
| `Mail/` | Emails: `BookingConfirmed`, `BookingCancelled`, `NewOnlineBooking` (to owners), `VenueWelcome` (admin-created venue). `BookingReminder` exists with a template and a test, but nothing sends it yet. |
| `Support/` | `PlatformSettings` (admin-editable settings stored in the DB, falling back to `config/`), `QrCode` (makes PNG QR codes without GD or Imagick). |
| `Console/Commands/` | `admin:create` (make a platform admin), `bookings:expire-pending` (free unpaid holds). |
| `Exceptions/` | `SlotTakenException`, thrown when a court is already booked for that time. |
| `View/Components/` | Layout classes: `AppLayout`, `GuestLayout`, `PublicLayout`. |
| `Providers/AppServiceProvider.php` | Forces `https` links when `APP_URL` starts with `https://`. |

### `routes/`

| File | Contains |
|---|---|
| `web.php` | Every app URL, grouped by who may use it (public, `auth`, `tenant.active`, `role:super_admin`). Start here to find the controller behind a page. |
| `auth.php` | Breeze's login, register, password reset and email verification routes. |
| `console.php` | The scheduler: runs `bookings:expire-pending` every minute. |

### `resources/`

| Folder | What's in it |
|---|---|
| `views/layouts/` | `app` + `sidebar` (logged-in Tabler shell), `public` (player pages), `guest` (login and register). |
| `views/public/` | Player pages: `venue` (pick a slot), `pay-dummy`, `confirmed`, `ticket`. |
| `views/admin/` | Platform admin pages. |
| `views/checkin/` | Front-desk scan screen, booking check-in page, live court timers. |
| `views/courts`, `bookings`, `dashboard`, `settings`, `billing` | Venue owner pages. |
| `views/mail/` | Email templates. They share `layout.blade.php` and `partials/booking-details`. |
| `views/components/` | Reusable Blade pieces (`<x-field>`, `<x-stat>`, buttons, modals...). |
| `css/app.css`, `js/app.js` | Tailwind + Alpine for public, guest and Breeze pages. |
| `css/admin.css`, `js/admin.js` | Tabler, Select2 and court timers for logged-in pages. |
| `js/scan.js` | Camera QR scanner on the check-in screen. |
| `js/ticket.js` | Player ticket page: polls for check-in and shows the countdown. |

### `database/`

| Folder | What's in it |
|---|---|
| `migrations/` | Table structure, applied in date order. Never edit one that has already run on a server; add a new migration instead. |
| `seeders/RoleSeeder` | Creates the roles. **Must run on every new database.** |
| `seeders/AdminSeeder` | Creates a platform admin if `ADMIN_EMAIL` and `ADMIN_PASSWORD` are set. |
| `seeders/DemoSeeder` | Demo venue and accounts with public passwords. Refuses to run outside `APP_ENV=local`. |

---

## 3. Data model

```
tenants (a venue)
  ├── users          tenant_id NULL = platform admin
  ├── courts         hourly_rate_cents, is_active
  │     ├── court_rates   price overrides: days + hour range → rate_cents
  │     └── bookings
  └── bookings       (also carry tenant_id directly)

platform_settings    key → JSON value; admin overrides of config defaults
roles / model_has_roles   (spatie) super_admin, tenant_owner, staff, customer
```

**Key columns**

| Table | Column | Values / meaning |
|---|---|---|
| `tenants` | `slug` | Public URL `/v/{slug}`, unique |
| | `plan` | `starter` / `pro` / `unlimited` (limits number of courts) |
| | `subscription_status` | `trialing` / `active` / `past_due` / `canceled` |
| | `trial_ends_at` | After this, `trialing` venues are blocked until they pick a plan |
| | `opens_at`, `closes_at` | Bookable hours, 24h clock integers (e.g. 8 and 23) |
| `bookings` | `status` | `pending` (at checkout) → `confirmed` or `cancelled` |
| | `payment_status` | `unpaid` (pay at venue) / `pending` / `paid` / `refunded` / `failed` / `expired` |
| | `source` | `staff` (made from the dashboard) or `online` (made by a player) |
| | `hold_expires_at` | A pending booking holds the slot until this time |
| | `payment_ref` | Random 40 chars, used in `/pay/{ref}` |
| | `checkin_code` | 6 characters with no 0/O/1/I, shown as a QR code |
| | `total_cents` | **All money is stored in cents** (integers) |

**Roles**: `super_admin` (no tenant, sees everything), `tenant_owner` (runs a venue, gets booking emails), `staff` (can use check-in; otherwise no extra rules yet), `customer` (created but unused).

---

## 4. Multi-tenancy: how venues are kept apart

This is the most important rule in the codebase.

1. `Court`, `CourtRate` and `Booking` use the `BelongsToTenant` trait.
2. The trait adds `TenantScope`, which silently adds `WHERE tenant_id = <logged-in user's tenant>` to **every** query on those models. It also fills `tenant_id` automatically when creating a row.
3. Platform admins have no `tenant_id`, so the scope does nothing for them and they see all venues.

**So, in venue-side controllers** you can write `Court::all()` or `Booking::find($id)` and only that venue's rows come back. Route model binding (`/bookings/{booking}`) is scoped too, so another venue's id gives a 404.

**Where the scope doesn't help:**

| Situation | Why | What the code does |
|---|---|---|
| Public pages (`PublicBookingController`, `DummyPaymentController`, `TicketController`) | No logged-in user, so the scope is off | Every query uses `withoutGlobalScopes()` **plus** an explicit `where('tenant_id', …)`, or looks up by a secret (`payment_ref`, signed URL) |
| Commands and the scheduler | No logged-in user | `withoutGlobalScopes()` on purpose; they work across all venues |
| `CheckInController` | Admins must see all venues | Removes the scope and adds the tenant filter back for non-admins |
| `Tenant::courts()` / `bookings()` | Admin pages look at another venue | Relations call `withoutGlobalScopes()` |

> **Rule:** any time you write `withoutGlobalScopes()`, add your own tenant filter (or a secret lookup) in the same query, and add a test that another venue can't see the data. `tests/Feature/TenancyTest.php` is the example.

---

## 5. Key flows

### A player books online (`PAYMENT_DRIVER=dummy`)

```
GET  /v/{slug}               PublicBookingController@show   free slots per court and price per hour
POST /v/{slug}               PublicBookingController@store
       validate hours, window (30 days), closing time
       price = Court::priceFor()   (hour by hour, CourtRate overrides win)
       Booking::reserve()   ── DB transaction ──
           lock the court row (SELECT … FOR UPDATE)
           check slotTaken() (confirmed + unexpired pending)
           insert booking: status=pending, hold_expires_at = now + 10 min
       redirect to gateway->checkoutUrl()  → /pay/{ref}
POST /pay/{ref}  outcome=pay  DummyPaymentController@complete
       Booking::markPaid()  → confirmed, paid
       notifyConfirmed()    → queue BookingConfirmed (player) + NewOnlineBooking (owners)
       → /v/{slug}/confirmed/{id}  (only reachable right after paying, through a session flash)
```

- With `PAYMENT_DRIVER=none`, or if the price is 0, the booking is `confirmed` immediately and the checkout step is skipped.
- If the player never pays, the scheduler runs `bookings:expire-pending` every minute and marks the booking `cancelled` / `expired`, which frees the slot.
- **`Booking::reserve()` is the only safe way to create a booking.** The row lock stops two people taking the same hour at the same moment. Both the public flow and `BookingController@store` (staff bookings) use it.

### Check-in at the venue

1. The confirmation page and email show the QR code. It encodes `/check-in/{code}`, a staff-only URL.
2. Staff scan it (`scan.js`) or type the code → `CheckInController@show` → `Booking::checkInProblem()` decides whether it's allowed (confirmed, today, not already used).
3. `POST` sets `checked_in_at`.
4. The court timers (`court-timers.js`, polling `/check-in/live`) and the player's ticket page (`ticket.js`, polling the signed `/ticket/{id}`) show a countdown to the end time.

### A venue signs up / goes inactive

- `/register` → `RegisteredUserController@store` → `Tenant::createForVenue()` (unique slug, `starter` plan, trial from `PlatformSettings::trialDays()`) → user gets `tenant_owner`.
- Admins can also create a venue (`AdminVenueController@store`). The owner gets a `VenueWelcome` email with a set-password link.
- When the trial ends, `EnsureTenantActive` redirects every venue page to `/billing`, and the public page stops taking bookings. Picking a plan sets `active` (no charge yet).

### Impersonation ("Login as")

`AdminUserController@impersonate` stores the admin's id in the session (`impersonator_id`) and logs in as the venue user. The layout shows a "Return to admin" banner → `ImpersonationController@stop`. Billing changes are blocked while impersonating.

---

## 6. Settings: where a value comes from

| Kind of setting | Lives in | Example |
|---|---|---|
| Secrets and per-environment values | `.env` | `APP_KEY`, `DB_*`, `MAIL_*`, `PAYMENT_DRIVER` |
| Code defaults | `config/*.php` | `booking.max_hours = 3`, plan prices |
| Admin-editable platform values | `platform_settings` table, read through `App\Support\PlatformSettings` | trial days, default opening hours, plan prices and limits |
| Per-venue values | `tenants` row | opening hours, plan |

Always read plans and trial length through `PlatformSettings`, not `config('plans…')` directly, or the admin's changes will be ignored.

---

## 7. Background work

| What | Runs as | Local | Server |
|---|---|---|---|
| Queued emails | queue worker | `composer dev` (`queue:listen`) or the `queue` service in `compose.yaml` | `queue` container |
| Expire unpaid holds | scheduler, every minute | `php artisan schedule:work`, or the `scheduler` service | `scheduler` container |

If no worker runs, emails sit in the queue. If no scheduler runs, unpaid holds still stop blocking the slot after 10 minutes (`holdsSlot()` checks `hold_expires_at`), but they stay `pending` in the list.

---

## 8. Environments at a glance

| | Run with | Database | Mail |
|---|---|---|---|
| **Local (recommended)** | `docker compose up -d db`, then `composer dev` | MySQL 8.4 in Docker (`127.0.0.1:3307`) | log |
| Quick start | `composer dev` with the default `.env` | SQLite (`database/database.sqlite`) | log |
| Local Docker | `docker compose up` (root `compose.yaml`) | MySQL 8.4 | Mailpit |
| Production-like local | `deploy/compose.yaml` | MySQL 8.4 | log |
| Staging | push to `staging` → GitHub Actions | MySQL 8.4 on EC2 | log (SES later) |
| Tests | `php artisan test` | SQLite in memory | array (captured) |

Everything except the quick start and tests runs **MySQL 8.4**, the same engine as staging, so a migration or query that works locally also works on the server. Tests stay on in-memory SQLite for speed.

Tests force `PAYMENT_DRIVER=none` and a sync queue in `phpunit.xml`. Payment tests switch the driver on themselves.

---

## 9. Conventions and where new code goes

| You're adding... | Put it in |
|---|---|
| A new page | Route in `routes/web.php` in the right middleware group → controller in `app/Http/Controllers` → view in `resources/views/<area>/` |
| A rule about bookings, courts or venues | A method on the model (like `Booking::checkInProblem()`, `Tenant::isActive()`), not in the controller |
| A new venue-owned table | `tenant_id` column + `use BelongsToTenant` on the model |
| A payment provider | Class implementing `App\Payments\Gateway`, registered in `Payments::gateway()`, plus a signed webhook route that calls `Booking::markPaid()` |
| An email | `app/Mail/` + `resources/views/mail/`, sent with `->queue()` inside `try/catch` so a mail failure never breaks the action |
| A recurring job | Command in `app/Console/Commands`, scheduled in `routes/console.php` |
| A platform-wide setting the admin can change | `PlatformSettings` getter with a `config/` default |
| A schema change | New migration; never edit one that already ran on staging |

**Habits the codebase follows**
- Money is integer cents. Format only in views.
- Times use the app time zone `Asia/Kuala_Lumpur` (`APP_TIMEZONE`). Slots are whole hours.
- Every feature has a feature test in `tests/Feature/`. Run `php artisan test` before a PR.
- Code style: Laravel Pint (`./vendor/bin/pint`).
- Branches: feature branch → PR into `staging` → later `staging` → `main`.
