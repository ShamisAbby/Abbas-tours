# Abbas Private Guide Zanzibar – Laravel website & admin dashboard

German-language tourism website for **private excursions on Zanzibar, Tanzania safaris and spiritual / cultural tours**, with an English-language admin dashboard that runs the whole business: bookings, inquiries, tours & group-size pricing, blog, content, media, cookie-free analytics and email.

> **Status:** feature-complete and tested on Laravel 12 (41 automated tests on SQLite *and* MariaDB 10.11, browser end-to-end tests, simulated Hostinger deployments).
> **Not deployed yet.** Before going live see [`docs/SETUP_CHECKLIST.md`](docs/SETUP_CHECKLIST.md) – company details, legal texts, photos and the prices from `Safaris.pdf` still have to be added. The site name "Abbas Private Guide Zanzibar" can be changed in Admin → Settings → Company.

## Technology

| Layer | Choice |
|---|---|
| Framework | **Laravel 12** (PHP 8.2+, tested on 8.3) |
| Database | MySQL / MariaDB in production (Hostinger), SQLite for the test suite – Laravel migrations |
| Views | Blade templates; public site German (`lang="de"`), admin English |
| Frontend | Hand-written CSS, Alpine.js 3 – no build step, no Node.js needed |
| Vendor JS (self-hosted) | Alpine.js, Quill 2 (editor), Chart.js 4, jsVectorMap – no CDNs |
| Fonts | Bebas Neue + Bricolage Grotesque + Urbanist + Satisfy (accent), self-hosted (no Google Fonts requests) |
| Email | Laravel Mail (Symfony Mailer); SMTP configured in the dashboard, password encrypted with `APP_KEY` |
| PDF | Built-in PDF writer for booking confirmations (umlauts, €) – no extra packages |

## Project structure

```
app/
  Models/                 Eloquent models (Tour, Booking, Inquiry, Review, BlogPost, Admin, …)
  Services/               Pricing, Bookings, Catalog, Analytics, Seo, Content, Settings,
                          Images (resize + WebP), Backup, Mail/ (Mailer + Notifier), Pdf/
  Http/Controllers/Site/  public website (German URLs)
  Http/Controllers/Admin/ dashboard
  Http/Middleware/        lazy sessions (cookie-free browsing), security headers,
                          maintenance mode, admin permissions, admin locale
  Mail/BrandedMail.php    every outgoing email (Blade templates in resources/views/emails)
  Support/                spam guard (honeypot + signed time trap), email building blocks
  helpers.php             view helpers (money(), picture(), icon(), admin form fields …)
bootstrap/app.php         middleware, redirects-before-404, friendly 419 handling
config/site.php           project settings (uploads, cookie-free routes, page sizes)
routes/web.php            public routes · admin.php dashboard · pages.php CMS pages (last)
routes/console.php        artisan commands (admin:create, site:backup, …) and the scheduler
database/migrations       schema · seeders/DatabaseSeeder.php base content (no invented facts)
lang/de, lang/en          validation messages (German site, English admin)
resources/views           site/, admin/, emails/, errors/
public/                   web root: index.php, assets/, uploads/ (user media – never deployed over)
deploy/update.sh          incremental deployment from your Mac (preview / rollback)
docs/                     deployment, admin guide, backups, SEO, testing report, setup checklist
tests/                    PHPUnit feature & unit tests
```

## Local development

Requirements: PHP 8.2+ with `pdo_mysql`/`pdo_sqlite`, `gd`, `zip`, `mbstring`, `intl`, and Composer (`brew install php composer`).

```bash
git clone git@github.com:ShamisAbby/Abbas-tours.git && cd Abbas-tours
composer install
cp .env.example .env            # set APP_ENV=local, APP_DEBUG=true, APP_URL=http://localhost:8000,
                                # DB_* (or DB_CONNECTION=sqlite), LOG_LEVEL=debug, MAIL_MAILER=log
php artisan key:generate
php artisan migrate --seed      # categories, destinations, pages, menus, FAQs, blog, DRAFT tours
php artisan site:demo-publish   # LOCAL PREVIEW ONLY: publish the draft tours without verification
php artisan admin:create you@example.com "Your Name"
php artisan serve
```

Open <http://localhost:8000> (website) and <http://localhost:8000/admin> (dashboard).
With `MAIL_MAILER=log` (and `LOG_LEVEL=debug`) emails are written to `storage/logs/laravel.log` instead of being sent.

### Useful commands

| Command | Purpose |
|---|---|
| `php artisan admin:create email "Name"` | first account = the one Super Admin; password asked hidden (or `ADMIN_PASSWORD`) |
| `php artisan site:backup [--with-env]` | database backup to `storage/app/backups` |
| `php artisan site:restore <file> [--force]` | restore a backup (replaces all data) |
| `php artisan site:prune-analytics` | delete raw page views older than 25 months |
| `php artisan schedule:run` | cron entry point: nightly backup, monthly pruning |
| `php database/tools/generate_scenes.php` | re-generate the illustrated placeholder images |

## Tests

```bash
php artisan test                                    # SQLite in memory
DB_CONNECTION=mysql DB_DATABASE=abbas_test DB_USERNAME=… DB_PASSWORD=… php artisan test
```

`deploy/update.sh` runs the suite automatically before every deployment. Details: [`docs/TESTING_REPORT.md`](docs/TESTING_REPORT.md).

## Deployment

See [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md). In short:

```bash
cp deploy/deploy.env.example deploy/.deploy.env   # SSH details for Hostinger (git-ignored)
./deploy/update.sh --preview                       # what would change
./deploy/update.sh                                 # changed files only, DB backup, composer, migrate, caches
./deploy/update.sh --rollback                      # undo the last deployment (add --with-db for the DB)
```

## Documentation

- [Setup checklist – what the company must provide](docs/SETUP_CHECKLIST.md)
- [Deployment to Hostinger & GitHub](docs/DEPLOYMENT.md)
- [Admin guide](docs/ADMIN_GUIDE.md)
- [Backups & restore](docs/BACKUP.md)
- [SEO & Google Search Console](docs/SEO.md)
- [Testing report](docs/TESTING_REPORT.md)

## Integrity rules built into the code

- No company facts, prices, reviews or testimonials are invented. Missing information is shown as clearly marked placeholders (`[PLATZHALTER]`, "Preis auf Anfrage") and listed on the dashboard.
- Tours are visible only when **published and verified** through the checklist; seeded tours start as unverified drafts.
- Group-size prices (Safaris.pdf) are entered as tiers; totals are never a single price multiplied by people.
- Booking requests are never confirmed automatically; confirmation (PDF + email) is a manual admin action.
- Reviews appear only after approval. Schema.org `Offer` is emitted only when a real price exists.

## Security notes

- Secrets live only in `.env` (git-ignored, never deployed). The SMTP password is encrypted in the database with `APP_KEY` and never sent back to the browser.
- CSRF protection on every form; honeypot + signed time-trap spam protection; rate limits on bookings, inquiries, reviews, logins and status lookups (cache keys are keyed hashes – no raw IPs stored).
- Normal browsing is cookie-free; a session cookie is only set on pages with forms. Analytics use no cookies and store no IP addresses.
- Bcrypt passwords, session invalidation on password change (`auth.session`), login throttling, single-use 60-minute reset links.
- Roles (Super Admin / Administrator / Editor) plus per-user permissions; important actions are written to the activity log.
- Security headers (CSP, X-Frame-Options, nosniff, Referrer-Policy, HSTS on HTTPS); uploads are re-encoded images only and PHP execution is disabled in `public/uploads`.

Website entwickelt von Shamis Aziz.
