# Contributing

Thanks for your interest in improving the PrestaShop 9 Starter Kit.

## Ground rules

- **Conventional Commits** — `<type>(<scope>): <description>`, body explains WHY.
  Scopes: `theme`, `module`, `docker`, `deploy`, `tooling`, `docs`.
- **No AI attribution** in commit messages (no `Co-Authored-By` for agents).
- **Keep it generic** — this is a starter, not a real shop. No business logic, no
  vendor-specific branding. Use the `acme` placeholder names.
- **Trunk-based** — short-lived feature branches, rebase before integrating, PRs
  under ~400 changed lines (split larger work into chained PRs).

## Before opening a PR

Run the quality gates (they are not enforced by CI — they are your responsibility):

```bash
make typecheck   # theme TS
make cs          # PHP-CS-Fixer
make stan        # PHPStan level 5
make test        # PHPUnit
make secrets     # gitleaks
```

See [`docs/conventions/`](docs/conventions/) for testing, code-review, and theme
conventions, and [`DECISIONS.md`](DECISIONS.md) for the architectural rationale.
New domain terms need a [`docs/glossary.md`](docs/glossary.md) entry.

## Porting improvements from a downstream project

This kit is often extracted into private projects that then diverge. When a
**generic** improvement lands downstream (tooling, Docker, conventions, theme or
module scaffolding — never business logic), port it back here by hand: apply the
change, rename your vendor prefix back to `acme`, re-run the gates, and open a PR.

## License

By contributing you agree your contributions are licensed under the [MIT](LICENSE)
license.
