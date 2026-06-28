# Code review conventions

Every non-trivial change requires a human review before merging and before deploying.

---

## Part A — Mechanical checks

Run these before requesting a human review. There is no CI yet — all checks run manually.
The reviewer must run any check the author skipped.

| Check | Command | Requirement |
|---|---|---|
| PHP coding standard | `make cs` | REQUIRE: zero violations |
| Static analysis | `make stan` (PHPStan level 5, needs `make up`) | REQUIRE: zero errors |
| TypeScript types | `make typecheck` | REQUIRE: zero errors (esbuild does not type-check) |
| Unit tests | `make test` | REQUIRE: all green |
| Commit format | — | REQUIRE: Conventional Commits, no AI attribution, correct scope |
| Glossary | `docs/glossary.md` | REQUIRE: entry for every new domain term introduced |
| PR size | — | PREFER: < 400 changed lines. Split into chained PRs if larger |

> **These gates are enforced by convention, not by a guardrail.** CI is deferred by explicit
> decision. Running them is the author's and reviewer's shared responsibility.

---

## Part B — Human judgment

These cannot be automated. Every review must address them.

**Business correctness.** Does the implementation match the business requirement? Read the ticket
or stated intent, trace the data flow end to end, and verify the output — not just that the code
looks syntactically right.

**Right layer.** Is the code in the correct architectural layer? Application services belong in
`Application/`. Domain logic belongs in `Domain/`. Infrastructure adapters (Doctrine, PS hooks,
external APIs) belong in `Infrastructure/`. A use-case handler must not know about SQL.

**Tests that bite.** Perform a spot-check mutation before approving (see
`docs/conventions/testing.md`). If a test passes with a flipped conditional, that test is not
actually testing anything and must be fixed before the PR merges.

**Decision tracing.** Does the change rely on a convention from an ADR? Verify it is consistent
with `DECISIONS.md`. If it appears to contradict a closed ADR (ADR-001 through ADR-007), raise it
explicitly — do not silently work around it.

**Blast radius and reversibility.** Is the change easy to roll back? Irreversible or
high-blast-radius actions require HITL sign-off (see below) before proceeding.

---

## AI-assisted code checklist

This project is AI-assisted. AI agents produce plausible-looking code that can be subtly wrong in
ways that pass all linters and tests. Apply these checks to any diff where an agent wrote
significant logic.

1. **Plausible-but-false code.** Read the INTENT of the case, not just the appearance of the code.
   A handler that dispatches a `CreateOrderCommand` may silently drop the customer ID — it looks
   correct, it runs without an error, but the business rule is violated. Trace the data flow from
   input to output explicitly.

2. **Tests that always pass.** AI-written tests frequently assert the wrong thing or pass
   vacuously. Run the spot-check mutation (flip an operator, confirm a test dies). Do not approve
   a test suite you have not tried to break.

3. **Hallucinated APIs.** Demand `file:line` evidence or a passing test for any PrestaShop or
   Symfony API the agent claims to use. This is the single most common failure mode in this project
   (ADR-003: verify against the PS core, never from memory). An agent citing a hook signature or a
   bus interface that does not exist in PS 9.1.4 must be caught here before it reaches production.

4. **Over-engineering.** Complexity must be earned by a real, current requirement. Ask: "Is this
   abstraction justified by the code that exists today, or does it require imagining future
   features?" If the latter: REJECT it. YAGNI applies.

5. **Scope creep.** Does the diff touch files the task did not request? A PR for a new command
   handler should not also refactor translation catalogs. Flag any unrequested changes and require
   them to be extracted to a separate PR or dropped.

6. **Copy-paste vs shared import.** If identical logic appears more than once, it must be a shared
   function, service, or trait — not a duplicate. AI agents default to duplication because it is
   locally correct; reviewers must catch it globally.

---

## HITL (Human-in-the-Loop) dense zones

These actions are irreversible or carry high blast radius. An agent MUST propose; a human MUST
read, understand, and explicitly approve. Auto-approval is never acceptable here.

| Zone | Examples |
|---|---|
| DB schema changes | `install()` / `upgrade()` hooks adding or dropping tables or columns |
| Payment flows | Any code touching order totals, payment module callbacks, invoice generation |
| Production deploy | `make deploy` — always manual, always after human review of the built assets |
| Hard deletes | Removing records without a soft-delete or an off-site backup step |
| Credential changes | SFTP config, API keys, `.env` values in any environment |

---

## Review size and blocking policy

- PREFER PRs under 400 lines of changed production code. Smaller diffs receive deeper, faster review.
  If a change exceeds 400 lines, split it into chained PRs (see git conventions).
- REQUIRE blocking review (human approval before merge) for: new domain logic, DB schema changes,
  changes to the deploy pipeline, and any change touching payment or pricing flows.
- OPTIONAL review for: trivial documentation fixes, comment-only changes, and config key renames
  with no logic change — author discretion.
