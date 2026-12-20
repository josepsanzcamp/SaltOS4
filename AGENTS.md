# AGENTS.md

SaltOS 4 is a declarative framework for building business applications (CRM, ERP, workflows). Apps are defined in YAML and XML files, and the engine generates the REST API (HTTP and CLI), the web interface (vanilla JS with a Material Design 3 render), the database schema, the version history with hash-chain integrity, the access log and the offline support.

This file is the entry point for AI agents. It does not explain the system itself, the explanations live in the `agents/` directory:

1. Read always [agents/overview.md](agents/overview.md) and [agents/rules.md](agents/rules.md) first.
2. Then read the files of your task, using the index below.
3. When a file and the code disagree, the code is right: fix the file and say it.

For a new app, read the manifest, database, new app and YAML or XML chapters together. For an existing app, inspect its current files before editing. If you cannot access a required file or linked chapter, ask for it.

For a fresh local instance, see [CONTRIBUTING.md](CONTRIBUTING.md) for the PHP development server and the installation chapter below for database setup.

## Documentation Index

These files are also the chapters, in this order, of the developer manual (`docs/devel.t2t`, built by `scripts/makedevel.php`), so a change here changes the manual too:

- [agents/overview.md](agents/overview.md) - architecture, features and directories
- [agents/rules.md](agents/rules.md) - principles and rules for any change, read it always
- [agents/install.md](agents/install.md) - quick setup on Debian 13 with SQLite or MariaDB
- [agents/backend.md](agents/backend.md) - api/: autoload, drivers, libraries, actions, authentication and tokens
- [agents/frontend.md](agents/frontend.md) - web/: core.js and app.js, widgets, deployment, offline and build
- [agents/apps.md](agents/apps.md) - the folders of the apps
- [agents/manifest.md](agents/manifest.md) - manifest.yaml: groups, apps, permissions and features
- [agents/dashboard.md](agents/dashboard.md) - dashboard layouts of groups, app buttons and widgets
- [agents/apps-yaml.md](agents/apps-yaml.md) - declarative apps defined in YAML
- [agents/apps-xml.md](agents/apps-xml.md) - complex apps defined in XML
- [agents/screens.md](agents/screens.md) - layouts, actions and render of the screens
- [agents/database.md](agents/database.md) - dbschema.xml and dbstatic.xml
- [agents/new-app.md](agents/new-app.md) - steps to add a new app
- [agents/makefile.md](agents/makefile.md) - make targets, tests, docs and scripts
- [agents/audit.md](agents/audit.md) - isolated HTTP audits of permissions on SQLite and MariaDB

## Other files

- [CONTRIBUTING.md](CONTRIBUTING.md) - how to contribute: setup steps, Docker profiles and coding standards
- [README.md](README.md) - overview of the product
- [CHANGELOG.md](CHANGELOG.md) - changes of each version
- [SECURITY.md](SECURITY.md) - how to report a vulnerability
