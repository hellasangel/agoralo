#!/usr/bin/env bash
#
# Agoralo — production deploy step (runs ON the server).
#
# Runs as the dedicated deploy user (its name is kept out of this public repo).
# Installed by deploy/server-setup-ci.sh to ~<deploy-user>/agoralo-ci/remote-deploy.sh
# (root-owned) and bound to the GitHub Actions SSH key as a *forced command*: that key can run
# nothing except this script. GitHub sends the commit SHA as the SSH command, which
# arrives here in $SSH_ORIGINAL_COMMAND.
#
# Can also be run by hand from the admin account:
#   sudo -u <deploy-user> -H ~<deploy-user>/agoralo-ci/remote-deploy.sh
#
# Steps: fast-forward pull of `main` -> composer install (only if lock changed)
#        -> DB migrations (core + modules) -> cache flush -> local smoke test.
# Then the same steps for every additional instance listed in $INSTANCES_FILE
# (one per organisation, same code version as the primary install).
# Stops on the first error. Never resets, stashes or deletes anything.
#
# $INSTANCES_FILE is server-local and root-owned (instance names stay out of this
# public repo). One instance per line, whitespace-separated:
#   <app dir under /var/www>  <php user>  <public host name>
# e.g.  /var/www/example-org  exampleorg  example-org.agoralo.com
# Each php user needs its own narrow sudoers rule, like www-data has:
#   <deploy-user> ALL=(<php user>) NOPASSWD: <php> <app dir>/protected/yii *

set -Eeuo pipefail

APP=/var/www/agoralo
BRANCH=main
PHP=$(command -v php)                  # same path the sudoers rule was written with
YII="$APP/protected/yii"
INSTANCES_FILE=/etc/agoralo/instances
LOG_DIR="$HOME/agoralo-ci/logs"
mkdir -p "$LOG_DIR"
LOG="$LOG_DIR/deploy-$(date +%Y%m%d-%H%M%S).log"
exec > >(tee -a "$LOG") 2>&1

log() { printf '[%s] %s\n' "$(date '+%F %T')" "$*"; }
trap 'log "FAILED (line $LINENO): $BASH_COMMAND — nothing was rolled back automatically. Log: $LOG"; exit 1' ERR

# Optional expected commit from GitHub Actions (validated, never executed).
WANT_SHA="${SSH_ORIGINAL_COMMAND:-${1:-}}"
if [[ -n "$WANT_SHA" && ! "$WANT_SHA" =~ ^[0-9a-f]{40}$ ]]; then
  log "Rejected argument (not a commit SHA): '$WANT_SHA'"; exit 2
fi

yii() { sudo -n -u www-data "$PHP" "$YII" "$@"; }

cd "$APP"
log "Deploy start on $(hostname) — branch $BRANCH ${WANT_SHA:+expecting ${WANT_SHA:0:10}}"

# ---- preflight ------------------------------------------------------------
[[ -w "$APP/.git" ]] || { log "User $(id -un) cannot write $APP/.git — run deploy/server-setup-ci.sh"; exit 1; }
yii help >/dev/null 2>&1 || { log "Passwordless 'sudo -u www-data php yii' not configured — run deploy/server-setup-ci.sh"; exit 1; }
if ! git diff --quiet || ! git diff --cached --quiet; then
  log "Tracked files were modified directly on the server. Aborting so nothing is lost:"
  git status --short
  exit 1
fi

# ---- code -----------------------------------------------------------------
PREV=$(git rev-parse HEAD)
git fetch --quiet origin "$BRANCH"
if [[ "$(git rev-parse --abbrev-ref HEAD)" != "$BRANCH" ]]; then
  log "Switching working copy to branch $BRANCH"
  git checkout --quiet "$BRANCH" 2>/dev/null || git checkout --quiet -b "$BRANCH" "origin/$BRANCH"
fi
git merge --ff-only --quiet "origin/$BRANCH"
NEW=$(git rev-parse HEAD)
log "Code: ${PREV:0:10} -> ${NEW:0:10}  ($(git log -1 --format=%s))"

if [[ -n "$WANT_SHA" ]] && ! git merge-base --is-ancestor "$WANT_SHA" HEAD; then
  log "Expected commit ${WANT_SHA:0:10} is not contained in HEAD — aborting."; exit 1
fi

# ---- dependencies -----------------------------------------------------------
if [[ ! -f protected/vendor/autoload.php ]] || ! git diff --quiet "$PREV" "$NEW" -- composer.json composer.lock; then
  log "composer install (lock changed or vendor missing)"
  composer install --no-dev --optimize-autoloader --no-interaction --no-progress
else
  log "composer: no dependency changes"
fi

# ---- database + caches -------------------------------------------------------
log "Running migrations (core + modules)"
yii migrate/up --includeModuleMigrations=1 --interactive=0

log "Flushing caches"
yii cache/flush-all --interactive=0

# ---- smoke test -------------------------------------------------------------
code=$(curl -s -o /dev/null -w '%{http_code}' --resolve agoralo.com:443:127.0.0.1 https://agoralo.com/ || true)
log "Local HTTPS check: $code"
[[ "$code" == "200" || "$code" == "302" ]] || { log "Unexpected HTTP status $code — check /var/log/nginx/error.log"; exit 1; }

log "Primary install OK — now at ${NEW:0:10}"

# ---- additional instances ---------------------------------------------------
# Same code version ($NEW) and the same steps as above, one instance at a time.
deploy_instance() {
  local dir="$1" user="$2" host="$3" prev code
  iyii() { sudo -n -u "$user" "$PHP" "$dir/protected/yii" "$@"; }

  log "Instance $host ($dir, php user $user)"
  [[ -w "$dir/.git" ]] || { log "User $(id -un) cannot write $dir/.git"; return 1; }
  iyii help >/dev/null 2>&1 || { log "Passwordless 'sudo -u $user php yii' not configured for $dir"; return 1; }

  cd "$dir"
  if ! git diff --quiet || ! git diff --cached --quiet; then
    log "Tracked files were modified directly on the server in $dir. Aborting so nothing is lost:"
    git status --short
    return 1
  fi
  prev=$(git rev-parse HEAD)
  git fetch --quiet origin "$BRANCH"
  [[ "$(git rev-parse --abbrev-ref HEAD)" == "$BRANCH" ]] || { log "$dir is not on branch $BRANCH"; return 1; }
  git merge --ff-only --quiet "$NEW"
  log "  code: ${prev:0:10} -> $(git rev-parse --short=10 HEAD)"

  if [[ ! -f protected/vendor/autoload.php ]] || ! git diff --quiet "$prev" "$NEW" -- composer.json composer.lock; then
    log "  composer install (lock changed or vendor missing)"
    composer install --no-dev --optimize-autoloader --no-interaction --no-progress
  fi

  iyii migrate/up --includeModuleMigrations=1 --interactive=0
  iyii cache/flush-all --interactive=0

  code=$(curl -s -o /dev/null -w '%{http_code}' --resolve "$host:443:127.0.0.1" "https://$host/" || true)
  log "  local HTTPS check: $code"
  [[ "$code" == "200" || "$code" == "302" ]] || { log "  unexpected HTTP status $code for $host"; return 1; }
  cd "$APP"
}

if [[ -f "$INSTANCES_FILE" ]]; then
  while read -r dir user host _ <&3; do
    [[ -z "$dir" || "$dir" == \#* ]] && continue
    if [[ ! "$dir" =~ ^/var/www/[a-z0-9][a-z0-9-]*$ || ! "$user" =~ ^[a-z_][a-z0-9_-]*$ || ! "$host" =~ ^[a-z0-9.-]+$ ]]; then
      log "Malformed line in $INSTANCES_FILE: '$dir $user $host' — fix the file and redeploy"; exit 1
    fi
    [[ "$dir" == "$APP" ]] && continue
    deploy_instance "$dir" "$user" "$host"
  done 3< "$INSTANCES_FILE"
fi

log "Deploy OK — now at ${NEW:0:10}"
