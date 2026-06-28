# Testing conventions

## Test pyramid

Three layers, sized deliberately for a small codebase without CI.

```
         ┌─────────┐
         │  e2e    │  minimal — manual only, run before deploy
         └────┬────┘
         ┌────┴──────────┐
         │ integration   │  few — PS DB + core — deferred until needed
         └──────┬────────┘
    ┌───────────┴───────────────┐
    │         unit              │  ← majority
    │  PHPUnit — pure domain    │
    │  fast, no Docker needed   │
    └───────────────────────────┘
```

### Unit layer (primary)

- **What goes here:** application services, use-case handlers (`Application/`), domain aggregates,
  domain services, value objects (`Domain/`).
- **What does NOT go here:** PrestaShop hooks, Smarty templates, SQL queries, Symfony DI wiring.
- **Bootstrap:** `modules/acmemodule/vendor/autoload.php` — zero PrestaShop core dependency.
- **Config:** `modules/acmemodule/phpunit.xml.dist`
- **Location:** `modules/acmemodule/tests/Unit/`
- **Run:** `make test` (inside the container; requires `composer install` in the module first)

### Integration layer (deferred)

Touch the real PrestaShop database and/or core classes. Not configured yet. Add a
`tests/Integration/` suite and a separate `phpunit.integration.xml.dist` when a use-case genuinely
requires verifying persistence behavior that cannot be faked cheaply. Run integration tests inside
Docker (`make up` first).

### End-to-end layer (minimal, manual)

Browser-level verification via the PrestaShop storefront and Back Office. Run manually before any
deploy. No automated runner at this stage.

---

## Red-first discipline

Write the failing test FIRST. Confirm it is red. Implement the minimum code to turn it green.
Then refactor. Skipping this order risks writing tests that pass vacuously from the start — the
single most dangerous quality failure in a test suite.

**Sequence:**
1. Write the test → `make test` shows **red**.
2. Write the minimum implementation → `make test` goes **green**.
3. Refactor → `make test` stays **green**.

---

## Object Mother pattern

An Object Mother is a factory class that returns fully constructed domain objects with safe
defaults. Tests override only the properties relevant to the scenario under test — nothing more.

```php
<?php

declare(strict_types=1);

namespace Acme\Module\Tests\Unit\Shared\Mother;

use Acme\Module\Domain\Order\Order;
use Acme\Module\Domain\Order\OrderId;
use Acme\Module\Domain\Customer\CustomerId;

final class OrderMother
{
    public static function pending(array $overrides = []): Order
    {
        return Order::create(
            id: $overrides['id'] ?? OrderId::generate(),
            customerId: $overrides['customerId'] ?? CustomerId::fromInt(42),
            items: $overrides['items'] ?? [ProductItemMother::default()],
        );
    }

    public static function confirmed(array $overrides = []): Order
    {
        $order = self::pending($overrides);
        $order->confirm();

        return $order;
    }
}
```

**Rules:**
- Mothers live in `tests/Unit/Shared/Mother/`.
- One Mother per aggregate root or value object.
- Named constructors reflect business states: `pending()`, `confirmed()`, `cancelled()`.
- Overrides via `array $overrides` — never per-property constructor parameters.

---

## Fake repository pattern

A fake repository implements the domain repository interface in memory. Tests are fast,
deterministic, and fully decoupled from the database or any infrastructure adapter.

```php
<?php

declare(strict_types=1);

namespace Acme\Module\Tests\Unit\Shared\Fake;

use Acme\Module\Domain\Order\Order;
use Acme\Module\Domain\Order\OrderId;
use Acme\Module\Domain\Order\OrderRepositoryInterface;
use PHPUnit\Framework\Assert;

final class FakeOrderRepository implements OrderRepositoryInterface
{
    /** @var array<string, Order> */
    private array $store = [];

    public function save(Order $order): void
    {
        $this->store[$order->id()->value()] = $order;
    }

    public function findById(OrderId $id): ?Order
    {
        return $this->store[$id->value()] ?? null;
    }

    // --- assertion helpers: test behavior, not SQL ---

    public function shouldHaveSaved(OrderId $id): void
    {
        Assert::assertArrayHasKey(
            $id->value(),
            $this->store,
            sprintf('Expected order "%s" to have been saved.', $id->value()),
        );
    }

    public function shouldHaveSavedCount(int $expected): void
    {
        Assert::assertCount(
            $expected,
            $this->store,
            sprintf('Expected exactly %d order(s) to be saved.', $expected),
        );
    }
}
```

**Rules:**
- Fakes live in `tests/Unit/Shared/Fake/`.
- Implement the real domain interface (`OrderRepositoryInterface`) — not a PHPUnit mock.
- Expose `shouldHave*()` assertion methods using `PHPUnit\Framework\Assert` directly.
- Test BEHAVIOR (was the aggregate saved? did the state transition happen?) — not SQL or call order.

---

## Mutation testing

Line coverage tells you which lines ran. Mutation testing tells you whether your tests would
actually catch a defect. A suite with 80% mutation score is more trustworthy than one with 100%
line coverage that passes vacuously.

### Spot-check (manual — REQUIRED at verify)

Before approving any non-trivial change, perform at least one manual mutation:

1. Pick a meaningful conditional in new or modified application code.
2. Flip it: `>` → `>=`, `&&` → `||`, or change a return value to `null` or an incorrect constant.
3. Run `make test`. The suite MUST go **red**. If it stays green, the test does not bite.
4. Revert the mutation and document the finding in the PR description.

### Full mutation run (deferred — tool: Infection)

When the unit suite is large enough, run [Infection](https://infection.github.io/) to generate a
mutation score report:

```bash
# Inside the container
./vendor/bin/infection --min-msi=60 --min-covered-msi=70
```

Infection is the prescribed mutation testing tool for PHP in this project. Stryker is
JavaScript-only and does not apply here.

### Priority rule

REQUIRE: tests that die on a spot-check mutation before merging new application logic.

REJECT: PRs defended only by "it has high line coverage." Mutation score is the better proxy for
test quality.

---

## Anti-patterns

- **Do not mock everything.** Use fakes for infrastructure (repositories, mailers, event buses).
  Only reach for a PHPUnit mock when the real collaborator has heavy side effects you cannot fake
  cheaply.
- **Do not assert call order or private state.** Test observable behavior: domain events emitted,
  return values, state changes accessible via the public API. Private methods are an implementation
  detail and are subject to change without notice.
- **Do not chase 100% line coverage.** Coverage is a byproduct of good tests, not a goal. The
  target is confident behavior verification; mutation score is the better signal.
- **Do not write tests after the feature.** Red-first is discipline, not ceremony. After-the-fact
  tests optimize for coverage reporting, not defect detection.
