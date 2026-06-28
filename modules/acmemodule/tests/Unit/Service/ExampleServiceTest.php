<?php

/**
 * This file is part of prestashop9-starter, MIT licensed.
 * See the LICENSE file for the full license text.
 */

declare(strict_types=1);

namespace Acme\Module\Tests\Unit\Service;

use Acme\Module\Service\ExampleService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Reference unit test: proves the pure-domain test harness works without the
 * PrestaShop core. Replace with real business-logic tests as the module grows.
 */
#[CoversClass(ExampleService::class)]
final class ExampleServiceTest extends TestCase
{
    public function testGreetUsesDefaultNameWhenNoneGiven(): void
    {
        $service = new ExampleService();

        self::assertSame('Hello from acmemodule!', $service->greet());
    }

    public function testGreetUsesProvidedName(): void
    {
        $service = new ExampleService();

        self::assertSame('Hello from Nauel!', $service->greet('Nauel'));
    }
}
