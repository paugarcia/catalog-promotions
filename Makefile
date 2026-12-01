DOCKER_COMPOSE := docker compose
PHP_SERVICE := php-fpm

.DEFAULT_GOAL := help

.PHONY: help
help: ## Show the available commands
	@echo Available commands:
	@echo   make up     - Build and start the project
	@echo   make install - Install PHP dependencies
	@echo   make down   - Stop the project
	@echo   make migration - Generate a new versioned migration
	@echo   make migrate - Apply pending database migrations
	@echo   make test   - Run the test suite
	@echo   make phpstan - Run PHPStan level 9
	@echo   make coverage-html - Generate the HTML coverage report

.PHONY: up install down migration migrate test phpstan coverage-html
up: ## Build and start the project
	@$(DOCKER_COMPOSE) up -d --build

install: ## Install PHP dependencies
	@$(DOCKER_COMPOSE) exec $(PHP_SERVICE) composer install --no-interaction

down: ## Stop the project
	@$(DOCKER_COMPOSE) down

migration: ## Generate a new versioned migration
	@$(DOCKER_COMPOSE) exec $(PHP_SERVICE) php app/bin/console doctrine:migrations:generate

migrate: ## Apply pending database migrations
	@$(DOCKER_COMPOSE) exec $(PHP_SERVICE) php app/bin/console doctrine:migrations:migrate --no-interaction

test: ## Run the test suite
	@$(DOCKER_COMPOSE) exec -e APP_ENV=test $(PHP_SERVICE) php app/bin/console doctrine:migrations:migrate --no-interaction
	@$(DOCKER_COMPOSE) exec -e APP_ENV=test $(PHP_SERVICE) vendor/bin/phpunit --testdox

phpstan: ## Run PHPStan level 9
	@$(DOCKER_COMPOSE) exec $(PHP_SERVICE) vendor/bin/phpstan analyse --configuration=phpstan.neon --no-progress

coverage-html: ## Generate the HTML coverage report in build/test/phpunit
	@$(DOCKER_COMPOSE) exec -e APP_ENV=test $(PHP_SERVICE) php app/bin/console doctrine:migrations:migrate --no-interaction
	@$(DOCKER_COMPOSE) exec -e APP_ENV=test -e XDEBUG_MODE=coverage $(PHP_SERVICE) vendor/bin/phpunit --coverage-html build/test/phpunit
