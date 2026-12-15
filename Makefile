COMPOSER_BIN := composer
PHP_BIN := php
PHIVE_BIN := phive
PHP_CS_FIXER_BIN := ./tools/php-cs-fixer
PHPSTAN_BIN	:= ./tools/phpstan
PHPUNIT_BIN	:= ./tools/phpunit
BUNDESBANK_PAGE := https://www.bundesbank.de/de/aufgaben/unbarer-zahlungsverkehr/serviceangebot/bankleitzahlen/download-bankleitzahlen-602592


.PHONY: it
it: tools qa

.PHONY: tools
tools:
	gpg --keyserver hkps://keyserver.ubuntu.com --receive-keys E82B2FB314E9906E 4AA394086372C20A 51C67305FFC2E5C0
	$(PHIVE_BIN) --no-progress install --copy --trust-gpg-keys E82B2FB314E9906E,4AA394086372C20A,51C67305FFC2E5C0 --force-accept-unsigned

.PHONY: tools-update
tools-update: tools
	$(PHIVE_BIN) --no-progress update

vendor: composer.json $(wildcard composer.lock)
	$(COMPOSER_BIN) install --optimize-autoloader

.PHONY: tests
tests: tools vendor
	$(PHPUNIT_BIN) -c .

.PHONY: bundesbank-download
bundesbank-download:
	@mkdir -p var
	curl -fsSL '$(BUNDESBANK_PAGE)' -o var/bundesbank-page.html
	url=$$(grep -oE '/resource/blob/[^"]*blz-aktuell-txt-data\.txt' var/bundesbank-page.html | head -1); \
	if [ -z "$$url" ]; then echo "The link to the bank code file was not found on $(BUNDESBANK_PAGE)." >&2; exit 1; fi; \
	curl -fsSL "https://www.bundesbank.de$$url" -o var/blz-aktuell.txt

.PHONY: tests-bundesbank
tests-bundesbank: vendor bundesbank-download
	BUNDESBANK_FILE=var/blz-aktuell.txt $(PHPUNIT_BIN) -c . --group bundesbank-file

# Records a summary of the current public Bundesbank file in .github/bundesbank-file.json. The "Bundesbank file"
# workflow runs this daily and opens a pull request when the summary changes.
.PHONY: bundesbank-update
bundesbank-update: vendor bundesbank-download
	$(PHP_BIN) scripts/bundesbank-file-info.php summary var/bundesbank-page.html var/blz-aktuell.txt > var/bundesbank-file.json
	cp var/bundesbank-file.json .github/bundesbank-file.json

.PHONY: coverage
coverage: vendor
	XDEBUG_MODE=coverage $(PHPUNIT_BIN) -c . --coverage-html coverage

.PHONY: cs-check
cs-check: vendor
	PHP_CS_FIXER_FUTURE_MODE=1 $(PHP_CS_FIXER_BIN) fix --allow-risky=yes --diff --format=txt --using-cache=no --verbose --dry-run

.PHONY: cs-fix
cs-fix: vendor
	PHP_CS_FIXER_FUTURE_MODE=1 $(PHP_CS_FIXER_BIN) fix --allow-risky=yes

.PHONY: analyze
analyze: vendor
	$(PHPSTAN_BIN) analyse --memory-limit=-1

.PHONY: qa
qa: cs-check analyze tests

.PHONY: release
release:
	git tag -as ${VERSION} -m '${VERSION}'
	git tag -v ${VERSION}
	git push origin ${VERSION}

