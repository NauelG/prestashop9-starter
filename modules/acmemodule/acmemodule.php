<?php

/**
 * This file is part of prestashop9-starter, MIT licensed.
 * See the LICENSE file for the full license text.
 */

/**
 * acmemodule — Custom module for Acme Shop
 * Verified against PrestaShop 9.1.4 core.
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

// Load PSR-4 autoloader when not already loaded by the framework.
$autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoload)) {
    require_once $autoload;
}

class Acmemodule extends Module
{
    public function __construct()
    {
        $this->name          = 'acmemodule';
        $this->tab           = 'front_office_features';
        $this->version       = '1.0.0';
        $this->author        = 'Acme Shop';
        $this->need_instance = 0;
        $this->bootstrap     = true;

        $this->ps_versions_compliancy = [
            'min' => '9.0.0',
            'max' => _PS_VERSION_,
        ];

        // parent::__construct() MUST be called BEFORE setting displayName/description
        // because it initialises the translator context (Module.php:~320).
        parent::__construct();

        $this->displayName = $this->trans(
            'ACME Custom',
            [],
            'Modules.Acmemodule.Admin'
        );

        $this->description = $this->trans(
            'Custom theme and storefront enhancements for Acme Shop.',
            [],
            'Modules.Acmemodule.Admin'
        );
    }

    /**
     * @return bool
     */
    public function install(): bool
    {
        return parent::install()
            && $this->registerHook('displayHeader');
    }

    /**
     * @return bool
     */
    public function uninstall(): bool
    {
        // parent::uninstall() already unregisters ALL module hooks
        // (Module.php:920-923 iterates the hook_module table). Explicit
        // unregisterHook calls are not needed.
        return parent::uninstall();
    }

    /**
     * Hook: displayHeader — inject module CSS/JS and return optional <head> content.
     *
     * Uses the modern PS 9 API (addCSS/addJS are @deprecated since 1.7):
     *   registerStylesheet/registerJavascript, signature verified in
     *   FrontController.php:1090,1120. The $relativePath is relative to the
     *   shop root (resolved by the asset manager via getFullPath), NOT $this->_path.
     * Module::display($file, $template) verified in Module.php:2358.
     *
     * @param array<string, mixed> $params
     *
     * @return string HTML to inject into <head> (currently empty placeholder)
     */
    public function hookDisplayHeader(array $params): string
    {
        $this->context->controller->registerStylesheet(
            'module-acmemodule',
            'modules/' . $this->name . '/views/css/acmemodule.css',
            ['media' => 'all', 'priority' => 150]
        );
        $this->context->controller->registerJavascript(
            'module-acmemodule',
            'modules/' . $this->name . '/views/js/acmemodule.js',
            ['position' => 'bottom', 'priority' => 150]
        );

        // 'header.tpl' → getTemplatePath() resolves to views/templates/hook/header.tpl (Module.php:2473)
        return $this->display(__FILE__, 'header.tpl');
    }

    /**
     * Opt in to the Symfony XLF translation system (PS 9.x).
     */
    public function isUsingNewTranslationSystem(): bool
    {
        return true;
    }
}
