# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
Releases are cut as immutable `vX.Y.Z` tags (see `AGENTS.md` §3); until the first
tag is published, all changes live under **Unreleased**.

## [Unreleased]

## [1.0.0] - 2026-06-28

First public release — extracted, MIT-licensed, verified end-to-end (theme
build + `make test` + `make stan` green).

### Added

- **Docker dev environment** — PrestaShop + MariaDB + Adminer + Mailpit, with
  Composer baked into the image (ADR-008).
- **`acmetheme`** — child theme of hummingbird: Webpack 5 + TypeScript (`strict`,
  enforced) + SCSS `@layer`, `use_parent_assets: false` for max PageSpeed.
- **`acmemodule`** — PSR-4 custom module with Symfony DI and a CQRS handler
  autoconfigure scaffold (ADR-007), XLF translations.
- **Quality tooling** — PHPStan (level 5), PHP-CS-Fixer (PrestaShop ruleset),
  theme type-check, PHPUnit pure-domain tests, gitleaks secret scanning.
- **Hardened SFTP deploy** — dry-run preview, `--delete` guards.
- **Documentation** — `AGENTS.md`, `DECISIONS.md` (ADRs), `docs/conventions/`
  (testing, code-review, theme), `docs/RENAME.md`, `docs/glossary.md`.
- **Community health files** — Code of Conduct (Contributor Covenant 2.1),
  security policy (GitHub private vulnerability reporting), issue templates
  (bug + feature) and a pull request template.
- **README status badges** and this changelog.

### Changed

- Translated all inline comments and ADR prose to English, per the
  English-artifacts convention (`AGENTS.md` golden rule #3).

[Unreleased]: https://github.com/NauelG/prestashop9-starter/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/NauelG/prestashop9-starter/releases/tag/v1.0.0
