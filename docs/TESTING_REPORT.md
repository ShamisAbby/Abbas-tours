# Testing report (Laravel version)

Date: 8 December 2026 · Laravel 12.75 · PHP 8.3 · MariaDB 10.11 · Chromium (Playwright)

## Summary

| Area | Method | Result |
|---|---|---|
| Automated suite (41 tests, 229 assertions) | `php artisan test` on SQLite (in memory) | ✅ 41/41 |
| Same suite on the production database engine | `php artisan test` with `DB_CONNECTION=mysql` on MariaDB 10.11 | ✅ 41/41 |
| Every public route + every URL in the sitemap | HTTP checks | ✅ 200 (unknown pages 404) |
| Every admin page (42 URLs) | logged-in browser, checks for PHP errors, JS errors and non-200 | ✅ 0 errors |
| Booking wizard end-to-end | real browser: live price 2 / 4 / 4+option / 7 people (590 € / 920 € / 1.120 € / 1.743 € with test tiers), validation, submit, thank-you page | ✅ |
| Quote popup | real browser, AJAX submit with lazily fetched CSRF token | ✅ |
| Admin confirmation | real browser: confirm dialog → status *Confirmed* → PDF generated → email with PDF attachment → email log | ✅ |
| PDF | text extracted and checked (umlauts, dates, totals) | ✅ |
| Cookie-free browsing | `Set-Cookie` checked on public pages and on the analytics beacon | ✅ none (a session cookie is only set on form pages – strictly necessary CSRF protection) |
| Design | screenshots desktop 1440 px and mobile 390 px compared with the approved design | ✅ |
| Deployment script | simulated Hostinger server (local folder + SSH stand-in), including `composer install --no-dev` | ✅ see below |

## Automated test cases (`tests/`)

- **Pricing (unit, 4)** – per-person price and options (per person / per booking / inactive / unknown ignored); group-size tiers use the matching rate (never one price × people), per-group tiers; missing prices → "Preis auf Anfrage"; participant limits.
- **Public site (11)** – all German pages render with footer credit; seeded tours hidden until verified (also not in the sitemap); published-but-unverified tour hidden; Schema.org `Offer` only with a real price; homepage/listing set no cookies; only approved reviews shown; submitted review is pending; scheduled blog posts appear only after their date; redirects for old URLs; maintenance mode 503 + Retry-After while admins keep access; robots.txt blocks crawling outside production.
- **Booking (10)** – request stored as *Received*, never auto-confirmed, reference format, tracking token, acknowledgment email logged; server-side price recalculation; validation and participant limits; duplicate submissions → one booking; honeypot and too-fast bots rejected; tracking link requires the secret token; admin confirmation → PDF + email with attachment + history; invalid status transitions refused; failed SMTP delivery logged with reason (password never in the log); quote popup JSON success / 422 errors.
- **Admin (13)** – login required; wrong password; login rate limit; inactive accounts blocked; role and custom permissions (403); all admin pages render; tour cannot be published before the verification checklist is complete; overlapping price tiers rejected; slug change → 301 redirect; opening an inquiry marks it *Opened*; SMTP password encrypted at rest, never shown, kept when the field is left empty; Super Admin cannot be deleted or demoted / granted; cache clearing keeps data, backup → delete → restore.
- **Analytics (3)** – no IP and no cookie stored, source/country/language classified; bots, Do-Not-Track, Global Privacy Control and admin pages not counted; visitor counting.

Run them:

```bash
php artisan test                                               # SQLite in memory
DB_CONNECTION=mysql DB_DATABASE=abbas_test DB_USERNAME=… DB_PASSWORD=… php artisan test   # MySQL/MariaDB
```

## Deployment tests (simulated server)

| Scenario | Result |
|---|---|
| `--preview` on an empty server | lists 256 new files, changes nothing ✅ |
| First deployment (no `.env` on the server) | files uploaded, `composer install --no-dev` run, migrations skipped, setup commands printed ✅ |
| Update with a new migration | DB backup taken, migration run, caches rebuilt, site responds 200 ✅ |
| `--rollback --with-db` | files restored, database restored, table created by the rolled-back migration removed ✅ |
| Failing migration during deploy | files **and** database restored automatically, error reported, site still 200 ✅ |

## Issues found during the Laravel port and fixed

1. The analytics beacon (POST) started a session and set a cookie → the beacon route now never starts a session.
2. Per-request SEO data and settings were kept between requests in long-running processes/tests → reset at the start of every request.
3. Database backups on MySQL listed tables of other databases on the same server → limited to the app's own database.
4. Restoring a backup left tables created by later migrations → restore now removes tables that are not in the backup.
5. A failed deployment restored files but not the half-migrated database → the pre-deploy backup is restored too.
6. Admin dashboard cards inside grids were shifted by 18 px (card spacing rule) → fixed in `admin.css`.

## Not tested here (needs the real environment)

- Real SMTP delivery through the Hostinger mailbox → use *Admin → Settings → Email → Send test email* after setup.
- Deployment to the real Hostinger server over SSH and Apache `.htaccess` rules (tested with PHP's built-in server and a simulated server).
- Real photos and final texts – placeholders until the company provides them.
- Lighthouse / Core Web Vitals on the live domain – run PageSpeed Insights after launch.
