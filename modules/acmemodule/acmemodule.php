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
        // parent::uninstall() ya desregistra TODOS los hooks del módulo
        // (Module.php:920-923 itera la tabla hook_module). No hace falta
        // unregisterHook explícito.
        return parent::uninstall();
    }

    /**
     * Hook: displayHeader — inject module CSS/JS and return optional <head> content.
     *
     * Usa la API moderna de PS 9 (addCSS/addJS están @deprecated 1.7):
     *   registerStylesheet/registerJavascript, firma verificada en
     *   FrontController.php:1090,1120. El $relativePath es relativo a la raíz
     *   del shop (lo resuelve el asset manager vía getFullPath), NO $this->_path.
     * Module::display($file, $template) verificado en Module.php:2358.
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
