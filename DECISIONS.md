# Architecture Decisions (ADR)

> **This document takes PRECEDENCE over the initial brief.**
> The brief was written for PrestaShop 8.x. After verifying against the actual
> **PrestaShop 9.1.4** core (cloned and inspected, not from memory), several
> assumptions changed. In case of any conflict, what is written here prevails.

Verified against: `PrestaShop/PrestaShop` tag `9.1.4` (commit `4f76530`),
`PrestaShop/hummingbird` `2.1.0`, `PrestaShop/classic-theme` `3.1.2`.

Scaffold: `chore: scaffold acme ecosystem (docker dev + acmetheme + acmemodule + tooling)` (2026-06-07).

## Decision summary

| # | Topic | Initial brief (PS8) | Final decision (PS9.1.4) | Evidence |
|---|-------|---------------------|--------------------------|----------|
| 1 | Target version | PS 8.x / PHP 8.1 | **PS 9.1.4 / PHP 8.3** | `src/Core/Version.php`, `composer.json: "php": ">=8.1"` |
| 2 | Admin framework | Symfony 4.4 | **Symfony 6.4 LTS** | `composer.json: symfony/* ~6.4.0` |
| 3 | `ps_versions_compliancy` | 8.0.0–8.99.99 | **min `9.0.0`, max `_PS_VERSION_`** | pattern in native modules; `Module.php:297` (no padding since v8) |
| 4 | Parent theme | child of `classic` | **child of `hummingbird`** | see ADR-001 |
| 5 | Asset strategy | (undefined) | **`use_parent_assets: false`** | see ADR-002 |
| 6 | Asset toolchain | webpack + JS/TS | **Webpack 5 + esbuild-loader (TS) + SCSS `@layer`** | mirrors `hummingbird` (same stack) |
| 7 | Module namespace | `AcmeModule\` | **`Acme\Module\` → `src/`** | core's `Vendor\Module\Name\` pattern |
| 8 | Translations | "es file" | **New XLF system `es-ES`** (`Modules.Acmemodule.*`) | `xlftranslatedmodule`, `isUsingNewTranslationSystem()` |
| 9 | Names | acmetheme / acmemodule | **confirmed** (class `Acmemodule`, prefix `acme`) | — |
| 10 | Deploy | SFTP whitelist | **only `themes/` and `modules/`; sources and credentials are NOT uploaded** | — |
| 11 | Docker tag | (undefined) | **`9.1.3-8.3` pin + `PS_IMAGE_TAG` to migrate** | ADR-004 |
| 12 | PHPStan runner | (undefined) | **`docker exec` inside the PS container** | ADR-005 |
| 13 | `PS_FOLDER_ADMIN` | (undefined) | **default `admin` (no customization)** | ADR-006 |
| 14 | Module CQRS integration | (undefined) | **`autoconfigure` + `#[AsCommandHandler]`, WITHOUT bundle** | ADR-007 |
| 15 | Composer in dev environment | (undefined) | **Baked into the image via Dockerfile (`COPY --from=composer:2`)** | ADR-008 |

---

## ADR-001 — Child theme of `hummingbird`, not `classic`

**Context.** When the project prioritizes **accessibility** and **PageSpeed**, and a custom
design is implemented on top of the base theme.

**Decision.** The acmetheme theme is a child of **`hummingbird`** (factory default in
PS 9.1.4: `Theme.php:27 const DEFAULT_THEME = 'hummingbird'`, `.env: PS_FF_DEFAULT_THEME=hummingbird`).

**Rationale (measured in both theme codebases):**

| Axis | hummingbird 2.1.0 | classic 3.1.2 |
|------|-------------------|---------------|
| jQuery | 0 (prohibited by design) | 17 JS files, render-blocking global load |
| Bootstrap | 5.3.3 stable | 4.0.0-**alpha.5** (2016) + Tether |
| TypeScript | yes, native | no |
| ARIA attributes | 267 | 60 |
| `role=` | 249 | 56 |
| Skip links | yes | no |
| `aria-live` | 8 | 0 |
| Landmarks | correct `<header>/<main>/<footer>` | `<header>`/`<footer>` nested inside `<main>` (incorrect) |
| CSS `@layer` | 9 layers | no |
| IE11 polyfills | none | flexibility + Tether (dead weight) |

For a11y + performance, classic is disqualified. Code data from both themes supports
choosing hummingbird when a11y/PageSpeed are the priority.

---

## ADR-002 — `use_parent_assets: false`

**Decision.** The child does **not inherit** the parent's compiled CSS/JS.

**Rationale.** Loads only its own CSS/TS → minimal footprint → better PageSpeed.
Consistent with a pixel-perfect design already closed (styled from scratch anyway).
What IS inherited for free: hummingbird's **accessible markup** in all plumbing
templates that are not overridden (errors, sitemap, etc.).

**Registration mechanism — RESOLVED (scaffold 2026-06-07).** The core auto-registers
`assets/css/theme.css` and `assets/js/theme.js` for the active child. Evidence:

- `FrontController.php:975` → `registerStylesheet('theme-main', '/assets/css/theme.css', ...)`
- `FrontController.php:985` → `registerJavascript('theme-main', '/assets/js/theme.js', ...)`
- Both calls are **unconditional** (not gated by `use_parent_assets`).
- `AbstractAssetManager.php:37` iterates dirs `[child, parent, base]` and returns the
  **first one that exists on disk** → the child always wins if it has the file.
- `use_parent_assets` only appears in `FrontController.php:1533` to change template URL
  variables (`$css_url`, `{$child_*_url}`). It does not affect `setMedia`.
- **Conclusion:** it is sufficient for `assets/css/theme.css` and `assets/js/theme.js`
  to exist in the child (produced by webpack). **No hook is needed** in acmemodule.

---

## ADR-004 — Docker image tag: `9.1.3-8.3` (explicit pin)

**Decision.** `PS_IMAGE_TAG=prestashop/prestashop:9.1.3-8.3` as the default value in `.env.example`.

**Rationale.** `9.1.4-8.3` was not published on Docker Hub at the time of the scaffold
(2026-06-07, the release was 2 days old). Pinned explicitly for reproducibility. Migration
path: change `PS_IMAGE_TAG` in `.env` and run `make fresh` when the tag is available.
Floating alternative considered: `9.1-8.3` (rejected: less reproducible).

---

## ADR-005 — PHPStan via `docker exec` (ephemeral core)

**Decision.** `make stan` runs PHPStan **inside** the prestashop container.

**Rationale.** The PS core is ephemeral (there is no named volume for `/var/www/html`),
so `_PS_ROOT_DIR_` does not exist on the host. `docker exec` reuses the already-running
core. The module bind-mount is already mounted. The `php-dev-tools` bootstrap (in
`modules/acmemodule/vendor/`) defines PS constants and loads the autoloader via
`_PS_ROOT_DIR_=/var/www/html`. Rejected alternatives: (b) named volume for the core →
heavy setup and stale data; (c) core as a dev dep → ~500 MB duplicated.

---

## ADR-006 — `PS_FOLDER_ADMIN`: use the default `admin`

**Decision.** Do not set `PS_FOLDER_ADMIN` in `.env`. The official image uses `admin`
as the default folder.

**Rationale.** Customizing `PS_FOLDER_ADMIN` had bugs in PS 9.0.x (issue #40348). The
Back Office URL is printed by the container in the install log (`make logs`). With no
customization needed, the default is used.

---

## ADR-007 — Module CQRS: `autoconfigure`, without Symfony bundle

**Context.** For `acmemodule` to use the PS9 CQRS pattern (dispatching commands/queries
and registering their handlers), the question of whether the module must be declared as a
Symfony bundle was evaluated. Initial hypothesis (discarded): "a bundle is needed".
**False**, verified against the core.

**Decision.** The module registers its handlers with `#[AsCommandHandler]` / `#[AsQueryHandler]`
+ `autoconfigure: true` in `config/services.yml`. It is **not** declared as a bundle and
tags are not registered manually.

**Rationale (evidence in PS 9.1.4 core):**
- `LoadServicesFromModulesPass` loads `modules/<m>/config/services.yml` at
  `TYPE_BEFORE_OPTIMIZATION` priority **200** (honors `autowire`/`autoconfigure`).
- `CommandAndQueryRegisterPass` registers the `#[AsCommandHandler]` callback; Symfony's
  `AttributeAutoconfigurationPass` applies it at priority **100** — AFTER the module
  services are already in the container. That is why auto-registration works.
- PS9 uses **Symfony Messenger** (not Tactician; the devdocs are outdated). The final tag
  is `messenger.message_handler`.
- `PrestaShopBundle::registerBundles()` does not include modules: there is no bundle
  mechanism for modules, and it is not needed.
- Bus: inject `PrestaShop\PrestaShop\Core\CommandBus\CommandBusInterface` (autowire) or the
  public alias `@prestashop.core.command_bus` / `@prestashop.core.query_bus` (same service;
  **`QueryBusInterface` does NOT exist**).

**Real gotchas (not bundle-related):**
1. The module must be **installed** in the DB (`prestashop.installed_modules`); having the
   file is not enough.
2. **PSR-4 autoload**: the docker bind-mount does not run `composer dump-autoload`; generate
   the module's `vendor/` or register the autoloader (there is already a conditional
   `require vendor/autoload.php`).
3. **Clear the cache** after modifying `services.yml`.
4. The handler must have **exactly 1 typed parameter** (inferred by `guessHandledClasses`).

Memory reference: `acme/ps9-module-cqrs-container`.

---

## ADR-008 — Composer baked into the Docker image (not at runtime)

**Context.** The official `prestashop/prestashop` image does NOT include Composer. The
module tooling requires it: `composer install` (deps), `make stan` (PHPStan via
php-dev-tools), `make test` (PHPUnit). In a fresh environment those flows failed —
detected on the first end-to-end run (2026-06-27), never run since the scaffold.

**Decision.** The `prestashop` service is built from `docker/prestashop.Dockerfile`,
which extends the official image and copies Composer from the official `composer:2` image
(`COPY --from=composer:2`). `PS_IMAGE_TAG` is passed as a build arg, preserving the
version migration path (ADR-004).

**Rationale.**
- Deterministic and without runtime downloads (vs. installing `composer.phar` on every
  startup, which is lost due to the ephemeral core — ADR-005).
- `COPY --from=composer:2` is the standard practice for injecting Composer.
- Preserves ADR-004: changing `PS_IMAGE_TAG` in `.env` + rebuild migrates the base version.

**Tooling resolved in the same end-to-end verification:**
- `phpunit/phpunit` relaxed to `^10.5 || ^11.0` (resolved to 10.5.63): `^11.5` pulled in
  `nikic/php-parser ^5.7` conflicting with `prestashop/php-dev-tools 4.3`.
- `php-dev-tools 4.3` does NOT provide the phpstan binary (only `bootstrap.php` + stubs):
  `phpstan/phpstan ^2.0` (2.2.2) was added. Version 1.12 conflicted with `composer/pcre 3.4`.
- Verified: `make test` → OK (2 tests, 2 assertions); `make stan` → No errors (level 5).

---

## ADR-003 — Verification against the core, not from memory

**Decision.** Every convention (hook signatures, `theme.yml` format, child inheritance,
`services.yml`, translations) is validated by inspecting the cloned core. Where a signature
cannot be confirmed, an **explicit TODO** is left rather than guessing.

---

## TODOs resolved in the scaffold (2026-06-07)

All open TODOs from the original document were resolved during the scaffold:

| TODO | Status | ADR |
|------|--------|-----|
| Child asset registration with `use_parent_assets:false` | **Resolved** — core auto-registers via FrontController.php:975/985 | ADR-002 |
| Docker image tag (`9.1.3-8.3` vs `9.1.4-8.3`) | **Resolved** — pin `9.1.3-8.3`, migration path documented | ADR-004 |
| PHPStan with ephemeral core | **Resolved** — docker exec strategy | ADR-005 |
| `PS_FOLDER_ADMIN` | **Resolved** — use default `admin` | ADR-006 |
