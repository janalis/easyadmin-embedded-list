# janalis/easyadmin-embedded-list: run `make help` for the targets.

SHELL := bash
.DEFAULT_GOAL := help

PHP ?= php
COMPOSER ?= composer
NPM ?= npm
PHPUNIT_ARGS ?=
ARGS ?=

CONSOLE := $(PHP) tests/Application/bin/console.php

# Linters of the docs and workflows; the release workflow empties them (`make verify MDLINT= EDITORCONFIG= ACTIONLINT=`).
MDLINT ?= docs/node_modules/.bin/markdownlint-cli2
EDITORCONFIG ?= go run github.com/editorconfig-checker/editorconfig-checker/v3/cmd/editorconfig-checker@v3.4.0
ACTIONLINT ?= go run github.com/rhysd/actionlint/cmd/actionlint@v1.7.12
BUMP ?= patch

.PHONY: help install fmt fmt-check lint analyze validate test test-unit test-functional test-js lint-js coverage infection app-setup e2e serve verify clean
.PHONY: docs docs-dev lint-md fmt-md lint-editorconfig lint-actions test-tools release-notes

help: ## List the targets
	@grep -hE '^[a-z-]+:.*## ' $(MAKEFILE_LIST) | awk 'BEGIN { FS = ":.*## " } { printf "  \033[36m%-18s\033[0m %s\n", $$1, $$2 }'

install: ## Install the PHP and JavaScript dependencies
	$(COMPOSER) install --no-interaction
	$(NPM) ci

fmt: ## Format the PHP code (Mago) and the JavaScript (Biome)
	vendor/bin/mago fmt
	$(NPM) run lint:fix

fmt-check: ## Check the PHP formatting
	vendor/bin/mago fmt --check

lint: lint-md lint-editorconfig lint-actions ## Lint the PHP code (Mago), the Markdown, .editorconfig and the workflows
	vendor/bin/mago lint

analyze: ## Analyze the PHP code statically (Mago)
	vendor/bin/mago analyze

validate: ## Validate composer.json strictly
	$(COMPOSER) validate --strict

test: ## Run every PHPUnit suite (PHPUNIT_ARGS="--filter …")
	vendor/bin/phpunit $(PHPUNIT_ARGS)

test-unit: ## Run the unit suite
	vendor/bin/phpunit --testsuite unit $(PHPUNIT_ARGS)

test-functional: ## Run the bundle inside the EasyAdmin test application
	vendor/bin/phpunit --testsuite functional $(PHPUNIT_ARGS)

test-js: ## Run the Vitest suite
	$(NPM) test

lint-js: ## Lint the JavaScript (Biome)
	$(NPM) run lint

coverage: ## Require 100% coverage: PHPUnit (pcov, src/ and tools/, every suite) and Vitest (thresholds)
	$(PHP) -d pcov.enabled=1 -d pcov.directory=. vendor/bin/phpunit --coverage-text --coverage-html var/coverage --coverage-clover var/coverage/clover.xml $(PHPUNIT_ARGS)
	$(PHP) tests/bin/check-coverage.php var/coverage/clover.xml
	$(NPM) run test:coverage

infection: ## Mutation-test src/ against every PHPUnit suite (reports in var/infection/)
	$(PHP) -d pcov.enabled=1 vendor/bin/infection --show-mutations=max $(ARGS)

app-setup: ## Prepare the test application for the browser: EasyAdmin's public files and the database
	rm -rf var/application/e2e-*
	APP_ENV=e2e $(CONSOLE) assets:install tests/Application/public --no-interaction
	APP_ENV=e2e $(CONSOLE) app:setup

serve: app-setup ## Serve the test application on http://127.0.0.1:8740/admin (admin / admin)
	APP_ENV=e2e $(PHP) -S 127.0.0.1:8740 -t tests/Application/public tests/Application/public/index.php

e2e: app-setup ## Run the Playwright scenarios against the test application (ARGS="-g …")
	npx playwright test $(ARGS)

verify: validate fmt-check lint analyze test lint-js test-js ## Everything CI checks, but the browser and mutation runs

docs/node_modules: docs/package-lock.json
	$(NPM) ci --prefix docs
	@touch $@

docs: docs/node_modules ## Build the documentation site into docs/.vitepress/dist
	$(NPM) --prefix docs run build

docs-dev: docs/node_modules ## Serve the documentation site on http://localhost:5173/easyadmin-embedded-list/
	$(NPM) --prefix docs run dev

lint-md: $(if $(MDLINT),docs/node_modules) ## Lint the Markdown files (markdownlint)
	$(if $(MDLINT),$(MDLINT),@echo "markdownlint skipped")

fmt-md: docs/node_modules ## Apply markdownlint's automatic fixes
	$(MDLINT) --fix

lint-editorconfig: ## Check every text file against .editorconfig (editorconfig-checker)
	$(if $(EDITORCONFIG),$(EDITORCONFIG),@echo "editorconfig-checker skipped")

lint-actions: ## Lint the GitHub workflows (actionlint)
	$(if $(ACTIONLINT),$(ACTIONLINT),@echo "actionlint skipped")

test-tools: ## Run the release tool's tests
	vendor/bin/phpunit -c phpunit.xml.dist --testsuite tools $(PHPUNIT_ARGS)

release-notes: ## Print the notes the next release would publish (BUMP=patch|minor|major|X.Y.Z); CHANGELOG.md is untouched
	@tmp=$$(mktemp -d) && trap 'rm -rf "$$tmp"' EXIT && cp CHANGELOG.md "$$tmp/CHANGELOG.md" \
		&& $(PHP) tools/relprep.php --bump "$(BUMP)" --changelog "$$tmp/CHANGELOG.md" --notes "$$tmp/notes.md" >/dev/null \
		&& cat "$$tmp/notes.md"

clean: ## Remove the caches, reports and generated test application files
	rm -rf var .phpunit.cache tests/Application/public/bundles test-results playwright-report
