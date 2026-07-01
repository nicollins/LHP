# LHP Events — Implementation Notes

An event-discovery experience built on the seeded dataset: two distinct browse
layouts, locally-served images, human-readable locations, timezone-aware dates,
date/location filtering, an attendee registration + email workflow, and an
analytics dashboard.

**Stack:** Laravel 13 · Inertia · Vue 3 + TypeScript · Tailwind CSS v4 ·
Pest · PHPStan (larastan, level 7) · Pint. Default database is SQLite.

---

## Requirements coverage

| Requirement | Where |
| --- | --- |
| Two distinct browse layouts | `Events/VisualOne.vue` (gallery), `Events/VisualTwo.vue` (timeline) |
| Title, description, location, date/time, image | `EventResource` / `EventDetailResource` + the pages |
| 2+ local images per event | `CategoryEventImageResolver`, `public/images/events/*.svg` |
| Lat/long → readable address | `NearestCityLocationResolver` + `CityAnchors` |
| Sensible date/time + timezones | `resources/js/lib/datetime.ts` (viewer-local), UTC in emails |
| Filter by date **and** location | `EventFilters` + `EventListingQuery` |
| Tailwind styling | throughout |
| Tasteful animations | carousels, entrance/reveal, chart transitions |
| Register interest / attendance | `POST /events/{event}/attendees` → `RegisterAttendee` |
| Confirmation email | `AttendeeConfirmationMail` (queued) |
| Reminders 3 days & 24 hours before | `EventReminderService` + `events:send-reminders` (scheduled hourly) |

---

## The two browse pages (intentionally distinct)

- **Discover — card-grid gallery** (`Events/VisualOne.vue`): a responsive grid of
  image cards with per-card carousels, hover lift, status badges, countdown chips
  and staggered entrance animation.
- **Timeline — chronological** (`Events/VisualTwo.vue`): events grouped by day with
  a date rail, connector line and slide-in reveal — a deliberately different
  reading experience.

Both are driven by the **same JSON feed** (`GET /events/data`) through one shared
composable (`useEventFeed`), so only the presentation differs. A compact **table**
view (`Events/Index.vue`) reuses the same feed, and an event **detail** page
(`Events/Show.vue`) adds the image carousel, full metadata and the registration
form.

---

## Key decisions

### Images — derived, served locally, never hotlinked
Persisting 2+ image rows for a multi-million-row table would be wasteful, so images
are **derived deterministically from the event category** by
`CategoryEventImageResolver` and served locally from `public/images/events/*.svg`.
Each event gets three variants (order rotated by a hash of its id for variety).
Regenerate with:

```
php artisan events:make-placeholders
```

SVG keeps the assets crisp at any size, tiny on disk, and dependency-free.

### Addresses — offline reverse geocoding
The dataset jitters every event within ~0.5° of a known city anchor, so live
geocoding is unnecessary and would be slow/rate-limited. `NearestCityLocationResolver`
maps coordinates to the nearest entry in `CityAnchors` (the labelled, authoritative
copy of the seeder's anchors) and returns `"City, Country"` — no network calls,
fully deterministic.

### Dates & timezones
Timestamps are stored as **UTC** unix seconds. The API emits ISO-8601 UTC; the
client renders every time in the **viewer's local timezone** with an explicit
timezone label (`resources/js/lib/datetime.ts`). Emails state times in UTC with a
clear label — the unambiguous reference for a global audience.

### Filtering (date + location, and more)
`EventFilters` (validated request state) + `EventListingQuery` (query building)
apply **date range**, **location**, category and status filters. Every filter
targets an indexed column — a migration adds indexes on `created_time`,
`(status, created_time)` and `(latitude, longitude)` — and location is a fast
bounding-box query around the chosen city anchor, so the listing stays responsive
on the full dataset. Active filters are mirrored into the URL for shareable,
refresh-safe views, and the feed paginates via infinite scroll.

### Attendees & emails
- `POST /events/{event}/attendees` registers interest/attendance via the
  `RegisterAttendee` action. Registration is **idempotent per email** — no duplicate
  rows and no duplicate confirmations.
- A queued `AttendeeConfirmationMail` is sent on first registration.
- Reminders are handled by `EventReminderService` + the `events:send-reminders`
  command, **scheduled hourly** (`routes/console.php`). The **3-day** and **24-hour**
  cadences are tracked by independent timestamp columns, so the job is idempotent —
  safe to run at any frequency and it never sends a reminder twice.
- Both **interested** and **attending** registrants are "on the list", so both
  receive the confirmation and reminders. All mailables implement `ShouldQueue`.

### Dashboard — analytics overview
`GET /dashboard` (`DashboardController` → `Dashboard.vue`) presents a live pulse of
the platform: KPI cards (total / upcoming / published events, attendees), an
**8-week upcoming-volume chart**, a **status donut**, a **category breakdown**, the
next events, and recent sign-ups. The heavy aggregates are **cached for 5 minutes**
so the view stays fast regardless of dataset size; the forecast is a single indexed
range scan with conditional sums.

### Branding
The Laravel starter branding is replaced with the **LHP** identity: the logo mark
in `AppLogoIcon.vue`, app name `LHP Events`, a matching `favicon.svg`, and a cleaned
sidebar/header navigation (Discover · Timeline · All Events · Dashboard). The source
logo lives at `public/images/brand/lhp-logo.svg`.

---

## Architecture / SOLID

- **Single responsibility:** query building (`EventListingQuery`), filter state
  (`EventFilters`), geocoding, image resolution, reminder dispatch
  (`EventReminderService`), registration (`RegisterAttendee`), and presentation
  (`EventResource`, `EventDetailResource`, `AttendeeResource`) each live in their
  own unit; controllers stay thin.
- **Dependency inversion:** `LocationResolver` and `EventImageResolver` are
  interfaces bound to implementations in `AppServiceProvider`, so either can be
  swapped (e.g. a real geocoder or a CDN image source) without touching callers.
- **Privacy:** attendee email addresses are masked in the public roster
  (`AttendeeResource`).

---

## Email delivery (dev vs production)

Mail transport is config-only (`MAIL_*` in `.env`) — no code changes to switch
environments.

- **Local / dev:** **Mailpit** acts as a catch-all inbox so every confirmation and
  reminder can be inspected without emailing real people:

  ```
  ./storage/app/tools/mailpit --smtp 127.0.0.1:1025 --listen 127.0.0.1:8025
  # .env
  MAIL_MAILER=smtp
  MAIL_HOST=127.0.0.1
  MAIL_PORT=1025
  ```

  Captured mail is viewable at **http://localhost:8025**. (Laravel's `log` driver —
  `MAIL_MAILER=log` — is an alternative that writes rendered emails to
  `storage/logs/laravel.log`.)
- **Production:** point the same `MAIL_*` variables at a real service (Mailgun,
  Postmark, Amazon SES, Resend, or SMTP) and run a queue worker so queued mailables
  dispatch. Run `php artisan config:clear` after editing `.env`.

---

## Running locally

Requires **PHP 8.3+** (with `pdo_sqlite`), Composer, and Node 20+.

```
composer install && npm install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite          # default SQLite connection
php artisan migrate
php artisan events:make-placeholders     # generate local event images
php artisan db:seed                       # add SEED_ROWS=5000 for a faster local set
composer run dev                          # server + queue + vite + logs
```

- App: http://localhost:8000
- Dev mail inbox (optional): see **Email delivery** (Mailpit at http://localhost:8025)
- Trigger reminders on demand: `php artisan events:send-reminders`

The app is **database-agnostic** — SQLite is the default; for production point
`DB_CONNECTION` at MySQL or PostgreSQL and run `php artisan migrate`.

---

## Testing & quality gates

Tests live in `tests/Feature` and `tests/Unit`, covering geocoding, image
resolution, the JSON feed and each filter (date/location/status), attendee
registration (incl. idempotency and validation), and the reminder windows
(including the "too early" and "cancelled" cases).

The full pipeline is green on **PHP 8.3 + SQLite**:

```
composer ci:check   # ESLint · Prettier · vue-tsc · Pint · PHPStan L7 · Pest (58 tests)
composer test       # Pint · PHPStan · Pest
```

> A few pre-existing static-analysis findings in the provided
> `EventSeeder`/`EventFactory` scaffold were hardened (without behavioural change)
> so the **entire** project passes PHPStan level 7 — not just the new code.
