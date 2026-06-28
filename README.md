# PrestaShop 9 Starter Kit

[![Use this template](https://img.shields.io/badge/use%20this-template-2ea44f?logo=github&logoColor=white)](https://github.com/NauelG/prestashop9-starter/generate)
[![License: MIT](https://img.shields.io/github/license/NauelG/prestashop9-starter?color=blue)](LICENSE)
[![PrestaShop 9.1.4](https://img.shields.io/badge/PrestaShop-9.1.4-df0067?logo=prestashop&logoColor=white)](https://devdocs.prestashop-project.org/)
[![PHP 8.3](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)](composer.json)
[![TypeScript strict](https://img.shields.io/badge/TypeScript-strict-3178C6?logo=typescript&logoColor=white)](themes/acmetheme)
[![PHPStan level 5](https://img.shields.io/badge/PHPStan-level%205-2a6f9e)](phpstan.neon)
[![PRs welcome](https://img.shields.io/badge/PRs-welcome-brightgreen.svg)](CONTRIBUTING.md)

A batteries-included, **MIT-licensed** starting point for PrestaShop 9.1 custom
development — and a worked reference of good practices. It ships the things a new
PrestaShop project usually has to figure out the hard way:

- 🐳 **Local Docker dev env** — PrestaShop + MariaDB + Adminer + Mailpit, with
  **Composer baked into the image** (the official PS image ships none — see ADR-008).
- 🎨 **Child theme** (`acmetheme`, child of hummingbird) — Webpack 5 + TypeScript
  (`strict`, enforced) + SCSS `@layer`, `use_parent_assets: false` for max PageSpeed.
- 🧩 **Custom module** (`acmemodule`) — PSR-4, Symfony DI, **CQRS** handler
  autoconfigure scaffold, XLF translations.
- ✅ **Quality tooling** — PHPStan (level 5), PHP-CS-Fixer (PrestaShop ruleset),
  theme type-check, **PHPUnit** pure-domain tests, **gitleaks** secret scanning.
- 📦 **Hardened SFTP deploy** — dry-run preview, `--delete` guards.
- 📚 **Conventions & decisions** — `AGENTS.md`, `DECISIONS.md` (ADRs), and
  `docs/conventions/` (testing, code-review, theme).

> The `acme*` names are placeholders. Rename them to your own vendor in minutes —
> see [`docs/RENAME.md`](docs/RENAME.md).

---

## Requirements

- Docker + Docker Compose
- Node 20+ and npm (theme asset build runs on the host; pinned via `.nvmrc`)
- PHP 8.3 + Composer run **inside Docker** (not required on the host)
- Optional: `gitleaks` for the secret-scan pre-commit hook

## Quick start

```bash
cp .env.example .env     # edit credentials; dev runs on port 8090 by default
make fresh               # full reset: wipe db volume + install PS from scratch
make logs                # the Back Office URL prints in the install logs
make hooks               # install the secret-scan pre-commit hook (once per clone)
```

Then build the theme assets (on the host):

```bash
make build               # tsc --noEmit + webpack (fails on type errors)
```

Run the quality gates:

```bash
make typecheck   # theme TS type-check
make cs          # PHP-CS-Fixer (dry-run)
make stan        # PHPStan (inside the container)
make test        # PHPUnit unit tests (inside the container)
make secrets     # gitleaks scan
```

First-time module test setup brings PHPUnit into the module's `vendor/`:

```bash
docker compose exec prestashop sh -c \
  'cd /var/www/html/modules/acmemodule && composer install'
```

## Rename to your own vendor

The kit uses `acme` / `acmetheme` / `acmemodule` / `Acme\Module\` as placeholders.
Follow [`docs/RENAME.md`](docs/RENAME.md) to rebrand everything in one pass.

## Architecture & conventions

- [`AGENTS.md`](AGENTS.md) — operating contract: rules, conventions, policies.
- [`docs/STACK.md`](docs/STACK.md) — stack, layout, commands, environment.
- [`DECISIONS.md`](DECISIONS.md) — architectural decisions (ADRs), verified against
  the PrestaShop 9.1.4 core.
- [`docs/conventions/`](docs/conventions/) — testing, code-review, theme.
- [`docs/glossary.md`](docs/glossary.md) — code ↔ business term mapping (template).

## Contributing

See [`CONTRIBUTING.md`](CONTRIBUTING.md).

## License

[MIT](LICENSE).
