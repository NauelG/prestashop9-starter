# Renaming `acme*` to your own vendor

This kit ships with placeholder names. Replace them with your own vendor, theme,
and module names in one pass. Pick your values, then run the steps below.

| Placeholder | Replace with (example) |
|-------------|------------------------|
| `acmetheme` | `myshoptheme` |
| `acmemodule` | `myshopmodule` |
| `Acme\Module` (namespace) | `MyShop\Module` |
| `Acmemodule` (module class) | `Myshopmodule` |
| `Modules.Acmemodule` (translation keys) | `Modules.Myshopmodule` |
| `acme` (hook/identifier prefix, composer vendor) | `myshop` |
| `acme-prestashop` (docker image) | `myshop-prestashop` |

## 1. Rename files and directories

```bash
mv themes/acmetheme themes/myshoptheme
mv modules/acmemodule modules/myshopmodule
mv modules/myshopmodule/acmemodule.php modules/myshopmodule/myshopmodule.php
mv modules/myshopmodule/views/css/acmemodule.css modules/myshopmodule/views/css/myshopmodule.css
mv modules/myshopmodule/views/js/acmemodule.js modules/myshopmodule/views/js/myshopmodule.js
mv modules/myshopmodule/translations/es-ES/ModulesAcmemoduleAdmin.es-ES.xlf \
   modules/myshopmodule/translations/es-ES/ModulesMyshopmoduleAdmin.es-ES.xlf
```

## 2. Replace file contents (specific → generic order)

`perl` handles `\b` word boundaries portably. Run from the repo root:

```bash
grep -rIl -i 'acme' . | xargs perl -pi -e '
  s/Acme\\\\Module/MyShop\\\\Module/g;     # JSON double-backslash (composer)
  s/Acme\\Module/MyShop\\Module/g;          # PHP/XML single-backslash
  s/Acmemodule/Myshopmodule/g;
  s/acmemodule/myshopmodule/g;
  s/acmetheme/myshoptheme/g;
  s/acme-prestashop/myshop-prestashop/g;
  s/Modules\.Acmemodule/Modules.Myshopmodule/g;
  s/\bACME\b/MYSHOP/g;
  s/\bAcme\b/MyShop/g;
  s/\bacme\b/myshop/g;
'
```

## 3. Verify nothing slipped through

```bash
find . -iname '*acme*'                 # expect: no files
grep -rIl -i 'acme' . || echo "clean"  # expect: clean
```

## 4. Rebuild and test

```bash
docker compose up -d --build
docker compose exec prestashop sh -c 'cd /var/www/html/modules/myshopmodule && composer install'
make build && make test && make stan
```

> Tip: `docker compose` rebuilds the image with the new tag automatically. If you
> change `PS_IMAGE_TAG` in `.env`, run `make fresh` to migrate the base version.
