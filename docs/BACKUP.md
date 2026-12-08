# Backups & restore

## What to back up

| Data | Where | How |
|---|---|---|
| Database (tours, bookings, inquiries, content, settings) | MySQL | Admin → System → **Create backup now**, or `php artisan site:backup` |
| Uploaded photos | `public/uploads/` | Download the folder (see below) |
| Configuration incl. `APP_KEY` | `.env` | Keep a copy in a password manager. Without `APP_KEY` the stored SMTP password cannot be decrypted. |

`deploy/update.sh` also creates a database backup automatically before every deployment.

Backups are written to `storage/app/backups/backup-YYYY-MM-DD-HHMMSS.zip` (not reachable from the web). Each ZIP contains `database.sql`, `manifest.json` and – only if you tick *include .env* – `env.txt`.

## Recommended routine

- Daily (automatic): `php artisan schedule:run` (cron, see DEPLOYMENT.md) creates a backup at 03:15.
- Weekly: Admin → System → Create backup → **Download** and store it off the server.
- Monthly: download `public/uploads`:
  ```bash
  rsync -az -e "ssh -p 65002" u123@<server>:~/domains/<domain>/public_html/public/uploads/ ~/Backups/uploads/
  ```
- Hostinger also keeps its own daily/weekly backups (hPanel → Files → Backups) – useful as a second safety net.

## Restore the database

```bash
ssh -p 65002 u123@<server>
cd ~/domains/<domain>/public_html
php artisan site:restore backup-2027-01-14-101500.zip     # file in storage/app/backups/ or a full path
# answer "yes" to confirm – this replaces ALL data (tables created later are removed)
php artisan optimize:clear && php artisan optimize
```

To restore on a new server: upload the ZIP to `storage/app/backups/`, set up `.env` with the **same `APP_KEY`** as before, then run the command above.

Alternatively import `database.sql` from the ZIP with phpMyAdmin (hPanel → Databases → phpMyAdmin → Import). Every statement ends with `;` (followed by a `-- @@END` marker comment), so phpMyAdmin accepts the file as is.

## Restore photos

```bash
rsync -az -e "ssh -p 65002" ~/Backups/uploads/ u123@<server>:~/domains/<domain>/public_html/public/uploads/
```

## Restore after a bad deployment

See `docs/DEPLOYMENT.md` → Rollback (`./deploy/update.sh --rollback`, optionally `--with-db`).
