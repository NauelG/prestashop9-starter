# Decisiones de arquitectura (ADR)

> **Este documento tiene PRIORIDAD sobre el brief inicial.**
> El brief se redactó para PrestaShop 8.x. Tras verificar contra el core real de
> **PrestaShop 9.1.4** (clonado e inspeccionado, no de memoria), varios supuestos
> cambiaron. Ante cualquier conflicto, manda lo escrito aquí.

Verificado sobre: `PrestaShop/PrestaShop` tag `9.1.4` (commit `4f76530`),
`PrestaShop/hummingbird` `2.1.0`, `PrestaShop/classic-theme` `3.1.2`.

Scaffold: `chore: scaffold acme ecosystem (docker dev + acmetheme + acmemodule + tooling)` (2026-06-07).

## Resumen de decisiones

| # | Tema | Brief inicial (PS8) | Decisión final (PS9.1.4) | Evidencia |
|---|------|---------------------|--------------------------|-----------|
| 1 | Versión objetivo | PS 8.x / PHP 8.1 | **PS 9.1.4 / PHP 8.3** | `src/Core/Version.php`, `composer.json: "php": ">=8.1"` |
| 2 | Framework admin | Symfony 4.4 | **Symfony 6.4 LTS** | `composer.json: symfony/* ~6.4.0` |
| 3 | `ps_versions_compliancy` | 8.0.0–8.99.99 | **min `9.0.0`, max `_PS_VERSION_`** | patrón en módulos nativos; `Module.php:297` (sin padding desde v8) |
| 4 | Theme padre | child de `classic` | **child de `hummingbird`** | ver ADR-001 |
| 5 | Estrategia de assets | (sin definir) | **`use_parent_assets: false`** | ver ADR-002 |
| 6 | Toolchain de assets | webpack + JS/TS | **Webpack 5 + esbuild-loader (TS) + SCSS `@layer`** | espeja `hummingbird` (mismo stack) |
| 7 | Namespace módulo | `AcmeModule\` | **`Acme\Module\` → `src/`** | patrón `Vendor\Module\Name\` del core |
| 8 | Traducciones | "archivo es" | **Sistema nuevo XLF `es-ES`** (`Modules.Acmemodule.*`) | `xlftranslatedmodule`, `isUsingNewTranslationSystem()` |
| 9 | Nombres | acmetheme / acmemodule | **confirmados** (clase `Acmemodule`, prefijo `acme`) | — |
| 10 | Deploy | SFTP whitelist | **solo `themes/` y `modules/`; fuentes y credenciales NO se suben** | — |
| 11 | Tag docker | (sin definir) | **`9.1.3-8.3` pin + `PS_IMAGE_TAG` para migrar** | ADR-004 |
| 12 | PHPStan runner | (sin definir) | **`docker exec` dentro del contenedor PS** | ADR-005 |
| 13 | `PS_FOLDER_ADMIN` | (sin definir) | **default `admin` (sin customizar)** | ADR-006 |
| 14 | Integración CQRS del módulo | (sin definir) | **`autoconfigure` + `#[AsCommandHandler]`, SIN bundle** | ADR-007 |
| 15 | Composer en entorno dev | (sin definir) | **Horneado en la imagen vía Dockerfile (`COPY --from=composer:2`)** | ADR-008 |

---

## ADR-001 — Theme child de `hummingbird`, no de `classic`

**Contexto.** Cuando el proyecto prioriza **accesibilidad** y **PageSpeed**, y se
implementa un diseño propio sobre la base del theme.

**Decisión.** El theme `acmetheme` es child de **`hummingbird`** (default de fábrica
en PS 9.1.4: `Theme.php:27 const DEFAULT_THEME = 'hummingbird'`, `.env: PS_FF_DEFAULT_THEME=hummingbird`).

**Justificación (medido en el código de ambos themes):**

| Eje | hummingbird 2.1.0 | classic 3.1.2 |
|-----|-------------------|---------------|
| jQuery | 0 (prohibido por diseño) | 17 archivos JS, carga global render-blocking |
| Bootstrap | 5.3.3 estable | 4.0.0-**alpha.5** (2016) + Tether |
| TypeScript | sí, nativo | no |
| Atributos ARIA | 267 | 60 |
| `role=` | 249 | 56 |
| Skip links | sí | no |
| `aria-live` | 8 | 0 |
| Landmarks | `<header>/<main>/<footer>` correctos | `<header>`/`<footer>` anidados en `<main>` (incorrecto) |
| CSS `@layer` | 9 capas | no |
| Polyfills IE11 | ninguno | flexibility + Tether (peso muerto) |

Para a11y + performance, classic está descalificado. Los datos del código de ambos
themes respaldan elegir hummingbird cuando a11y/PageSpeed son prioridad.

---

## ADR-002 — `use_parent_assets: false`

**Decisión.** El child **no hereda** el CSS/JS compilado del padre.

**Justificación.** Carga únicamente el CSS/TS propio → peso mínimo → mejor PageSpeed.
Coherente con un diseño pixel-perfect ya cerrado (se estiliza desde cero igual).
Lo que SÍ se hereda gratis: el **markup accesible** de hummingbird en todos los
templates de plumbing que no se sobreescriban (errores, sitemap, etc.).

**Mecanismo de registro — RESUELTO (scaffold 2026-06-07).** El core auto-registra
`assets/css/theme.css` y `assets/js/theme.js` del child activo. Evidencia:

- `FrontController.php:975` → `registerStylesheet('theme-main', '/assets/css/theme.css', ...)`
- `FrontController.php:985` → `registerJavascript('theme-main', '/assets/js/theme.js', ...)`
- Ambas llamadas son **incondicionales** (no están gateadas por `use_parent_assets`).
- `AbstractAssetManager.php:37` itera dirs `[child, parent, base]` y devuelve el
  **primero que existe en disco** → el child gana siempre que tenga el archivo.
- `use_parent_assets` solo aparece en `FrontController.php:1533` para cambiar
  variables de URL de template (`$css_url`, `{$child_*_url}`). No afecta `setMedia`.
- **Conclusión:** basta con que existan `assets/css/theme.css` y `assets/js/theme.js`
  en el child (producidos por webpack). **No hace falta ningún hook** en acmemodule.

---

## ADR-004 — Tag de imagen Docker: `9.1.3-8.3` (pin explícito)

**Decisión.** `PS_IMAGE_TAG=prestashop/prestashop:9.1.3-8.3` como valor por defecto en `.env.example`.

**Justificación.** `9.1.4-8.3` no estaba publicado en Docker Hub al momento del scaffold (2026-06-07, la release tiene 2 días). Se pinea explícitamente para reproducibilidad. Ruta de migración: cambiar `PS_IMAGE_TAG` en `.env` y ejecutar `make fresh` cuando el tag esté disponible. Alternativa flotante considerada: `9.1-8.3` (rechazada: menos reproducible).

---

## ADR-005 — PHPStan vía `docker exec` (core efímero)

**Decisión.** `make stan` ejecuta PHPStan **dentro** del contenedor prestashop.

**Justificación.** El core de PS es efímero (no hay named volume de `/var/www/html`), por lo que `_PS_ROOT_DIR_` no existe en el host. `docker exec` reutiliza el core que ya está corriendo. El bind del módulo ya está montado. El bootstrap de `php-dev-tools` (en `modules/acmemodule/vendor/`) define constantes PS y carga el autoloader via `_PS_ROOT_DIR_=/var/www/html`. Rechazadas: (b) named volume del core → setup pesado y stale; (c) core como dep dev → ~500 MB duplicados.

---

## ADR-006 — `PS_FOLDER_ADMIN`: usar el default `admin`

**Decisión.** No setear `PS_FOLDER_ADMIN` en `.env`. La imagen oficial usa `admin` como carpeta por defecto.

**Justificación.** Personalizar `PS_FOLDER_ADMIN` tuvo bugs en PS 9.0.x (issue #40348). La URL del Back Office la imprime el contenedor en el log de instalación (`make logs`). Sin necesidad de customización, se usa el default.

---

## ADR-007 — CQRS en el módulo: `autoconfigure`, sin bundle Symfony

**Contexto.** Para que `acmemodule` use el patrón CQRS de PS9 (despachar comandos/queries
y registrar sus handlers), se evaluó si el módulo debe declararse como bundle de Symfony.
Hipótesis inicial (descartada): "hace falta un bundle". **Falso**, verificado contra el core.

**Decisión.** El módulo registra sus handlers con `#[AsCommandHandler]` / `#[AsQueryHandler]`
+ `autoconfigure: true` en `config/services.yml`. **No** se declara como bundle ni se
registran tags manualmente.

**Justificación (evidencia en el core PS 9.1.4):**
- `LoadServicesFromModulesPass` carga `modules/<m>/config/services.yml` en
  `TYPE_BEFORE_OPTIMIZATION` priority **200** (respeta `autowire`/`autoconfigure`).
- `CommandAndQueryRegisterPass` registra el callback de `#[AsCommandHandler]`; el
  `AttributeAutoconfigurationPass` de Symfony lo aplica en priority **100** — DESPUÉS de
  que los servicios del módulo ya están en el container. Por eso el auto-registro funciona.
- PS9 usa **Symfony Messenger** (no Tactician; los devdocs están desactualizados). La tag
  final es `messenger.message_handler`.
- `PrestaShopBundle::registerBundles()` no incluye módulos: no hay mecanismo de bundle para
  módulos, y no se necesita.
- Bus: inyectar `PrestaShop\PrestaShop\Core\CommandBus\CommandBusInterface` (autowire) o el
  alias público `@prestashop.core.command_bus` / `@prestashop.core.query_bus` (mismo servicio;
  **`QueryBusInterface` NO existe**).

**Gotchas reales (no de bundle):**
1. El módulo debe estar **instalado** en la BD (`prestashop.installed_modules`), no basta el archivo.
2. **PSR-4 autoload**: el bind-mount de docker no corre `composer dump-autoload`; generar el
   `vendor/` del módulo o registrar el autoloader (ya hay `require vendor/autoload.php` condicional).
3. **Limpiar cache** tras tocar `services.yml`.
4. El handler debe tener **exactamente 1 parámetro tipado** (lo infiere `guessHandledClasses`).

Referencia en memoria: `acme/ps9-module-cqrs-container`.

---

## ADR-008 — Composer horneado en la imagen Docker (no en runtime)

**Contexto.** La imagen oficial `prestashop/prestashop` NO incluye Composer. El tooling
del módulo lo requiere: `composer install` (deps), `make stan` (PHPStan vía php-dev-tools),
`make test` (PHPUnit). En un entorno fresco esos flujos fallaban — detectado en la primera
ejecución end-to-end (2026-06-27), nunca corrida desde el scaffold.

**Decisión.** El servicio `prestashop` se construye desde `docker/prestashop.Dockerfile`,
que extiende la imagen oficial y copia Composer desde la imagen oficial `composer:2`
(`COPY --from=composer:2`). `PS_IMAGE_TAG` se pasa como build arg, preservando la ruta de
migración de versión (ADR-004).

**Justificación.**
- Determinista y sin descargas en runtime (vs instalar `composer.phar` en cada arranque,
  que se pierde por el core efímero — ADR-005).
- `COPY --from=composer:2` es la práctica estándar para inyectar Composer.
- Mantiene ADR-004: cambiar `PS_IMAGE_TAG` en `.env` + rebuild migra la versión base.

**Tooling resuelto en la misma verificación end-to-end:**
- `phpunit/phpunit` aflojado a `^10.5 || ^11.0` (resolvió a 10.5.63): `^11.5` arrastraba
  `nikic/php-parser ^5.7` en conflicto con `prestashop/php-dev-tools 4.3`.
- `php-dev-tools 4.3` NO provee el binario phpstan (solo `bootstrap.php` + stubs): se agregó
  `phpstan/phpstan ^2.0` (2.2.2). La 1.12 chocaba con `composer/pcre 3.4`.
- Verificado: `make test` → OK (2 tests, 2 assertions); `make stan` → No errors (level 5).

---

## ADR-003 — Verificación contra el core, no contra memoria

**Decisión.** Toda convención (firma de hooks, formato de `theme.yml`, herencia de
child, services.yml, traducciones) se valida inspeccionando el core clonado.
Donde una firma no pueda confirmarse, se deja un **TODO explícito** en vez de adivinar.

---

## TODOs resueltos en el scaffold (2026-06-07)

Todos los TODOs abiertos del documento original fueron resueltos durante el scaffold:

| TODO | Estado | ADR |
|------|--------|-----|
| Registro de assets del child con `use_parent_assets:false` | **Resuelto** — core auto-registra via FrontController.php:975/985 | ADR-002 |
| Tag de imagen Docker (`9.1.3-8.3` vs `9.1.4-8.3`) | **Resuelto** — pin `9.1.3-8.3`, ruta de migración documentada | ADR-004 |
| PHPStan con core efímero | **Resuelto** — docker exec strategy | ADR-005 |
| `PS_FOLDER_ADMIN` | **Resuelto** — usar default `admin` | ADR-006 |
