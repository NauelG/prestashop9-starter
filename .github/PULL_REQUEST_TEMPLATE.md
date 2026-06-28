<!--
  Keep it generic: this is a starter, not a real shop. No business logic, no
  vendor-specific branding — use the `acme` placeholder names.
-->

## What & why

<!-- What does this change and WHY. Link any related issue. -->

Closes #

## Scope

- [ ] **Generic** improvement (tooling / docker / deploy / conventions / theme / module scaffolding) — no business logic.
- Scope(s) touched: <!-- theme · module · docker · deploy · tooling · docs -->

## Checklist

- [ ] **Conventional Commits** — `<type>(<scope>): <desc>`, body explains WHY. No AI attribution.
- [ ] Branch is short-lived and **rebased onto `main`**; diff is **under ~400 lines** (or split into chained PRs).
- [ ] Quality gates pass locally (not enforced by CI — your responsibility):
  - [ ] `make typecheck`
  - [ ] `make cs`
  - [ ] `make stan`
  - [ ] `make test`
  - [ ] `make secrets`
- [ ] No closed ADR reopened without explicit justification (see `DECISIONS.md`).
- [ ] PrestaShop APIs verified against the **real core**, not from memory (ADR-003).
- [ ] New domain terms added to `docs/glossary.md` (if any).
- [ ] No `_dev/` sources, `vendor/` dev deps, or real `.env` committed.

## Notes for reviewers

<!-- Blast radius, anything that needs special attention, manual verification done. -->
