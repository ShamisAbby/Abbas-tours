# Deployment – GitHub & Hostinger

Nothing has been deployed publicly. These steps assume you have bought the domain and a Hostinger plan with SSH access (Premium/Business shared hosting or higher).

## 1. Get the code from GitHub (on your Mac)

The code lives in the private repository **ShamisAbby/Abbas-tours** (Laravel 12).

```bash
git clone git@github.com:ShamisAbby/Abbas-tours.git ~/Projects/abbas-tours
cd ~/Projects/abbas-tours
composer install                      # needs PHP 8.2+ and Composer on the Mac (brew install php composer)
```

`.gitignore` keeps `.env`, `deploy/.deploy.env`, uploads, storage, logs and caches out of GitHub.

## 2. Prepare Hostinger (hPanel)

1. **Domain** → point it to the hosting plan.
2. **Advanced → PHP Configuration** → PHP **8.2 or newer** (8.3 recommended); enable extensions `pdo_mysql`, `mbstring`, `gd`, `zip`, `intl`, `fileinfo`, `openssl`, `bcmath` (usually on by default). Composer is pre-installed on Hostinger's SSH (`composer --version`). Set `upload_max_filesize` and `post_max_size` to at least `16M`.
3. **Databases → MySQL Databases** → create a database + user, note name, user and password.
4. **Advanced → SSH Access** → enable SSH; note IP, port (usually `65002`) and username. Add your Mac's public key (`cat ~/.ssh/id_ed25519.pub`) under *SSH keys*.
5. **Security → SSL** → install the free SSL certificate.
6. **Emails** → create the mailbox used for sending (e.g. `info@…`).

### Where the files go

- **Option A – recommended:** upload the project to `~/domains/<domain>/app` and make the domain's document root point to `~/domains/<domain>/app/public` (Websites → Advanced → *Change document root*, if available on your plan). Application files are then outside the web root.
- **Option B – simplest:** upload into `~/domains/<domain>/public_html`. The included root `.htaccess` sends every request to `/public` and blocks `app/`, `storage/`, `vendor/`, `.env` etc.

## 3. Configure the deploy script (on your Mac)

```bash
brew install rsync                    # macOS' built-in rsync is too old
cp deploy/deploy.env.example deploy/.deploy.env
nano deploy/.deploy.env               # SSH_HOST, SSH_PORT, SSH_USER, SSH_KEY, REMOTE_PATH, REMOTE_COMPOSER, APP_URL
chmod +x deploy/update.sh
./deploy/update.sh --preview          # tests the SSH connection and lists the files
```

## 4. First deployment

```bash
./deploy/update.sh
```

The script syntax-checks all PHP files, runs the automated tests (`php artisan test`), uploads the files, runs `composer install --no-dev` on the server and – because there is no `.env` on the server yet – prints the one-time setup commands.

## 5. One-time server setup (over SSH)

```bash
ssh -p 65002 u123456789@<server-ip>
cd ~/domains/<domain>/public_html          # or …/app for option A
cp .env.example .env
nano .env        # APP_ENV=production, APP_DEBUG=false, APP_URL=https://www.<domain>, FORCE_HTTPS=true, DB_* values, MAIL_MAILER=log (SMTP is set in Admin → Settings → Email)
php artisan key:generate                        # creates APP_KEY – keep a copy of .env somewhere safe!
php artisan migrate --force
php artisan db:seed --force                                # base content; tours stay hidden until verified
php artisan admin:create you@example.com "Your Name"   # first account = the one Super Admin (password asked hidden)
php artisan optimize                            # caches config, routes and views for speed
chmod -R u+rwX storage bootstrap/cache public/uploads
```

Then open `https://www.<domain>/admin`, sign in and work through `docs/SETUP_CHECKLIST.md`.

**Cron job** (hPanel → Advanced → Cron Jobs, every minute or at least daily): `cd ~/domains/<domain>/public_html && php artisan schedule:run`. It makes a nightly database backup and prunes old analytics rows.

> After editing `.env` on the server, always run `php artisan optimize` again – the configuration is cached.

## 6. Every later update

```bash
git add -A && git commit -m "Describe the change" && git push
./deploy/update.sh --preview     # optional: see exactly what will change
./deploy/update.sh
```

What `deploy/update.sh` does:

1. Checks the SSH connection, refuses to deploy uncommitted changes (`--allow-dirty` to override), syntax-checks PHP and runs the tests (`--skip-tests` to skip).
2. Compares files by checksum and uploads **only changed files**; files deleted locally are deleted on the server.
3. **Never** uploads or deletes: `.env`, `deploy/.deploy.env`, `vendor/` (installed on the server by Composer), `public/uploads/*` (customer photos), `storage/*` (logs, cache, sessions, backups, PDFs), `bootstrap/cache/*.php`, `.git`, `tests/`, `*.log`, `*.sqlite`.
4. Backs up the database (`storage/app/backups/backup-*.zip`) before migrating.
5. Keeps every replaced/deleted file in `.deploy/releases/<timestamp>/files` and remembers which files were new.
6. Runs `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan optimize:clear` and `php artisan optimize`.
7. **If anything fails, the files and the database backup from step 4 are restored automatically** and the script stops with an error.
8. Keeps the last 5 releases (`KEEP_RELEASES`) and performs an HTTP health check on `APP_URL`.

### Rollback

```bash
./deploy/update.sh --list                     # releases and their status
./deploy/update.sh --rollback                 # restore the files of the latest deployment
./deploy/update.sh --rollback 20270114-101500 # a specific release
./deploy/update.sh --rollback --with-db       # also restore the database backup taken before that deployment
```

`--with-db` replaces the whole database: bookings or messages received after that deployment are lost, so only use it when a migration damaged data.

## 7. Production checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `FORCE_HTTPS=true`, correct `APP_URL`
- [ ] `APP_KEY` generated and `.env` backed up off the server
- [ ] SMTP test email works (Admin → Settings → Email)
- [ ] `https://www.<domain>/robots.txt` allows crawling and lists the sitemap
- [ ] Admin → System shows all checks green (writable folders, APP_KEY, debug off)
- [ ] Maintenance mode is OFF
- [ ] Google Search Console set up (`docs/SEO.md`)

## Troubleshooting

| Symptom | Fix |
|---|---|
| "500" error page | `tail -50 storage/logs/laravel.log` on the server |
| Styles missing / 404 on assets | Option B: root `.htaccess` missing; option A: document root must be `/public` |
| Emails not arriving | Admin → Email logs shows the failure reason; check SMTP settings and the spam folder; add SPF/DKIM in hPanel → Emails |
| Uploads fail | Increase `upload_max_filesize`/`post_max_size`; `chmod -R u+rwX public/uploads` |
| "openrsync" error on Mac | `brew install rsync` |
| Changed `.env` has no effect | `php artisan optimize` (configuration is cached) |
| `composer: command not found` on the server | set `REMOTE_COMPOSER="php ~/composer.phar"` in `deploy/.deploy.env` after downloading composer.phar |
