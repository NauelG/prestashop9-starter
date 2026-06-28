# Extends the official PrestaShop image to GUARANTEE Composer is always available.
#
# The official `prestashop/prestashop` image does NOT ship Composer, but the module
# tooling depends on it: `composer install` (module deps), `make stan` (PHPStan via
# php-dev-tools), `make test` (PHPUnit). Without this, those flows fail on a fresh
# environment. See ADR-008.
#
# PS_IMAGE_TAG keeps the version-migration path (ADR-004): change it in .env and
# rebuild (`docker compose build prestashop` / `make fresh`).
ARG PS_IMAGE_TAG=prestashop/prestashop:9.1.3-8.3
FROM ${PS_IMAGE_TAG}

# Copy Composer from the official Composer image — deterministic, no runtime fetch.
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN composer --version
