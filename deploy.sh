#!/usr/bin/env bash
#
# Deploy Natty Sportwear ERP.
#
#   ./deploy.sh            On your Mac (in the project folder, on the develop branch):
#                          runs the tests, merges develop into main, pushes to GitHub,
#                          then logs in to the server (asks the root password) and
#                          runs "./deploy.sh server" there.
#
#   ./deploy.sh server     On the server, as the deploy user (su - deploy):
#                          backup -> git pull -> composer -> npm build -> migrate -> optimize.
#
# Settings: your local .env (never in git) is uploaded to the server on every deploy.
# On the server these are always replaced (see PRODUCTION below), so local values can't leak there:
#   APP_ENV=production  APP_DEBUG=false  APP_URL=https://your-domain.com  LOG_LEVEL=warning
# They are baked into the config cache. Don't run "php artisan config:clear" / "optimize:clear"
# on the server (it would switch to your local values): run "./deploy.sh server" instead.
#
# Options (Mac):  SKIP_TESTS=1 ./deploy.sh      deploy without running the tests
#                 SERVER=root@203.0.113.10 ./deploy.sh      (another server address)
#
# Set your own server and domain below (SERVER and APP_URL in PRODUCTION).
#
# Everything is inside main() so bash reads the whole file before running it:
# "git pull" may replace this file while it runs.

set -euo pipefail

SERVER="${SERVER:-root@your-domain.com}"
APP_DIR="/var/www/natty-erp"
BACKUP_DIR="/home/deploy/backups"
PHP_FPM="php8.4-fpm"
PRODUCTION=(APP_ENV=production APP_DEBUG=false APP_URL=https://your-domain.com LOG_LEVEL=warning)

# Reuse one SSH connection, so the root password is asked only once per deploy
SSH=(ssh -o ControlMaster=auto -o "ControlPath=/tmp/natty-erp-ssh-%C" -o ControlPersist=120)

# php artisan, with the production values replacing the ones from .env
artisan() { env "${PRODUCTION[@]}" php artisan "$@"; }

step() { printf '\n\033[1;34m==> %s\033[0m\n' "$1"; }
fail() { printf '\n\033[1;31mDeploy stopped: %s\033[0m\n' "$1" >&2; exit 1; }

# ---------------------------------------------------------------------------
# On the Mac
# ---------------------------------------------------------------------------
deploy_from_mac() {
    [[ "$(git branch --show-current)" == "develop" ]] || fail "switch to the develop branch first (git checkout develop)."
    [[ -z "$(git status --porcelain)" ]] || fail "you have uncommitted changes. Commit them first (git status)."
    [[ -f .env ]] || fail "no .env in the project folder."
    ! git ls-files --error-unmatch .env >/dev/null 2>&1 || fail ".env is in git. Remove it: git rm --cached .env (it holds passwords)."

    if [[ "${SKIP_TESTS:-0}" != "1" ]]; then
        step "Running tests"
        php artisan test --compact || fail "tests failed. Nothing was deployed."
    fi

    step "Pushing develop and updating main"
    git push origin develop
    git checkout main
    git merge --no-edit develop || { git merge --abort; git checkout develop; fail "develop could not be merged into main."; }
    git push origin main
    git checkout develop

    step "Updating the code on $SERVER (enter the server's root password)"
    "${SSH[@]}" "$SERVER" "su - deploy -c 'cd $APP_DIR && mkdir -p $BACKUP_DIR && git fetch --quiet origin main && git reset --quiet --hard origin/main'"

    step "Uploading your .env"
    "${SSH[@]}" "$SERVER" "umask 077 && cat > $APP_DIR/.env.new && chown deploy:deploy $APP_DIR/.env.new && mv $APP_DIR/.env.new $APP_DIR/.env" < .env

    step "Deploying"
    "${SSH[@]}" -t "$SERVER" "su - deploy -c 'cd $APP_DIR && bash deploy.sh server' && systemctl reload $PHP_FPM"

    step "Done: $(git log --oneline -1 main)"
}

# ---------------------------------------------------------------------------
# On the server (as deploy)
# ---------------------------------------------------------------------------
deploy_on_server() {
    [[ "$(whoami)" == "deploy" ]] || fail "run this as the deploy user: su - deploy"
    cd "$APP_DIR"

    step "Backup before deploy"
    mkdir -p "$BACKUP_DIR"
    local stamp
    stamp="$(date +%F-%H%M)"
    sqlite3 database/database.sqlite ".backup '$BACKUP_DIR/db-before-deploy-$stamp.sqlite'"
    find "$BACKUP_DIR" -name 'db-before-deploy-*.sqlite' -mtime +14 -delete
    echo "Saved $BACKUP_DIR/db-before-deploy-$stamp.sqlite"

    step "Getting the latest code"
    cp .env "$BACKUP_DIR/env-latest"
    git fetch --quiet origin main
    git reset --quiet --hard origin/main
    [[ -f .env ]] || cp "$BACKUP_DIR/env-latest" .env
    git log --oneline -1
    chmod 600 .env

    step "PHP packages"
    composer install --no-dev --optimize-autoloader --no-interaction --quiet

    step "Building CSS/JS"
    npm ci --silent
    npm run build --silent

    step "Database changes (app shows the maintenance page for a few seconds)"
    artisan down --retry=10
    trap 'artisan up' EXIT
    artisan migrate --force

    step "Caching config, routes and views (with the production values)"
    artisan optimize
    [[ "$(php artisan config:show app.debug 2>/dev/null)" == *false* ]] || { trap - EXIT; fail "APP_DEBUG is not false after caching. Site left in maintenance mode on purpose; check the config."; }
    artisan up
    trap - EXIT

    step "Deployed $(git log --oneline -1)"
}

main() {
    case "${1:-}" in
        server) deploy_on_server ;;
        "") deploy_from_mac ;;
        *) echo "Usage: ./deploy.sh          (on your Mac)"; echo "       ./deploy.sh server   (on the server, as deploy)"; exit 1 ;;
    esac
}

main "$@"
exit
