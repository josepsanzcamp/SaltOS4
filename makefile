#  ____        _ _    ___  ____  _  _
# / ___|  __ _| | |_ / _ \/ ___|| || |
# \___ \ / _` | | __| | | \___ \| || |_
#  ___) | (_| | | |_| |_| |___) |__   _|
# |____/ \__,_|_|\__|\___/|____/   |_|
#
# SaltOS: Framework to develop Rich Internet Applications
# Copyright (c) 2007-2027 Josep Sanz Campderrós
# SPDX-License-Identifier: MIT
# Licensed under the MIT License.
# See the LICENSE file in the project root for full license information.

################################################################################
# MAIN PART
################################################################################

SHELL=/bin/bash
RED=\033[0;31m
GREEN=\033[0;32m
YELLOW=\033[0;33m
BLUE=\033[0;34m
NONE=\033[0m

.PHONY: utest docs ujest audit

# The files of the bundles, in the order of code/web/index.html and code/web/proxy.js
WEBFILES = php scripts/webfiles.php
CSS_LIB  = $(shell $(WEBFILES) list code/web/index.html css lib)
CSS_APP  = $(shell $(WEBFILES) list code/web/index.html css app)
JS_LIB   = $(shell $(WEBFILES) list code/web/index.html js lib)
JS_APP   = $(shell $(WEBFILES) list code/web/index.html js app)
JS_PROXY = $(shell $(WEBFILES) proxy code/web/proxy.js)

export NODE_PATH := $(shell npm -g root 2>/dev/null)
export NODE_OPTIONS := --no-deprecation --experimental-vm-modules
export JEST_OPTIONS := -u

all:
	@echo Nothing to do by default

################################################################################
# WEB PART
################################################################################

web: clean
	php scripts/makepublic.php code code/public $(JS_LIB) > /dev/null

# The js files of the apps are minified for the public directory, the source map points to the real files
	@cd code && for i in apps/*/js/*.js; do \
		j=public/$${i%.*}.min.js; \
		mkdir -p $$(dirname $$j); \
		uglifyjs $$i -c reduce_vars=false -m -o $$j --source-map "root='code/',url='$$(basename $$j).map'" || exit 1; \
	done
# The help pages of the apps are minified for the public directory, they contain their own policy,
# in parallel because each minify starts its own node process
	@cd code && ls apps/*/locale/*/*.html | \
		xargs -P $$(nproc) -I{} sh -c 'mkdir -p public/$$(dirname {}) && minify --html < {} > public/{}'

	cat $(addprefix code/web/,$(CSS_LIB)) | \
	php scripts/fixpath.php fonts/AtkinsonHyperlegible atkinson/fonts/AtkinsonHyperlegible | \
	php scripts/fixpath.php fonts/symbols symbols/fonts/symbols | \
	php scripts/sha384.php css lib > code/public/lib/index.css

	cat $(addprefix code/web/,$(CSS_APP)) | minify --css | php scripts/sha384.php css > code/public/index.css

	cat $(addprefix code/web/,$(JS_LIB)) > code/public/lib/index.js

	@for i in $(JS_APP); do \
		mkdir -p code/web/.js/$$(dirname $$i); \
		cat code/web/$$i | php scripts/sha384.php > code/web/.js/$$i || exit 1; \
	done
# The copies keep the paths of the sources, the source map points to the real files
	cd code/web/.js && uglifyjs $(JS_APP) \
		-c reduce_vars=false -m \
		-o ../../public/index.js \
		--source-map "filename='code/public/index.js.map',root='code/web/',url='index.js.map'"
	rm -r code/web/.js
	php scripts/sha384.php < code/web/manifest.json > code/public/manifest.json
	$(WEBFILES) index code/web/index.html | php scripts/sha384.php | minify --html | php scripts/csphash.php index > code/public/index.html
	mkdir -p code/public/html
	minify --html < code/web/html/ping.html | php scripts/csphash.php ping > code/public/html/ping.html

	uglifyjs $(addprefix code/web/,$(JS_PROXY)) -c reduce_vars=false -m -o code/public/proxy.js --source-map filename=code/public/proxy.js.map,url=proxy.js.map

devel: clean
	php scripts/makepublic.php code code/public --devel > /dev/null

clean:
	rm -rf code/public

################################################################################
# TEST PART
################################################################################

test:
ifeq ($(file),) # default behaviour
	$(eval files := $(shell git ls-files -m -o --exclude-standard code/api/*.php code/api/php/*/*.php scripts/*.php audit/*.php audit/lib/*.php utest/*.php utest/*/*.php code/apps/*/php/*.php code/apps/*/sample/*.php | sort))
else ifeq ($(file),all) # file=all
	$(eval files := $(shell find code/api/index.php code/api/php scripts audit utest code/apps/*/php code/apps/*/sample -name *.php | sort))
else # file=path
	$(eval files := $(shell find $(file) -name *.php | sort))
endif
	@$(if $(files), \
	status=0; \
	phpcs --colors -p --standard=scripts/phpcs.xml ${files} || status=1; \
	php -l ${files} 1>/dev/null 2>/dev/null || { php -l ${files} | grep -v 'No syntax errors detected'; status=1; }; \
	phpstan -cscripts/phpstan.neon analyse ${files} || status=1; \
	exit $$status; )

ifeq ($(file),) # default behaviour
	$(eval files := $(shell git ls-files -m -o --exclude-standard code/web/js/*.js code/web/js/*/*.js scripts/*.js ujest/*.js code/apps/*/js/*.js | grep -v '\.min\.js$$' | sort))
else ifeq ($(file),all) # file=all
	$(eval files := $(shell find code/web/js scripts ujest code/apps/*/js -name *.js | grep -v '\.'min'\.'js$$ | sort))
else # file=path
	$(eval files := $(shell find $(file) -name *.js | grep -v '\.'min'\.'js$$ | sort))
endif
	@$(if $(files), \
	status=0; \
	jscs --config=scripts/jscs.json ${files} || status=1; \
	node -c ${files} || status=1; \
	exit $$status; )

################################################################################
# CHECKLIBS PART
################################################################################

libs:
ifeq ($(libs),) # default behaviour
	php scripts/checklibs.php scripts/checklibs.txt
else # libs=lib[,lib,lib]
	php scripts/checklibs.php scripts/checklibs.txt $(shell echo ${libs} | tr ',' ' ')
endif

advisories:
ifeq ($(advisories),) # default behaviour
	php scripts/checkadvisories.php scripts/checkadvisories.txt
else # advisories=lib[,lib,lib]
	php scripts/checkadvisories.php scripts/checkadvisories.txt $(shell echo ${advisories} | tr ',' ' ')
endif

################################################################################
# DOCS PART
################################################################################

# The previous documents are saved as .old, makepdf.php keeps them when only their revision and
# date changed and skips the PDF when it is up to date, force=1 generates all of them
docs: export SALTOS_DOCS_FORCE := $(force)
docs:
ifeq ($(file),)
	$(MAKE) docs file=api,web,apps,utest,ujest,audit,devel,locale,user
else
ifneq (,$(findstring api,$(file)))
	cp -p docs/api.t2t docs/api.t2t.old
	php scripts/maket2t.php docs/api.t2t code/api/php
	php scripts/makepdf.php docs/api.t2t
#~ 	php scripts/makehtml.php docs/api.t2t
endif
ifneq (,$(findstring web,$(file)))
	php scripts/jest_tester.php
	cp -p docs/web.t2t docs/web.t2t.old
	php scripts/maket2t.php docs/web.t2t code/web/js
	php scripts/imagest2t.php docs/web.t2t /tmp/tester.json
	php scripts/makepdf.php docs/web.t2t
#~ 	php scripts/makehtml.php docs/web.t2t
endif
ifneq (,$(findstring apps,$(file)))
	cp -p docs/apps.t2t docs/apps.t2t.old
	php scripts/maket2t.php docs/apps.t2t code/apps/*/{php,js}
	php scripts/makepdf.php docs/apps.t2t
#~ 	php scripts/makehtml.php docs/apps.t2t
endif
ifneq (,$(findstring utest,$(file)))
	cp -p docs/utest.t2t docs/utest.t2t.old
	php scripts/maket2t.php docs/utest.t2t utest/
	php scripts/makeresults.php docs/utest.t2t $(wildcard utest/reports/utest-summary.txt)
	php scripts/makepdf.php docs/utest.t2t
#~ 	php scripts/makehtml.php docs/utest.t2t
endif
ifneq (,$(findstring ujest,$(file)))
	cp -p docs/ujest.t2t docs/ujest.t2t.old
	php scripts/maket2t.php docs/ujest.t2t ujest/
	php scripts/makeresults.php docs/ujest.t2t $(wildcard ujest/reports/ujest-summary.txt)
	php scripts/makepdf.php docs/ujest.t2t
#~ 	php scripts/makehtml.php docs/ujest.t2t
endif
ifneq (,$(findstring audit,$(file)))
	cp -p docs/audit.t2t docs/audit.t2t.old
	php scripts/maket2t.php docs/audit.t2t audit/
	php scripts/makeresults.php docs/audit.t2t $(wildcard audit/reports/audit-summary-*.txt audit/reports/zap-summary-*.txt)
	php scripts/makepdf.php docs/audit.t2t
#~ 	php scripts/makehtml.php docs/audit.t2t
endif
ifneq (,$(findstring devel,$(file)))
	cp -p docs/devel.t2t docs/devel.t2t.old
	php scripts/makedevel.php docs/devel.t2t
	php scripts/makepdf.php docs/devel.t2t
#~ 	php scripts/makehtml.php docs/devel.t2t
endif
ifneq (,$(findstring locale,$(file)))
	php scripts/makelocale.php
endif
ifneq (,$(findstring user,$(file)))
	cp -p docs/user_ca_es.t2t docs/user_ca_es.t2t.old
	php scripts/makeuser.php docs/user_ca_es.t2t
	php scripts/makepdf.php docs/user_ca_es.t2t
	cp -p docs/user_en_us.t2t docs/user_en_us.t2t.old
	php scripts/makeuser.php docs/user_en_us.t2t
	php scripts/makepdf.php docs/user_en_us.t2t
	cp -p docs/user_es_es.t2t docs/user_es_es.t2t.old
	php scripts/makeuser.php docs/user_es_es.t2t
	php scripts/makepdf.php docs/user_es_es.t2t
endif
endif

################################################################################
# CHECK PART
################################################################################

check: checkdirs checkdev checkprod

checkdirs:
	@echo -e "$(YELLOW)Directories:$(NONE)"
	@echo -n api/apps:" "; test -e code/api/apps && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n api/data:" "; test -e code/api/data && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n public/api:" "; test -e code/public/api && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"

checkdev:
	@echo -e "$(YELLOW)Devel commands:$(NONE)"
	@echo -n acorn:" "; which acorn > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n base64:" "; which base64 > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n cloc:" "; which cloc > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n curl:" "; which curl > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n git:" "; which git > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n istanbul-merge:" "; which istanbul-merge > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n jest:" "; which jest > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n jscs:" "; which jscs > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n minify:" "; which minify > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n node:" "; which node > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n nyc:" "; which nyc > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n pdflatex:" "; which pdflatex > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n phpcs:" "; which phpcs > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n phpstan:" "; which phpstan > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n phpunit:" "; which phpunit > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n puppeteer:" "; which puppeteer > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n rsvg-convert:" "; which rsvg-convert > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n terser:" "; which terser > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n txt2tags:" "; which txt2tags > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n uglifyjs:" "; which uglifyjs > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n wget:" "; which wget > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"

checkprod:
	@echo -e "$(YELLOW)Production commands:$(NONE)"
	@echo -n php:" "; which php > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n chromium:" "; which chromium > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n pdfunite:" "; which pdfunite > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n xlsxio_xlsx2csv:" "; which xlsxio_xlsx2csv > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n soffice:" "; which soffice > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n pdftotext:" "; which pdftotext > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n convert:" "; which convert > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n tesseract:" "; which tesseract > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n pdftoppm:" "; which pdftoppm > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n timeout:" "; which timeout > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n certutil:" "; which certutil > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n openssl:" "; which openssl > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n pk12util:" "; which pk12util > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"
	@echo -n pdfsig:" "; which pdfsig > /dev/null && echo -e "$(GREEN)OK$(NONE)" || echo -e "$(RED)KO$(NONE)"

################################################################################
# UNIT TEST PART
################################################################################

db ?= all
comma := ,

ifeq ($(file), ) # default behaviour
AUDIT_FILES =
else ifeq ($(file), all) # file=all
AUDIT_FILES =
else ifeq ($(file), zap) # file=zap
AUDIT_FILES = $(addprefix audit/test_zap_,$(addsuffix .php,passive active frontend records emails sendmail certs admin widgets))
else ifeq ($(file), perms) # file=perms
AUDIT_FILES = audit/test_profiles.php audit/test_groups.php audit/test_policy.php audit/test_sharing.php audit/test_resources.php
else # file=xxx,yyy,zzz
AUDIT_FILES = $(foreach name,$(subst $(comma), ,$(file)),audit/test_$(name).php)
endif
# The browser cases are repeated in the compact viewport when they are selected
AUDIT_COMPACT = $(if $(AUDIT_FILES),$(filter audit/test_browser.php,$(AUDIT_FILES)),audit/test_browser.php)
# The full runs keep their results in audit/reports for the results of the documentation
AUDIT_JUNIT = $(if $(AUDIT_FILES)$(name),,audit/reports/audit-$(db))

audit: export PATH := $(PATH):$(HOME)/.config/composer/vendor/bin
audit:
ifneq ($(filter-out $(wildcard audit/test_*.php),$(AUDIT_FILES)), )
	$(error Unknown audit file: $(file))
endif
ifeq ($(db), all)
	$(MAKE) audit db=sqlite
	$(MAKE) audit db=mariadb
else ifeq ($(db), sqlite)
	$(if $(AUDIT_JUNIT),rm -f $(AUDIT_JUNIT)-*.xml audit/reports/audit-summary-sqlite.txt)
	SALTOS_AUDIT_DB=sqlite phpunit -c scripts/phpunit_audit.xml $(if $(name),--filter '$(name)') $(if $(AUDIT_JUNIT),--log-junit $(AUDIT_JUNIT)-main.xml) $(AUDIT_FILES)
	$(if $(AUDIT_COMPACT),SALTOS_AUDIT_DB=sqlite SALTOS_AUDIT_COMPACT=1 phpunit -c scripts/phpunit_audit.xml $(if $(AUDIT_JUNIT),--log-junit $(AUDIT_JUNIT)-compact.xml) $(AUDIT_COMPACT))
	$(if $(AUDIT_JUNIT),php scripts/testsummary.php audit sqlite)
else ifeq ($(db), mariadb)
	$(if $(AUDIT_JUNIT),rm -f $(AUDIT_JUNIT)-*.xml audit/reports/audit-summary-mariadb.txt)
	SALTOS_AUDIT_DB=mariadb phpunit -c scripts/phpunit_audit.xml $(if $(name),--filter '$(name)') $(if $(AUDIT_JUNIT),--log-junit $(AUDIT_JUNIT)-main.xml) $(AUDIT_FILES)
	$(if $(AUDIT_COMPACT),SALTOS_AUDIT_DB=mariadb SALTOS_AUDIT_COMPACT=1 phpunit -c scripts/phpunit_audit.xml $(if $(AUDIT_JUNIT),--log-junit $(AUDIT_JUNIT)-compact.xml) $(AUDIT_COMPACT))
	$(if $(AUDIT_JUNIT),php scripts/testsummary.php audit mariadb)
else
	$(error Expected db=sqlite, mariadb or all)
endif

utest:
ifeq ($(file), ) # default behaviour
	phpunit -c scripts/phpunit.xml $(shell git ls-files -m -o --exclude-standard -- 'utest/test_*.php' | gawk '{print "../../"$$0}' | sort | paste -s -d' ')
else ifeq ($(file), all) # file=all
	rm -f utest/reports/utest*
	phpunit -c scripts/phpunit.xml --log-junit $(CURDIR)/utest/reports/utest.xml --coverage-clover $(CURDIR)/utest/reports/utest-clover.xml
	php scripts/testsummary.php utest
else # file=xxx,yyy,zzz
	phpunit -c scripts/phpunit.xml $(shell echo ${file} | tr ',' '\n' | gawk '{print "../../utest/test_"$$0".php"}' | paste -s -d' ')
endif

ifeq ($(file), ) # default behaviour
JEST_FILES = $(shell git ls-files -m -o --exclude-standard -- 'ujest/test_*.js' | gawk '{print "../"$$0}' | sort | paste -s -d' ')
else ifeq ($(file), all) # file=all, the screenshots and the diagrams are run by name
JEST_FILES = $(patsubst %,../%,$(filter-out ujest/test_screenshots.js ujest/test_diagrams.js,$(wildcard ujest/test_*.js)))
else # file=xxx,yyy,zzz
JEST_FILES = $(shell echo ${file} | tr ',' '\n' | gawk '{print "../ujest/test_"$$0".js"}' | paste -s -d' ')
endif
# The full run keeps its results in ujest/reports for the results of the documentation
JEST_JSON = $(if $(filter all,$(file)),$(if $(name),,$(CURDIR)/ujest/reports/ujest.json))

ujest:
	php scripts/jest_tester.php
	rm -f /tmp/nyc_output/*/*.json
	rm -f ujest/snaps/__diff_output__/*
	rmdir ujest/snaps/__diff_output__ || true
	$(if $(JEST_JSON),rm -f ujest/reports/ujest*)
	cd scripts && jest $(JEST_OPTIONS) $(if $(name),-t '$(name)') $(if $(JEST_JSON),--json --outputFile=$(JEST_JSON)) --config=jest.config.js $(JEST_FILES)
	php scripts/jest_coverage.php
	$(if $(JEST_JSON),php scripts/testsummary.php ujest)

################################################################################
# METRICS PART
################################################################################

cloc:
	find scripts utest ujest code/api/{index.php,php,xml,locale} code/web/{js,html} code/apps/*/{js,php,xml,locale,sample} code/*/lib/*.yaml > /tmp/cloc.include
	find code/apps/*/js/*.min.* utest/files/* > /tmp/cloc.exclude
	cloc --list-file=/tmp/cloc.include --exclude-list-file=/tmp/cloc.exclude

################################################################################
# MAINTENANCE PART
################################################################################

gc:
	php code/api/index.php gc

indexing:
	php code/api/index.php indexing

integrity:
	php code/api/index.php integrity

cron:
	php code/api/index.php cron

################################################################################
# LANGUAGE PART
################################################################################

lang ?= en_US

langs:
	python3 scripts/checklangs.py
	for i in global certs common company crm dashboard emails hr purchases sales users; do \
		python3 scripts/checklangs.py --lang $(lang) --group $$i --filter missing; \
	done

################################################################################
# SETUP PART
################################################################################

setuponly:
	php code/api/index.php setup

setupclean:
	rm -f code/data/inbox/1/*
	-rmdir code/data/inbox/1
	rm -f code/data/outbox/1/*
	-rmdir code/data/outbox/1
	rm -f code/data/files/*/*
	-rm -f code/data/files/*
	-rmdir code/data/files/*
	rm -f code/data/cache/*
	rm -f code/data/cron/*
	rm -f code/data/logs/*
	rm -f code/data/temp/*
	rm -f code/data/trash/*
	rm -f code/data/upload/*
	echo "DROP DATABASE saltos;" | mariadb || true
	echo "CREATE DATABASE saltos;" | mariadb || true

setupdemo:
	php code/api/index.php setup
	user=admin php code/api/index.php setup/common
	user=admin php code/api/index.php setup/users
	user=admin php code/api/index.php setup/certs
	user=admin php code/api/index.php setup/company
	user=admin php code/api/index.php setup/emails
	user=admin php code/api/index.php setup/crm
	user=admin php code/api/index.php setup/hr
	user=admin php code/api/index.php setup/purchases
	user=admin php code/api/index.php setup/sales

setupmysql:
	echo '<root><db><type>pdo_mysql</type></db></root>' > code/data/files/config.xml

setupsqlite:
	echo '<root><db><type>pdo_sqlite</type></db></root>' > code/data/files/config.xml

setupunlink:
	rm -f code/data/files/config.xml

setupall:
	$(MAKE) setupclean
	$(MAKE) setupmysql
	$(MAKE) setupdemo
	$(MAKE) setupsqlite
	$(MAKE) setupdemo
	$(MAKE) setupunlink

################################################################################
# DOCKER TEST PART
################################################################################

teststart:
	mkdir -p volumes/test/mssql && sudo chown 10001:0 volumes/test/mssql || true
	cd scripts && docker compose --profile test up -d

teststop:
	cd scripts && docker compose --profile test down

testlogs:
	cd scripts && docker compose --profile test logs

teststatus:
	cd scripts && docker compose --profile test ps

################################################################################
# HTTP TEST PART
################################################################################

httpstart:
	php -S 0.0.0.0:8080 -t code/public/ scripts/router.php 2>/dev/null &

httpstop:
	pkill -f "^php -S 0.0.0.0:8080" || true

httpstatus:
	pgrep -f "^php -S 0.0.0.0:8080" || true

################################################################################
# DOCKER SERVER PART
################################################################################

serverbuild:
	cd scripts && docker compose --profile server build

serverstart:
	cd scripts && docker compose --profile server up -d

serverstop:
	cd scripts && docker compose --profile server down

serverlogs:
	cd scripts && docker compose --profile server logs

serverstatus:
	cd scripts && docker compose --profile server ps

serverbash:
	cd scripts && docker compose --profile server exec saltos4server bash

################################################################################
# DOCKER DEVEL PART
################################################################################

develbuild:
	cd scripts && docker compose --profile devel build

develstart:
	cd scripts && docker compose --profile devel up -d

develstop:
	cd scripts && docker compose --profile devel down

devellogs:
	cd scripts && docker compose --profile devel logs

develstatus:
	cd scripts && docker compose --profile devel ps

develbash:
	cd scripts && docker compose --profile devel exec saltos4devel bash

################################################################################
# DOCKER DEMOS PART
################################################################################

demosbuild:
	cd scripts && docker compose --profile demos build

demosstart:
	cd scripts && docker compose --profile demos up -d

demosstop:
	cd scripts && docker compose --profile demos down

demoslogs:
	cd scripts && docker compose --profile demos logs

demosstatus:
	cd scripts && docker compose --profile demos ps

demosbash:
	cd scripts && docker compose --profile demos exec saltos4demos bash

################################################################################
# DOCKER DB PART
################################################################################

dbbuild:
	cd scripts && docker compose --profile db build

dbstart:
	cd scripts && docker compose --profile db up -d

dbstop:
	cd scripts && docker compose --profile db down

dblogs:
	cd scripts && docker compose --profile db logs

dbstatus:
	cd scripts && docker compose --profile db ps

dbbash:
	cd scripts && docker compose --profile db exec saltos4db bash
