# Agoralo — Developer Guide

Agoralo is a modular community platform built on **HumHub** (Yii2, PHP 8.2+).
This repository is a fork of `humhub/humhub` (currently based on **1.18.3**).
Everything Agoralo-specific is layered on top of HumHub so upstream updates stay easy.

Product scope and functional design: [`DESIGN-SPEC.md`](DESIGN-SPEC.md).

## Environments

| | |
|---|---|
| Production | https://agoralo.com (Hetzner, Debian 12, IP `2.28.57.50`) |
| Stack | Nginx · PHP-FPM 8.4 · MariaDB · Composer · Let's Encrypt — no Docker |
| Web root | `/var/www/agoralo` (git working copy of branch `main`) |
| Server users | personal admin account (sudo, SSH key); a dedicated **deploy user** (name deliberately not published here — no password, no sudo, key-only) owns the code; `www-data` runs PHP |
| DB | `agoralo` / user `agoralo_user` — credentials live only on the server |
| Cron | `/etc/cron.d/agoralo-humhub` → `yii cron/run`, `yii queue/run` every minute |

## Branches

| Branch | Role |
|---|---|
| `main` | **Production.** Every push auto-deploys to agoralo.com. Never force-push. |
| `agoralo/<topic>` | Work branches for anything bigger than a small change; merge into `main` when ready. |
| `master`, `develop`, `next`, … | Upstream HumHub branches. Do not develop on them. `master` is only used to bring in HumHub releases. |

## Where changes go (in order of preference)

1. **Admin UI / database settings** — site name, logo, colors, menus, enabled modules. No code needed.
2. **Agoralo modules** — `protected/modules/agoralo-<name>/` (module id `agoralo-<name>`).
   Only directories matching `agoralo*` are tracked by git there; marketplace modules installed
   on the server stay untracked on purpose.
3. **Agoralo theme** — `themes/Agoralo/` (child theme of `HumHub`; SCSS variables + view overrides).
4. **Docs** — `docs/agoralo/`.
5. **HumHub core** (`protected/humhub/`, `static/`, root files) — only when there is no hook,
   event or override that can do it. Every core patch must be listed in
   `docs/agoralo/CORE-PATCHES.md` (file, reason, upstream issue/PR if any), because it must be
   re-checked on every HumHub upgrade.

Module conventions follow HumHub: `module.json`, `Module.php`, `config.php` (event wiring),
`Events.php` (handlers), `resources/`, `views/`, `messages/` (translations; Greek `el`).
See the upstream guide below in `CLAUDE.md` for the event system and migration rules.

## Never in git

- Secrets of any kind (DB passwords, API keys, SMTP, tokens). Server config lives in
  `protected/config/common.php` / `web.php` / `console.php` **on the server only**
  (marked `skip-worktree` there, so pulls never overwrite them).
- `.env`, `protected/runtime/`, `uploads/`, `assets/`, `protected/vendor/` (already ignored).

## Deploy pipeline

```
push to main ──► GitHub Actions "Agoralo deploy"
                   ├─ php -l on changed PHP files
                   ├─ SSH (dedicated key, forced command) ──► ~/agoralo-ci/remote-deploy.sh on server
                   │     ├─ refuse if tracked files were edited on the server
                   │     ├─ git fetch + fast-forward main (never reset/force)
                   │     ├─ composer install --no-dev   (only if composer.lock changed)
                   │     ├─ yii migrate/up --includeModuleMigrations=1
                   │     ├─ yii cache/flush-all
                   │     └─ local HTTPS check
                   └─ public check https://agoralo.com → 200
```

- Workflow: `.github/workflows/agoralo-deploy.yml`; server script: `deploy/remote-deploy.sh`.
- One-time server preparation: `deploy/server-setup-ci.sh`, run from the admin account
  (creates the deploy user, SSH AllowUsers entry, ownership, sudoers rule, CI key).
- The CI key is bound to a root-owned copy of the script. If `deploy/remote-deploy.sh` changes,
  refresh it after that deploy (from the admin account):
  `sudo install -m 0755 -o root -g root /var/www/agoralo/deploy/remote-deploy.sh ~<deploy-user>/agoralo-ci/`
- Server logs: `~<deploy-user>/agoralo-ci/logs/`; Actions logs on GitHub.
- Manual deploy: `sudo -u <deploy-user> -H ~<deploy-user>/agoralo-ci/remote-deploy.sh`.

### Additional instances (one per organisation)

Organisations get their own HumHub instance on the same server and the same code version
(own directory under `/var/www`, own database, own PHP-FPM pool user, own nginx site and cron).
After the primary install, the deploy script updates every instance listed in the
server-local, root-owned file `/etc/agoralo/instances` (one line per instance:
`<app dir> <php user> <host>`). Instance names are kept out of this public repo.

Each instance needs, once:
- a narrow sudoers rule for the deploy user, like the one for www-data:
  `<deploy-user> ALL=(<php user>) NOPASSWD: <php> <app dir>/protected/yii *`
- its writable dirs (`assets`, `uploads`, `protected/runtime`, `protected/config`,
  `protected/modules`) owned by the PHP user, group = deploy user, mode 2775;
- `protected/config/dynamic.php` with mode 640.

Organisation-specific configuration (spaces, groups, modules, settings) is described in a
setup profile per organisation, kept outside this repo.

### Rollback

`git revert <sha>` on `main` and push — the revert deploys like any change.
Database migrations are **not** reverted automatically; write a new migration if needed.

## Updating HumHub (upstream)

```bash
git remote add upstream https://github.com/humhub/humhub.git   # once
git fetch upstream --tags
git checkout -b agoralo/humhub-<version> main
git merge v<version>            # resolve conflicts; re-check docs/agoralo/CORE-PATCHES.md
# test, then merge into main
```

## Upstream GitHub workflows

The fork inherits HumHub's own workflows (`php-test`, `php-cs-fixer`, `claude-review`, `stale`,
`support`, `notify-docker-release`). They target `master/develop/next` and are not needed for
Agoralo. Disable them in GitHub → Actions → (workflow) → ⋯ → *Disable workflow*, instead of
deleting the files, so upstream merges stay clean. Keep **Agoralo deploy** enabled.

## Working rules (for humans and Claude)

- Small, reviewable commits with clear messages; one topic per commit.
- Check before push: `php -l` on changed PHP files; for modules, keep `module.json` valid JSON.
- After every deploy, verify the affected page on https://agoralo.com.
- Never modify SSH config/keys or firewall rules as part of app work; explain first.
- If something fails, stop and explain before attempting a risky fix.
