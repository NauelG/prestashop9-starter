# AGENTS.md — prestashop9-starter

Operating contract for AI agents (and humans) working in this repository.
**Acme Shop** e-commerce: a PrestaShop 9.1.4 custom ecosystem —
child theme `acmetheme` + custom module `acmemodule`.

**Project orientation lives in [`docs/STACK.md`](docs/STACK.md)** (stack, layout,
commands, environment) — read it first. This file holds the transversal RULES.

| Doc | Purpose |
|-----|---------|
| [`docs/STACK.md`](docs/STACK.md) | Stack, repo layout, commands, environment, tooling |
| [`DECISIONS.md`](DECISIONS.md) | ADRs — **source of truth** |
| [`docs/glossary.md`](docs/glossary.md) | Code (en) ↔ business (es) terms |
| [`docs/conventions/`](docs/conventions/) | testing · code-review · theme |

---

## 0. Golden rules (read first)

1. **`DECISIONS.md` is the source of truth.** It overrides any brief, memory, or
   assumption. Do not reopen closed ADRs (001…007) without an explicit decision.
2. **Verify against the real PrestaShop core, never from memory (ADR-003).** Hook
   signatures, `theme.yml`, child inheritance, services wiring, translations — confirm
   by inspecting the core. If a signature cannot be confirmed, leave an explicit `TODO`.
3. **Generated technical artifacts are in English** — code, comments, docs, tests,
   commit messages, UI copy. Conversational replies follow the user's language.
4. **Only `themes/` and `modules/` ship** (SFTP). Sources (`_dev/`), tooling, and
   credentials never deploy.

---

## 1. Code conventions

### PHP (module)
- `declare(strict_types=1);` in every file.
- PSR-4 namespace `Acme\Module\` → `src/`. Tests: `Acme\Module\Tests\` → `tests/`.
- Coding standard: **PrestaShop CS** (`.php-cs-fixer.dist.php`, `make cs`).
- Static analysis: **PHPStan level 5** (`make stan`, runs in the container).
- **DI**: services are `public + autowire + autoconfigure` (`config/services.yml`).
  POPOs with no logic (commands, queries, value objects, entities) are NOT services —
  `src/Domain/` and `src/Entity/` are excluded from the container.

### CQRS (ADR-007)
- Handlers: `#[AsCommandHandler]` / `#[AsQueryHandler]`. No bundle, no manual tags —
  `autoconfigure` registers them.
- Inject `CommandBusInterface` (autowire) or `@prestashop.core.command_bus`.
  **`QueryBusInterface` does NOT exist** — use the command bus interface / query bus alias.
- Each handler takes **exactly one typed parameter** (`guessHandledClasses` infers it).
- Gotchas: module must be **installed in the DB**; the docker bind-mount does NOT run
  `composer dump-autoload`; **clear cache** after touching `services.yml`.

### TypeScript & SCSS (theme)
- `strict: true` is **enforced, not decorative**: the build runs `tsc --noEmit` first
  (esbuild does NOT type-check) and fails on type errors. `make typecheck` standalone.
- SCSS uses `@layer` (mirrors hummingbird) and the modern Dart Sass API.
- Full theme rules: [`docs/conventions/theme.md`](docs/conventions/theme.md).

### Naming
- Module class `Acmemodule`, prefix `acme` for hooks/identifiers.
- Theme `acmetheme`, module `acmemodule`. Translation keys `Modules.Acmemodule.<Domain>`.
- Code identifiers are **English**; business terms map via [`docs/glossary.md`](docs/glossary.md).

---

## 2. Testing
Pure-domain PHPUnit (no PS core), pyramid, red-first, fake repositories, mutation
spot-check at verify. Full policy: [`docs/conventions/testing.md`](docs/conventions/testing.md).
Run `make test`. No JS test runner yet (added when the theme grows real logic).

---

## 3. Git & versioning (conventions only — no CI, by decision)

- **Trunk-based.** `main` is always deployable.
- **Short-lived feature branches**: `{initials}/{feature}` (e.g. `ng/subscription-box`).
  **Rebase onto `main`** before integrating. Trivial docs/config may commit to `main`.
- **Conventional Commits** `<type>(<scope>): <desc>`, body explains WHY. **No AI
  attribution / no `Co-Authored-By`.** Scopes: `theme`, `module`, `docker`, `deploy`,
  `tooling`, `docs`. One coherent unit per commit (red→green→refactor visible in log).
- **PR < 400 lines.** Larger → chained PRs. Review is **blocking** for non-trivial work.
- **SemVer + immutable tags** `vX.Y.Z` — created, never moved. Bump `theme.yml` and
  module `composer.json` on each deployable change.
- **Hotfix**: branch from the **release tag** (never `main`) → fix + reproducing test →
  PATCH tag → forward-port (cherry-pick) to `main`.
- **Deploy = manual `make deploy`** (SFTP). Environment pointers + pointer-driven
  deploy require CI → deferred (§5).

---

## 4. Code review
Mechanical checks (`make cs` / `make stan` / `make typecheck`, commit format, tests,
glossary entry, PR size) run **manually** for now — no CI/guardrail yet. Human judges
business correctness, design, tests-that-bite, ADR traceability, blast radius.
Includes an **AI-specific checklist** (plausible-but-false, hallucinated APIs, scope
creep). Full policy: [`docs/conventions/code-review.md`](docs/conventions/code-review.md).
Irreversible actions (DB schema, payments, prod deploy, deletes): agent proposes,
human approves, **never auto**.

---

## 5. Policy decisions (finalized)

| Policy | Decision |
|--------|----------|
| Git model | **Conventions only, no CI** — trunk-based, short branches, conventional commits, PR<400, SemVer + immutable tags, manual SFTP deploy (§3). |
| Branching | Trunk-based on `main` + short-lived `{initials}/{feature}` branches + rebase. |
| Testing | Pyramid + red-first + fake repos + **manual mutation spot-check** at verify. No coverage gate (no CI). Strict-TDD off. |
| PHPStan level | **5 now** → raise to 6 once the module has real logic → target 8 for the pure domain layer. |
| Code review | Blocking for non-trivial work; mechanical checks run manually; AI-specific checklist applies. |
| Versioning | SemVer; immutable `vX.Y.Z` tags. |
| Secrets | **gitleaks** pre-commit hook (`make hooks`) + on-demand `make secrets`. |
| CI/CD | **Deferred** by explicit decision (solo dev, SFTP). Revisit when team/deploy cadence grows. |
| Env pointers / preview-env / feature flags | Deferred — depend on CI. Add when pain emerges. |
| Deeper static analysis (Semgrep, dependency-cruiser) | Deferred — add when the module grows complex. |
| Guardrail (LLM gate) | Deferred — costs tokens/latency per commit; not worth it solo. |
| ADR file-per-decision split | Optional — `DECISIONS.md` single file is fine for now (treat append-only). |
| PS image migration | Migrate `PS_IMAGE_TAG` → `9.1.4-8.3` + `make fresh` when published (ADR-004). |

---

## 6. Anti-patterns (do NOT do)
- Do NOT guess PS APIs from memory — verify against the core (ADR-003).
- Do NOT declare `acmemodule` as a Symfony bundle — `autoconfigure` is enough (ADR-007).
- Do NOT add `meta`/`global_settings`/`theme_settings` to the child `theme.yml`.
- Do NOT commit `_dev/` sources to the container or upload them via SFTP.
- Do NOT create `.env` files in the repo (env writes are blocked by design;
  `.env.example` holds placeholders only).
- Do NOT skip `tsc --noEmit` — esbuild does not type-check.
- Do NOT ship `vendor/` dev dependencies (`composer install --no-dev` on deploy).
- Do NOT merge PRs over 400 lines without splitting (chained PRs).
- Do NOT auto-apply irreversible changes (DB, payments, prod, deletes) — human approves.
