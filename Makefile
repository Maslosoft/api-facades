# Makefile for dev operations
SHELL := /usr/bin/env bash
.SHELLFLAGS := -eu -o pipefail -c
MAKEFLAGS += --no-builtin-rules --warn-undefined-variables
.PHONY: help unit test analyse check

# Binaries def
PHP ?= php8.5
COMPOSER ?= composer
CODECEPT ?= vendor/bin/codecept

.DEFAULT_GOAL := help

help:
	@printf "%s\n" "Commands:" \
	"  make unit <Name>                # Generate codeception unit test" \
	"  make test                       # Run all tests" \
	"  make analyse                    # Run PHPStan" \
	"  make check                      # Validate dependencies, analyse and test"


test: ## make tests
	$(PHP) $(CODECEPT) run

analyse:
	$(PHP) vendor/bin/phpstan analyse --memory-limit=512M

check:
	$(PHP) $(shell command -v $(COMPOSER)) check

unit: ## make unit <Name>
	@name="$(strip $(firstword $(filter-out $@,$(MAKECMDGOALS))))"; \
	test -n "$$name" || { echo "Usage: make unit <Name>"; exit 2; }; \
	$(PHP) $(CODECEPT) generate:test Unit "$$name"

# Swallow extra goal words so "make unit MyTest" doesn't error on "MyTest"
%:
	@:
