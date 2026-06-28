# STACK.md — prestashop9-starter

Project-specific technical orientation. **Read this first** when starting work.
For transversal rules and conventions see [`AGENTS.md`](../AGENTS.md); for
architectural decisions see [`DECISIONS.md`](../DECISIONS.md) (source of truth).

---

## Stack (verified against PS core tag 9.1.4, commit 4f76530)

| Layer | Choice |
|-------|--------|
| Platform | PrestaShop **9.1.4** (Docker image pinned `9.1.3-8.3`, ADR-004) |
| PHP | **8.3** |
| Admin framework | Symfony **6.4 LTS** |
| Module CQRS | Symfony **Messenger** (not Tactician), `autoconfigure` (ADR-007) |
| Theme parent | **hummingbird** 2.1.0 (ADR-001), `use_parent_assets: false` (ADR-002) |
| Theme assets | Webpack 5 + esbuild-loader (TS) + SCSS `@layer` |
| Templating | Smarty (`.tpl`) front, Twig (admin) |
| Translations | New XLF system, `es-ES`, keys `Modules.Acmemodule.*` |
| Deploy | SFTP whitelist (`themes/`, `modules/` only) |

---

## Repository layout

```
themes/acmetheme/        Child theme
  _dev/scss|ts/          SOURCES — versioned in git, EXCLUDED from SFTP deploy
  assets/css|js/         COMPILED — committed to git (ThemeValidator needs them)
  config/theme.yml       Theme manifest (parent: hummingbird)
modules/acmemodule/      Custom module (PSR-4 Acme\Module\ → src/)
  src/                   Module source
  config/services.yml    Symfony DI (autowire + autoconfigure)
  tests/Unit/            PHPUnit pure-domain tests (no PS core)
  tests/phpstan/         PHPStan config (runs inside container)
  translations/es-ES/    XLF translation catalogs
deploy/deploy.sh         SFTP deploy (composer install --no-dev + whitelist upload)
docker-compose.yml       Local env: prestashop + mariadb + adminer + mailpit
Makefile                 Task entrypoints (see below)
docs/                    STACK.md, glossary.md, conventions/
DECISIONS.md             ADRs — source of truth
AGENTS.md                Transversal rules / operating contract
.env.example             Env template (placeholders); copy to .env (git-ignored)
```

**Versioned vs deployed:**
- `_dev/` sources → in git, NOT deployed.
- `assets/` compiled → in git AND deployed.
- `.env` → never committed. `.env.example` → committed (canonical ref, ADR-004).
- `vendor/`, `node_modules/` → never committed.

---

## Requirements
- Docker + Docker Compose (local environment).
- Node 20+ and npm (theme asset build — runs on the HOST). Pinned via `.nvmrc`.
- PHP 8.3 + Composer live **inside Docker** (not required on the host).
- Optional: `gitleaks` for the secret-scan hook (`brew install gitleaks`).

---

## Environment setup

```bash
cp .env.example .env     # then edit: real DB_PASSWD, MYSQL_ROOT_PASSWORD, ADMIN_PASSWD
make fresh               # full reset: wipe db volume + reinstall PS from scratch
make logs                # Back Office URL prints in the install logs
make hooks               # install git hooks (secret scan on pre-commit) — once per clone
```

`.env` is git-ignored; never commit real credentials. See `.env.example` for the
full variable list (PS image tag, port, DB credentials, install flags, admin, SMTP).

---

## Commands (Makefile)

```bash
make up         # start containers (preserves db volume)
make fresh      # full reset: wipe db volume + reinstall PS
make down       # stop containers
make logs       # follow PS logs (Back Office URL prints here)
make build      # theme build on HOST: tsc --noEmit + webpack (fails on type errors)
make typecheck  # theme TS type-check only (fast)
make cs         # PHP-CS-Fixer dry-run (root vendor)
make stan       # PHPStan inside the container (needs make up)
make test       # module PHPUnit unit tests inside the container
make secrets    # scan the repo for leaked secrets (gitleaks)
make hooks      # install git hooks (core.hooksPath → scripts/hooks)
make deploy     # SFTP deploy (compiled assets + runtime files only)
```

PHP/Composer run via `docker compose exec prestashop …`. First-time module test
setup: `docker compose exec prestashop sh -c 'cd /var/www/html/modules/acmemodule && composer install'`.

---

## Build & assets
- Theme assets build on the **host** (Node 20+). `make build` runs `npm ci` →
  requires `package-lock.json` (committed).
- `tsc --noEmit` runs first — the build FAILS on type errors (esbuild does not
  type-check; `strict` mode is enforced, not decorative).
- Compiled `assets/css/theme.css` + `assets/js/theme.js` are **committed** — the
  core auto-registers them (FrontController.php:975/985); no hook needed (ADR-002).

---

## Deploy (SFTP)
- `make deploy` runs `composer install --no-dev` in the module, then uploads ONLY
  compiled/runtime files. Excluded: `_dev/`, `node_modules/`, `*.map`, build configs,
  credentials. See `deploy/deploy.sh` for the full exclusion list.
- Copy `deploy/.sftp-config.example` → `deploy/.sftp-config` (git-ignored) with credentials.

---

## Tooling quality bar
| Tool | Scope | Command | Level |
|------|-------|---------|-------|
| PHPStan | module PHP | `make stan` | level 5 (raise as logic grows) |
| PHP-CS-Fixer | module PHP | `make cs` | PrestaShop ruleset |
| tsc | theme TS | `make typecheck` | `strict: true`, enforced in build |
| PHPUnit | module domain | `make test` | pure-domain, no PS core |
| gitleaks | whole repo | `make secrets` / pre-commit hook | default ruleset + allowlist |

Deeper static analysis (Semgrep, dependency-cruiser) and CI are **deferred** — see
`AGENTS.md` §5.
