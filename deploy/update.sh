#!/usr/bin/env bash
# =============================================================================
#  deploy/update.sh — deploy only changed files from your Mac to Hostinger
#
#  Usage:
#    ./deploy/update.sh              Deploy changed files, composer install, migrations, caches
#    ./deploy/update.sh --preview    Show what would be uploaded/deleted (nothing changes)
#    ./deploy/update.sh --rollback   Restore the files of the previous deployment
#    ./deploy/update.sh --rollback --with-db   …and restore the database backup taken before it
#    ./deploy/update.sh --list       List stored deployments
#
#  Options:  --skip-tests   --allow-dirty   --yes (no confirmation prompt)
#
#  Configuration: deploy/.deploy.env (copy deploy/deploy.env.example). Never commit it.
#  Never uploaded: .env, vendor/ (installed on the server with composer), user uploads
#  (public/uploads), storage/ (logs, caches, sessions, backups, PDFs), .git
# =============================================================================
set -Eeuo pipefail

cd "$(dirname "$0")/.."
ROOT="$(pwd)"
CONFIG="$ROOT/deploy/.deploy.env"

c_red=$'\033[31m'; c_grn=$'\033[32m'; c_yel=$'\033[33m'; c_bld=$'\033[1m'; c_off=$'\033[0m'
say()  { printf '%s\n' "${c_bld}▸${c_off} $*"; }
ok()   { printf '%s\n' "${c_grn}✓${c_off} $*"; }
warn() { printf '%s\n' "${c_yel}!${c_off} $*"; }
die()  { printf '%s\n' "${c_red}✗ $*${c_off}" >&2; exit 1; }

MODE="deploy"; SKIP_TESTS=0; ALLOW_DIRTY=0; ASSUME_YES=0; WITH_DB=0; ROLLBACK_ID=""
while [ $# -gt 0 ]; do
  case "$1" in
    --preview|--dry-run) MODE="preview" ;;
    --rollback) MODE="rollback"; if [ "${2:-}" != "" ] && [ "${2#--}" = "$2" ]; then ROLLBACK_ID="$2"; shift; fi ;;
    --list) MODE="list" ;;
    --with-db) WITH_DB=1 ;;
    --skip-tests) SKIP_TESTS=1 ;;
    --allow-dirty) ALLOW_DIRTY=1 ;;
    --yes|-y) ASSUME_YES=1 ;;
    -h|--help) sed -n '2,18p' "$0"; exit 0 ;;
    *) die "Unknown option: $1 (see --help)" ;;
  esac
  shift
done

# ---------- configuration ----------
[ -f "$CONFIG" ] || die "Missing $CONFIG — copy deploy/deploy.env.example and fill in your Hostinger SSH details."
# shellcheck disable=SC1090
. "$CONFIG"
: "${SSH_HOST:?SSH_HOST missing in deploy/.deploy.env}"
: "${SSH_USER:?SSH_USER missing}"
: "${REMOTE_PATH:?REMOTE_PATH missing}"
SSH_PORT="${SSH_PORT:-65002}"
REMOTE_PHP="${REMOTE_PHP:-php}"
REMOTE_COMPOSER="${REMOTE_COMPOSER:-composer}"
KEEP_RELEASES="${KEEP_RELEASES:-5}"
REMOTE_PATH="${REMOTE_PATH%/}"
SSH_KEY_OPT=""; [ -n "${SSH_KEY:-}" ] && SSH_KEY_OPT="-i $SSH_KEY"
SSH_BIN="${SSH_BIN:-ssh}"
SSH_CMD="$SSH_BIN -p $SSH_PORT $SSH_KEY_OPT -o ServerAliveInterval=20 -o ConnectTimeout=15"
REMOTE="$SSH_USER@$SSH_HOST"
DEPLOY_DIR="$REMOTE_PATH/.deploy"

remote() { $SSH_CMD "$REMOTE" "$@"; }

# Prefer a modern rsync (Homebrew). macOS' bundled rsync/openrsync lacks options we rely on.
RSYNC="rsync"
for candidate in /opt/homebrew/bin/rsync /usr/local/bin/rsync; do [ -x "$candidate" ] && RSYNC="$candidate" && break; done
if "$RSYNC" --version 2>/dev/null | head -1 | grep -qi openrsync; then
  die "Your rsync is 'openrsync' (macOS default). Install the full version first:  brew install rsync"
fi

# Files that are NEVER uploaded or deleted on the server.
FILTERS=(
  --exclude=/.git/ --exclude=/.github/ --exclude=.DS_Store --exclude='*.swp' --exclude=/node_modules/
  --include=/.env.example --exclude=/.env --exclude='/.env.*'
  --exclude=/deploy/.deploy.env --exclude=/.deploy/ --exclude=/tests/ --exclude=/phpunit.xml
  --exclude=/vendor/ --exclude=/node_modules/ --exclude=/.phpunit.result.cache
  --include=/public/uploads/.htaccess --exclude='/public/uploads/*'
  --exclude='/storage/*' --exclude='/bootstrap/cache/*.php'
  --exclude='*.log' --exclude='*.sqlite'
)
RSYNC_BASE=(-rlptzc --delete "${FILTERS[@]}" -e "$SSH_CMD")

# ---------- helpers ----------
confirm() {
  [ "$ASSUME_YES" = "1" ] && return 0
  printf '%s [y/N] ' "$1"; read -r answer
  case "$answer" in y|Y|yes|YES) return 0 ;; *) die "Aborted." ;; esac
}

changes() { # itemized list of what rsync would change
  "$RSYNC" "${RSYNC_BASE[@]}" --dry-run --itemize-changes ./ "$REMOTE:$REMOTE_PATH/" | grep -Ev '^(\.d|cd)' || true
}

summarise() {
  local list="$1"
  local up del new
  up=$(printf '%s\n' "$list" | grep -c '^<f' || true)
  new=$(printf '%s\n' "$list" | grep -c '^<f+++++++' || true)
  del=$(printf '%s\n' "$list" | grep -c '^\*deleting' || true)
  echo "  ${up} file(s) to upload (${new} new), ${del} file(s) to delete on the server"
}

# ---------- preflight ----------
preflight() {
  say "Checking SSH connection to $REMOTE (port $SSH_PORT)…"
  remote "test -d '$REMOTE_PATH'" || die "Cannot reach $REMOTE_PATH on the server. Check deploy/.deploy.env and that SSH is enabled in hPanel."
  ok "Connected."
  if [ "$MODE" = "deploy" ]; then
    if command -v git >/dev/null 2>&1 && [ -d .git ] && [ "$ALLOW_DIRTY" = "0" ] && [ -n "$(git status --porcelain)" ]; then
      die "You have uncommitted changes. Commit them first (git add -A && git commit) or use --allow-dirty."
    fi
    say "Syntax check of PHP files…"
    local bad=0
    while IFS= read -r f; do php -l "$f" >/dev/null 2>&1 || { warn "Syntax error: $f"; bad=1; }; done < <(find app bootstrap config routes database lang -name '*.php'; echo public/index.php)
    [ "$bad" = "0" ] || die "Fix the PHP syntax errors above before deploying."
    ok "PHP syntax OK."
    if [ "$SKIP_TESTS" = "0" ]; then
      say "Running automated tests…"
      [ -d vendor ] || die "Run 'composer install' locally first (needed for the tests)."
      php artisan test >/tmp/deploy-tests.log 2>&1 || { tail -40 /tmp/deploy-tests.log; die "Tests failed — deployment stopped (see above). Use --skip-tests only if you know why."; }
      ok "$(grep -E 'Tests:' /tmp/deploy-tests.log | tail -1 | sed 's/\x1b\[[0-9;]*m//g' | xargs)"
    fi
  fi
}

# ---------- modes ----------
do_list() {
  remote "ls -1t '$DEPLOY_DIR/releases' 2>/dev/null | while read -r d; do echo \"\$d  \$(cat '$DEPLOY_DIR/releases/'\"\$d\"'/.status' 2>/dev/null)\"; done" || true
}

do_preview() {
  preflight
  say "Comparing local files with the server (nothing will be changed)…"
  local list; list="$(changes)"
  if [ -z "$list" ]; then ok "The server is already up to date."; return; fi
  printf '%s\n' "$list" | sed -E 's/^<f\+{9} /  + NEW      /; s/^<f[^ ]* /  ~ CHANGED  /; s/^\*deleting +/  - DELETE   /'
  echo; summarise "$list"
}

do_deploy() {
  preflight
  local list; list="$(changes)"
  if [ -z "$list" ]; then ok "Nothing to deploy — the server is already up to date."; exit 0; fi
  summarise "$list"
  confirm "Deploy these changes to $SSH_HOST?"

  local id; id="$(date +%Y%m%d-%H%M%S)"
  local rel="$DEPLOY_DIR/releases/$id"
  say "Preparing release $id…"
  remote "mkdir -p '$rel/files' '$REMOTE_PATH/storage/app/private/pdf' '$REMOTE_PATH/storage/app/backups' '$REMOTE_PATH/storage/framework/cache/data' '$REMOTE_PATH/storage/framework/sessions' '$REMOTE_PATH/storage/framework/views' '$REMOTE_PATH/storage/logs' '$REMOTE_PATH/bootstrap/cache' '$REMOTE_PATH/public/uploads' && echo 'in progress' > '$rel/.status'"
  # Files that will be created (rollback must delete them again).
  printf '%s\n' "$list" | grep '^<f+++++++' | sed -E 's/^[^ ]+ //' > /tmp/deploy-new-files.txt || true
  "$RSYNC" -az -e "$SSH_CMD" /tmp/deploy-new-files.txt "$REMOTE:$rel/.new-files"

  # Database backup before migrations (only if the app is already installed).
  local installed=0
  remote "test -f '$REMOTE_PATH/.env'" && installed=1
  if [ "$installed" = "1" ]; then
    say "Backing up the database before deploying…"
    local dbb; dbb="$(remote "cd '$REMOTE_PATH' && $REMOTE_PHP artisan site:backup" | sed -n 's#.*storage/app/backups/##p' | tr -d '[:space:]')"
    [ -n "$dbb" ] && remote "echo '$dbb' > '$rel/.db-backup'" && ok "Database backup: $dbb"
  fi

  rollback_on_error() {
    warn "Deployment failed — restoring the previous files…"
    # The failure may have happened half-way through the migrations, so the database backup
    # taken seconds earlier is restored as well.
    MODE="rollback"; ROLLBACK_ID="$id"; ASSUME_YES=1; WITH_DB=1
    do_rollback || true
    die "Deployment $id failed and was rolled back. Check the output above."
  }
  trap rollback_on_error ERR

  say "Uploading changed files (replaced files are kept in .deploy/releases/$id)…"
  "$RSYNC" "${RSYNC_BASE[@]}" --backup --backup-dir="$rel/files" ./ "$REMOTE:$REMOTE_PATH/"
  ok "Files uploaded."

  if [ "$installed" = "1" ]; then
    say "Installing PHP packages (composer), running migrations, rebuilding caches…"
    remote "cd '$REMOTE_PATH' && chmod -R u+rwX storage bootstrap/cache public/uploads && $REMOTE_COMPOSER install --no-dev --optimize-autoloader --no-interaction --no-progress && $REMOTE_PHP artisan migrate --force && $REMOTE_PHP artisan optimize:clear && $REMOTE_PHP artisan optimize"
  else
    remote "chmod -R u+rwX '$REMOTE_PATH/storage' '$REMOTE_PATH/bootstrap/cache' '$REMOTE_PATH/public/uploads' && cd '$REMOTE_PATH' && $REMOTE_COMPOSER install --no-dev --optimize-autoloader --no-interaction --no-progress"
    warn "First installation: no .env on the server yet, so migrations were skipped."
    echo "   Finish the setup once over SSH (see docs/DEPLOYMENT.md, step 5):"
    echo "     ssh -p $SSH_PORT $REMOTE"
    echo "     cd $REMOTE_PATH && cp .env.example .env && nano .env"
    echo "     php artisan key:generate && php artisan migrate --force && php artisan db:seed --force"
    echo "     php artisan admin:create you@example.com \"Your Name\"   &&   php artisan optimize"
  fi
  trap - ERR

  remote "echo 'deployed $(date '+%Y-%m-%d %H:%M')' > '$rel/.status' && echo '$id' > '$DEPLOY_DIR/current'"
  # Keep only the most recent releases.
  remote "cd '$DEPLOY_DIR/releases' && ls -1t | tail -n +$((KEEP_RELEASES + 1)) | xargs -I{} rm -rf '{}'" || true
  ok "Deployment $id complete."
  if [ -n "${APP_URL:-}" ]; then
    local code; code="$(curl -s -o /dev/null -w '%{http_code}' "$APP_URL" || true)"
    [ "$code" = "200" ] && ok "Health check: $APP_URL responded 200." || warn "Health check: $APP_URL responded $code — please check the website."
  fi
}

do_rollback() {
  local id="$ROLLBACK_ID"
  if [ -z "$id" ]; then
    id="$(remote "cat '$DEPLOY_DIR/current' 2>/dev/null" || true)"
    [ -n "$id" ] || die "No previous deployment found to roll back."
  fi
  local rel="$DEPLOY_DIR/releases/$id"
  remote "test -d '$rel'" || die "Release $id not found (see --list)."
  say "Rolling back deployment $id on $SSH_HOST…"
  [ "$WITH_DB" = "1" ] && warn "The database will be restored to the backup taken before $id. Bookings/messages received since then will be lost!"
  confirm "Restore the files that deployment $id replaced?"
  remote "set -e; cd '$REMOTE_PATH'
    if [ -s '$rel/.new-files' ]; then while IFS= read -r f; do [ -n \"\$f\" ] && rm -f -- \"\$f\"; done < '$rel/.new-files'; fi
    if [ -d '$rel/files' ] && [ -n \"\$(ls -A '$rel/files' 2>/dev/null)\" ]; then cp -a '$rel/files/.' ./; fi"
  if [ "$WITH_DB" = "1" ]; then
    local dbb; dbb="$(remote "cat '$rel/.db-backup' 2>/dev/null" || true)"
    if [ -n "$dbb" ]; then
      remote "cd '$REMOTE_PATH' && $REMOTE_PHP artisan site:restore '$dbb' --force"
      ok "Database restored from $dbb."
    else
      warn "No database backup recorded for $id — database left unchanged."
    fi
  fi
  remote "cd '$REMOTE_PATH' && ( $REMOTE_COMPOSER install --no-dev --optimize-autoloader --no-interaction --no-progress -q && $REMOTE_PHP artisan optimize:clear && $REMOTE_PHP artisan optimize ) >/dev/null 2>&1 || true; echo 'rolled back $(date '+%Y-%m-%d %H:%M')' > '$rel/.status'
    prev=\$(ls -1t '$DEPLOY_DIR/releases' | grep -v '^$id\$' | head -1); [ -n \"\$prev\" ] && echo \"\$prev\" > '$DEPLOY_DIR/current' || rm -f '$DEPLOY_DIR/current'"
  ok "Rollback of $id complete."
}

case "$MODE" in
  preview) do_preview ;;
  rollback) do_rollback ;;
  list) do_list ;;
  *) do_deploy ;;
esac
