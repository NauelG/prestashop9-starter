<?php

/**
 * This file is part of prestashop9-starter, MIT licensed.
 * See the LICENSE file for the full license text.
 */

/**
 * PHP CS Fixer configuration for prestashop9-starter.
 *
 * Uses the PrestaShop coding standards ruleset.
 * Run via: make cs
 */

if (!class_exists('PrestaShop\CodingStandards\CsFixer\Rules')) {
    // Provide a minimal fallback if tooling is not yet installed.
    return (new PhpCsFixer\Config())
        ->setRiskyAllowed(true)
        ->setRules([
            '@PSR12' => true,
        ]);
}

$finder = PhpCsFixer\Finder::create()
    ->in([
        __DIR__ . '/modules/acmemodule/src',
    ])
    ->append([
        __DIR__ . '/modules/acmemodule/acmemodule.php',
    ])
    ->exclude([
        'vendor',
        'node_modules',
        'assets',
    ]);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules(PrestaShop\CodingStandards\CsFixer\Rules::getDefaultRules())
    ->setFinder($finder);
