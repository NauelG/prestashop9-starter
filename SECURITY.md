# Security Policy

This repository is a **starter kit / template**, not a deployed application. It
ships placeholder credentials (`.env.example`), local-only Docker services, and
`acme*` scaffold code. Even so, we take security seriously — both for the kit
itself and for the projects generated from it.

## Supported versions

This is a rolling template; only the latest state of the default branch is
maintained. There are no backported security branches.

| Version            | Supported |
| ------------------ | --------- |
| `main` (latest)    | ✅        |
| Older tags / forks | ❌        |

## Reporting a vulnerability

**Do not open a public issue for security problems.**

Report privately through **GitHub Private Vulnerability Reporting**:

1. Go to the repository's **Security** tab.
2. Click **Report a vulnerability** (or use
   [this link](https://github.com/NauelG/prestashop9-starter/security/advisories/new)).
3. Fill in the advisory form.

Please include:

- The affected area (`theme`, `module`, `docker`, `deploy`, `tooling`).
- Steps to reproduce, expected vs. actual behavior, and impact.
- Any relevant logs or proof of concept.

You can expect an acknowledgement within a reasonable timeframe. Once a fix is
prepared, a patch will be published on `main` and credited to the reporter
through the advisory unless anonymity is requested.

## Scope and expectations

In scope:

- Insecure defaults in the Docker dev environment, deploy scripts, or tooling.
- Leaked secrets that bypass the `gitleaks` pre-commit hook.
- Vulnerable patterns in the `acmemodule` / `acmetheme` scaffolding that would
  propagate to generated projects.

Out of scope:

- Vulnerabilities in PrestaShop core or third-party dependencies — report those
  upstream.
- Issues that only affect the placeholder credentials in `.env.example` (they
  are intentionally non-secret).
- Anything requiring access to a private downstream shop built from this kit.

## Hardening reminders for downstream projects

When you generate a real shop from this template:

- Replace **every** placeholder credential before any non-local deployment.
- Keep `make secrets` (gitleaks) in your workflow.
- Deploy with `composer install --no-dev` (no dev dependencies in production).
- Never commit real `.env` files (see `AGENTS.md` anti-patterns).
