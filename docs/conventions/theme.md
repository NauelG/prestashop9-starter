# Theme conventions — acmetheme

`acmetheme` is a **child theme of hummingbird** 2.1.0, which is the default theme for
PrestaShop 9.1.4 (ADR-001). Source files live in `themes/acmetheme/_dev/`. Compiled output
lands in `themes/acmetheme/assets/`.

---

## Inheritance model

`config/theme.yml` declares `parent: hummingbird`. The core loads the parent theme first, then
merges the child manifest on top.

**Inherited automatically:**
- All `.tpl` templates that `acmetheme` does not override — including accessible markup for
  checkout flows, pagination, sitemap, and error pages that hummingbird provides.
- Layout definitions and all other keys that are NOT declared in the child manifest.

**Not inherited:**
- Compiled CSS/JS from hummingbird (`use_parent_assets: false` — see below).

### ROOT-MERGE gotcha in `theme.yml` (CRITICAL)

The core performs a **root-level** `array_merge(parent, child)` when loading the theme manifest.
Verified: `src/Core/Addon/Theme/Theme.php:57`. This is NOT a recursive deep-merge.

**Consequence:** If `config/theme.yml` declares `meta`, `global_settings`, or `theme_settings`
at the top level, those keys WHOLESALE REPLACE the corresponding parent values. The parent's
`meta.available_layouts`, `global_settings.configuration`, and all nested keys underneath are
silently discarded. This breaks the theme in ways that are hard to diagnose.

REQUIRE: Declare ONLY keys that belong exclusively to `acmetheme`. Currently that is:
`name`, `display_name`, `version`, `author`, `parent`, `assets`.

REJECT: Adding `meta`, `global_settings`, or `theme_settings` to `config/theme.yml` without
an explicit verified reason and a corresponding new ADR.

---

## Asset strategy — `use_parent_assets: false` (ADR-002)

`acmetheme` loads only its own compiled CSS and JavaScript. The hummingbird compiled bundle is
not loaded.

**Why:** Loading only our assets minimizes page weight and maximizes PageSpeed. The design is
implemented from scratch in `_dev/scss/` and `_dev/ts/`, so inheriting hummingbird styles would
conflict rather than help.

**How the core handles registration (verified against PS 9.1.4):**

- `FrontController.php:975` calls `registerStylesheet('theme-main', '/assets/css/theme.css', ...)`
- `FrontController.php:985` calls `registerJavascript('theme-main', '/assets/js/theme.js', ...)`
- Both calls are **unconditional** — they fire regardless of `use_parent_assets`.
- `AbstractAssetManager.php:37` iterates theme directories in order `[child, parent, base]` and
  returns the first file that exists on disk. The child's compiled files always win.
- `use_parent_assets` only affects Smarty template URL variables (`{$child_css_url}` etc.).
  It does NOT gate `setMedia` or asset registration.

REQUIRE: `assets/css/theme.css` and `assets/js/theme.js` must exist and be committed.
The PrestaShop ThemeValidator requires compiled assets to be present at install/activation time.

REJECT: Adding a hook in `acmemodule` to register theme assets. The core already handles this
via `FrontController`. A hook would cause double-registration.

---

## Build pipeline

Entry point: `_dev/ts/theme.ts` → transpiled to `assets/js/theme.js`
SCSS: imported inside the TS entry → extracted to `assets/css/theme.css` by MiniCssExtractPlugin

`make build` runs on the **host** (not inside Docker — Node 20+, pinned via `.nvmrc`):

1. `tsc --noEmit` — type-check (fails hard on any TypeScript error)
2. `webpack` — transpile via esbuild-loader, extract CSS via MiniCssExtractPlugin

`make typecheck` runs only step 1 (fast, produces no output files).

### What is committed vs deployed via SFTP

| Path | Git | SFTP deploy |
|---|---|---|
| `_dev/scss/`, `_dev/ts/` sources | YES | NO |
| `assets/css/theme.css` | YES | YES |
| `assets/js/theme.js` | YES | YES |
| `*.map` source maps | YES (dev builds) | NO |
| `node_modules/` | NO | NO |

---

## TypeScript

`tsconfig.json` enforces `"strict": true` with `"noEmit": true`. All files under `_dev/ts/` are
included; `node_modules/` and `assets/` are excluded.

CRITICAL: esbuild-loader transpiles TypeScript but does NOT type-check. A type error that esbuild
ignores will reach production silently unless `tsc --noEmit` runs first. `make build` enforces
this order — it fails before webpack if there are type errors.

REQUIRE: Run `make typecheck` (or `make build`) before committing TypeScript changes. Never treat
a webpack-only output as type-safe.

REJECT: Weakening or disabling `"strict": true`. The entire safety net for TypeScript in this
project is `tsc --noEmit`; esbuild provides none.

---

## SCSS and `@layer`

REQUIRE: Write styles inside named `@layer` declarations that mirror hummingbird's 9-layer
cascade. This preserves specificity predictability and prevents silent overrides when hummingbird
template markup is inherited.

REQUIRE: Use the modern Dart Sass compiler API (`api: 'modern-compiler'` in `webpack.config.js`).
The legacy JavaScript API is deprecated and removed in Dart Sass 2.0.

REQUIRE: Use `@use` and `@forward` for Sass module imports.

REJECT: `@import` — deprecated since Dart Sass 1.23, slated for removal.

---

## Translations

- Module translation keys follow `Modules.Acmemodule.<Domain>` (e.g. `Modules.Acmemodule.Checkout`).
- Module catalogs live in `modules/acmemodule/translations/es-ES/` as XLF files.
- The module declares `isUsingNewTranslationSystem(): bool { return true; }` to opt into
  the PS 9 XLF translation system.
- Theme-level strings (labels in overridden `.tpl` files) use XLF catalogs in
  `themes/acmetheme/translations/`.

---

## Anti-patterns

- Do NOT declare `meta`, `global_settings`, or `theme_settings` in `config/theme.yml` — the
  root-merge will wholesale-replace the parent's required keys and break the theme.
- Do NOT register theme assets from a hook in `acmemodule` — the core's `FrontController`
  already handles this unconditionally.
- Do NOT use the legacy Sass `@import` directive — use `@use` and `@forward`.
- Do NOT run webpack without a preceding `tsc --noEmit` and expect type safety.
- Do NOT deploy `_dev/` source files — they are excluded from the SFTP whitelist by design
  (AGENTS.md §0, `docs/STACK.md` → Deploy).
- Do NOT add jQuery — hummingbird explicitly prohibits it. Any interactive component must be
  written in plain TypeScript or a zero-jQuery library.
