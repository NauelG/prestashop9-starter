<?php

/**
 * This file is part of prestashop9-starter, MIT licensed.
 * See the LICENSE file for the full license text.
 */

declare(strict_types=1);

namespace Acme\Module\Service;

/**
 * ExampleService — injectable placeholder.
 *
 * Registered in config/services.yml (Symfony 6.4 DI container).
 * Replace with real business logic as the module grows.
 */
class ExampleService
{
    /**
     * Returns a greeting string. Replace with actual service logic.
     */
    public function greet(string $name = 'acmemodule'): string
    {
        return sprintf('Hello from %s!', $name);
    }
}
