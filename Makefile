.PHONY: up fresh down build typecheck stan cs test secrets hooks deploy logs

COMPOSE = docker compose
THEME_DIR = themes/acmetheme
MODULE_DIR = modules/acmemodule

## up: Start containers without wiping data
up:
	$(COMPOSE) up -d

## fresh: Full reset — wipe db volume and reinstall PS from scratch
fresh:
	$(COMPOSE) down -v
	$(COMPOSE) up -d

## down: Stop and remove containers (keeps volumes)
down:
	$(COMPOSE) down

## logs: Follow PrestaShop container logs (install URL is printed here)
logs:
	$(COMPOSE) logs -f prestashop

## build: Compile theme assets on the HOST (webpack; requires node + npm)
## Runs `tsc --noEmit` first (via npm run build) — build FAILS on type errors.
build:
	cd $(THEME_DIR) && npm ci && npm run build

## typecheck: Type-check theme TS without emitting (fast; no webpack build)
typecheck:
	cd $(THEME_DIR) && npm run typecheck

## stan: Run PHPStan inside the running prestashop container (docker exec strategy)
## Requires: `make up` first. php-dev-tools bootstrap loaded from module vendor.
stan:
	$(COMPOSE) exec -T prestashop sh -c \
		'_PS_ROOT_DIR_=/var/www/html php /var/www/html/modules/acmemodule/vendor/bin/phpstan analyse \
		--configuration /var/www/html/modules/acmemodule/tests/phpstan/phpstan.neon \
		--no-progress'

## cs: Run PHP-CS-Fixer dry-run via root vendor (requires composer install at root)
cs:
	./vendor/bin/php-cs-fixer fix --dry-run --diff --config .php-cs-fixer.dist.php

## test: Run module unit tests (PHPUnit) inside the prestashop container.
## Requires: `make up` first, and `composer install` in the module (brings PHPUnit).
## Pure-domain tests only — no PS core bootstrap needed (see phpunit.xml.dist).
test:
	$(COMPOSE) exec -T prestashop sh -c \
		'cd /var/www/html/modules/acmemodule && php vendor/bin/phpunit'

## secrets: Scan the whole working tree for leaked secrets (requires gitleaks)
secrets:
	gitleaks detect --source . --redact --config .gitleaks.toml -v

## hooks: Install git hooks (points core.hooksPath at scripts/hooks) — once per clone
hooks:
	git config core.hooksPath scripts/hooks
	@echo "Git hooks installed → scripts/hooks (secret scan runs on pre-commit)."

## deploy: Upload compiled assets to SFTP server
deploy:
	bash deploy/deploy.sh
