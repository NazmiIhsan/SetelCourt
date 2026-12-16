# SetelCourt

A multi-venue **badminton court booking platform** (SaaS). Many venues sign up, each manages its own courts and bookings, and players book online through a public page per venue. A platform admin oversees everything.

Built with Laravel 12, Blade and SQLite by default. Logged-in pages use Tabler (Bootstrap 5); public and login pages use Tailwind (Breeze).

> **Status:** working foundation. Online payment is a **fake (dummy) checkout** for testing. Real payments, real subscription billing and deployment are not done yet. See [What's not done](#whats-not-done).

---

## Who uses it

| Person | Where they go | What they can do |
|---|---|---|
| **Player** | `/v/<venue-slug>` (no login) | Pick court, date and hour, enter name and phone, pay (test checkout), get a confirmation email |
| **Venue owner** | `/dashboard` after login | See today's schedule and revenue, manage courts, bookings, opening hours, plan |
| **Platform admin** (`super_admin`) | `/admin/venues` after login | See and control all venues, users and bookings; platform pricing and defaults; log in as any venue user |

## Quick start (local)

Requirements: PHP 8.4+, Composer, Node.js.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm ci && npm run build
php artisan serve
```

Open http://127.0.0.1:8000. For development with live reload, queue worker and logs together, use `composer dev`.

**Create a platform admin** (the seeder creates none by default):

```bash
php artisan admin:create you@example.com
```

It asks for a password (12+ characters, upper and lower case, a number). Or set `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env` before `php artisan migrate --seed`.

**Create a venue:** open `/register`, enter a venue name and your details. You become that venue's owner and get a 14-day trial.

**Run the scheduler** so unpaid checkouts are cleaned up (locally):

```bash
php artisan schedule:work
```

**Run the tests:**

```bash
php artisan test
```

## Recommended for development: `composer dev` + MySQL in Docker

The quick start uses SQLite, but staging and production run **MySQL 8.4**. Develop against the same engine, so a migration or query that works on your machine also works on the server. PHP still runs directly on your Mac (fast, with live reload); only MySQL runs in Docker.

Needs Docker Desktop. Create the shared network once if you haven't: `docker network create projects`.

```bash
docker compose up -d db          # MySQL 8.4 on 127.0.0.1:3307
```

In `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=setelcourt
DB_USERNAME=setelcourt
DB_PASSWORD=setelcourt-local
```

```bash
php artisan migrate --seed
php artisan db:seed --class=DemoSeeder     # optional demo data
composer dev
```

To browse the data in TablePlus (or any MySQL client), connect to `127.0.0.1`, port `3307`, user `setelcourt`, password `setelcourt-local`. These are local-only credentials: the port is only reachable from your own machine.

## Run with Docker

Uses a shared external `projects` network with [nginx-proxy](https://github.com/nginx-proxy/nginx-proxy) and Mailpit (create it once with `docker network create projects` if you don't have it).

```bash
npm ci && npm run build
```

```bash
docker compose up -d --build
```

```bash
docker compose exec app php artisan db:seed --class=DemoSeeder
```

Open http://localhost:8088, or http://setelcourt.test after adding `127.0.0.1 setelcourt.test` to `/etc/hosts`. It starts the web app, a queue worker, the scheduler and MySQL 8.4. (Until December 2026 this used MariaDB. The MySQL data lives in a new volume, so the database starts empty and is migrated and seeded on first start. The old volume can be removed with `docker volume rm setelcourt_db`.) Emails appear in Mailpit. Re-run `npm run build` after changing views or CSS. This setup is for local development only.

## How it works

### Venues are separate (multi-tenancy)

Every venue is a row in `tenants`. Courts and bookings carry a `tenant_id`, and a global scope (`app/Models/Scopes/TenantScope.php`) limits every query to the signed-in user's venue, so one venue can never see another's data. Platform admins have no venue and see everything.

The **public pages have no signed-in user**, so they do not get that automatic scope. Every query in `PublicBookingController` and `DummyPaymentController` is limited to the venue explicitly. Keep that in mind when changing them.

### Booking rules

- Bookings are whole-hour slots within the venue's opening hours (default 08:00 to 23:00, set per venue).
- Players can book up to 30 days ahead and up to 3 hours at a time (`config/booking.php`).
- Two bookings can't overlap on the same court. The court row is locked while booking, so two players can't take one slot at the same time.
- Prices are stored in **cents**.

### Online payment (dummy)

`PAYMENT_DRIVER` in `.env` chooses how players pay:

| Value | Behaviour |
|---|---|
| `dummy` | Fake checkout page marked **TEST MODE**. No real money. Default in `.env.example`. |
| `none` | No online payment. Booking is confirmed immediately, player pays at the venue. |

With `dummy`:
1. The booking is created as **pending** and the slot is held for 10 minutes.
2. The player is sent to `/pay/<ref>` and can Pay, simulate a failure, or cancel.
3. Only a successful payment confirms the booking and sends emails. Failed, cancelled or expired checkouts free the slot.
4. Owners can cancel a paid booking, which marks it refunded. They can also **Mark paid** for cash received at the venue.

> **Never leave `PAYMENT_DRIVER=dummy` on a live site.** Anyone could "pay" for free. Use `none` until a real provider is built.

To add a real provider (Billplz, Stripe...), implement `App\Payments\Gateway` (`checkoutUrl`, `refund`), register it in `App\Payments\Payments`, and add a signed webhook that calls `Booking::markPaid()`. The booking flow itself does not change.

### Emails

Queued emails: booking confirmation to the player (if they gave an email), cancellation notice to the player, and a new-online-booking alert to the venue's owners. A mail failure never undoes a booking. Set `MAIL_MAILER` and the `MAIL_*` values in `.env` for a real provider (the default only writes to the log), and keep a queue worker running (`composer dev` does).

### Plans and trials

New venues get a trial (14 days by default). When it ends, the venue is sent to the Billing page until it picks a plan. Plans (Starter, Pro, Unlimited) limit the number of courts. **Choosing a plan does not charge anything yet.** Prices, limits and trial length are editable by the admin on the **Platform** page; defaults live in `config/plans.php`.

### Check-in and timers

- A confirmed booking gets a 6-character code and QR code, shown after booking, in the confirmation email and on the player's ticket page (a signed link, no login).
- Staff open **Check-in**, scan with the camera or type the code, and mark the player as arrived. A code works once, on the booking day only.
- After check-in, staff and the player see a countdown to the booked end time, with a warning 10 minutes before (`BOOKING_ENDING_SOON_MINUTES`). Warnings need the page to be open.
- The camera needs `https` or `localhost`.
- The app time zone is `Asia/Kuala_Lumpur` (`APP_TIMEZONE`).

## Platform admin

After logging in as a `super_admin` you get four pages:

- **Venues:** counts, plus each venue's plan, status, courts and bookings. Click a venue for its users, courts, recent bookings, confirmed revenue, and to change plan and status by hand. Extend trial, suspend, reactivate.
- **Users:** search; disable or enable (a disabled user can't log in and is signed out on their next request); send a password reset link; **Login as** a venue user.
- **Bookings:** every booking across all venues, searchable and filterable, with cancel.
- **Platform:** trial length, default opening hours, plan prices and court limits.

"Login as" shows an amber banner with **Return to admin**. Admins can't be impersonated, and plan changes are blocked while impersonating.

## Project map

```
app/
  Http/Controllers/       Court, Booking, Dashboard, Billing, VenueSettings,
                          PublicBooking, DummyPayment, Admin*, Impersonation
  Http/Middleware/        EnsureTenantActive (trial/subscription), EnsureUserEnabled
  Models/                 Tenant, Court, Booking, User; Concerns/BelongsToTenant; Scopes/TenantScope
  Payments/               Gateway interface, DummyGateway, Payments resolver
  Mail/                   BookingConfirmed, BookingCancelled, NewOnlineBooking
  Support/PlatformSettings.php   admin-editable settings over config defaults
  Console/Commands/       admin:create, bookings:expire-pending
config/                   plans.php, booking.php, payments.php, admin.php
routes/web.php            all routes
tests/Feature/            tenancy, public booking, payments, admin, dashboard, mail
```

## Settings reference

| `.env` key | Purpose |
|---|---|
| `PAYMENT_DRIVER` | `dummy` or `none` (see above) |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Optional: seed a platform admin on `db:seed` |
| `MAIL_*` | Email provider (default logs only) |
| `QUEUE_CONNECTION` | Defaults to `database`; a worker must run |

## What's not done

- **Real payments.** Only the dummy checkout exists. Players pay online in test mode only.
- **Subscription billing.** Picking a plan charges nothing, and prices are display-only.
- **SMS / WhatsApp.** Email only.
- **Audit log.** Nothing records who disabled an account or logged in as someone. Add before more than one admin.
- **Deployment.** Not deployed. Set a real `APP_URL`, `APP_ENV=production`, `APP_DEBUG=false`, a production database, mail and a cron for the scheduler.
- **Timezone.** Times follow the server timezone (UTC by default). Set `'timezone' => 'Asia/Kuala_Lumpur'` in `config/app.php` for Malaysian venues.
- **Per-venue subdomains** (`venue.example.com`). Venues are reached by `/v/<slug>`.
- **Staff roles.** A `staff` role exists but has no separate permissions yet.

## Contributing notes

- The work was built as a chain of pull requests (#1 to #7), each on top of the last. Merge them in order, changing each one's base to `main` first.
- `ExampleTest` and other tests assume `PAYMENT_DRIVER=none`, set in `phpunit.xml`.
