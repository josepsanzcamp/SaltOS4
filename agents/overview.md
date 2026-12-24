# Introduction

SaltOS4 is a modular, extensible framework for building Rich Internet Applications (RIAs). It is designed for rapid development of dynamic, offline-capable applications using a clean separation between backend and frontend.

It is composed of:

- A PHP backend (`api/`)
- A JavaScript frontend (`web/`)
- REST/JSON API with support for CLI execution
- Offline support through a Service Worker proxy
- Declarative and dynamic app definitions via XML and/or YAML
- Shared templates and logic to reduce boilerplate

## Advanced System Features

SaltOS4 includes two key functionalities that stand out for their utility and focus on traceability:

- Version traceability of records: Each modification in application data generates a new version of the record, maintaining a complete change history, similar to version control systems like Subversion or Git.
- Data access logging: The system records who accessed a piece of data, from where, and in what context (e.g., if it was shown in a list or form). This provides full auditability of data usage and consultation.

## Architecture Overview

SaltOS4 follows a layered and declarative architecture designed to separate responsibilities clearly between frontend, backend, configuration, and data persistence.

The system operates across four main layers:

### Client Layer (SPA)

The frontend is a Single Page Application (SPA) written in JavaScript and located in `web/`.

- `core.js` provides low-level utilities (AJAX, DOM helpers, error handling).
- `app.js` manages UI logic, navigation, layout, and interaction.
- Additional modules (auth, form, filter, etc.) extend functionality.
- A Service Worker (`proxy.js`) intercepts network requests to provide caching, offline support, and request queueing.

All user interactions eventually result in REST-style requests to the backend.

### API Layer (Execution Engine)

The backend is implemented in PHP under `api/`.

- `index.php` acts as the main entry point.
- Autoloaded modules provide core services (database, permissions, logging, tokens, etc.).
- Action modules (`action/*.php`) dispatch REST or CLI requests.
- The same execution path supports both HTTP and CLI access.

Requests follow this simplified lifecycle:

- Request received (HTTP or CLI)
- Token validation (if required)
- Permission validation
- Action dispatch
- Response serialization (JSON)

### Declarative Application Layer

Applications are defined declaratively using:

- `manifest.yaml` → metadata and permissions
- `dbschema.xml` → database structure
- `dbstatic.xml` → static data
- `*.yaml` or `*.xml` → UI definitions

For YAML-based apps:

- YAML is transformed into XML dynamically.
- The generated XML is cached for performance.
- The execution engine processes XML definitions to render UI and perform actions.

This approach enables rapid development without writing boilerplate controllers or views.

### Data & Persistence Layer

SaltOS4 supports:

- MariaDB/MySQL (with optional Mroonga full-text indexing)
- SQLite (lightweight deployments)

Schema management is automatic:

- `dbschema.xml` definitions are compared with the live database.
- Differences are applied automatically.
- No manual migration scripts are required.

Versioning, logging, indexing, and feature modules (`has_*`) extend the data layer transparently.

### Cross-Cutting Concerns

Several features operate across all layers:

- Token-based authentication (HTTP and CLI)
- Ownership and permission control
- Version tracking with blockchain-style integrity
- Access logging
- Automatic schema synchronization
- Offline support via Service Worker

### Design Principles

SaltOS4 is built around the following principles:

- Declarative over imperative
- Convention over configuration
- Automatic synchronization of schema and metadata
- Unified execution model (HTTP and CLI share the same engine)
- Modular, extensible app architecture
- Minimal boilerplate for CRUD applications

This architecture allows SaltOS4 to function both as a rapid application framework and as a structured business application platform.

## Project Structure

The root directory of SaltOS4 is organized as follows:

- `README.md`: Provides an overview and quick-start instructions for the project.
- `LICENSE.md`: Text of the open-source license under which SaltOS4 is released.
- `CONTRIBUTING.md`: Setup steps, Docker profiles, coding standards and project structure for contributors.
- `CHANGELOG.md`: Notable changes of each release, with their upgrade notes.
- `SECURITY.md`: Security policy, supported versions and how to report a vulnerability.
- `AGENTS.md`: Entry point for the AI agents, with the index of the `agents/` directory.
- `agents/`: Technical documentation in markdown, one file per topic, read by the AI agents and joined to build this developer manual.
- `makefile`: Automates repetitive development tasks, such as generating documentation using the scripts in `scripts/`.
- `code/`: Contains the full source code of the system, split into backend (PHP) and frontend (JavaScript) modules.
- `docs/`: Documentation files in `.t2t` format, generated from the code comments and from `agents/`, and their `.pdf` outputs (not stored in the repository).
- `scripts/`: Collection of PHP utilities that extract documentation from code comments, produce `.t2t`, `.pdf`, or `.html` outputs and more...
- `ujest/`: JavaScript unit tests using Jest.
- `utest/`: PHP unit tests using PHPUnit.
- `audit/`: isolated HTTP integration tests for SQLite and MariaDB using PHPUnit.

This structure keeps the system cleanly separated between source code, documentation, automation, and testing components.

## Code Directory

The `code/` directory contains the source code and runtime data of SaltOS4, structured as follows:

- `api/`: Backend core written in PHP. Handles REST endpoints, internal services, and logic.
- `apps/`: Application modules. Each app includes its own backend, frontend, and configuration (PHP, JS, XML), plus an optional `lib/` for its own vendored third-party dependencies (e.g. `apps/emails/lib/mailmimeparser`, `apps/certs/lib/fpdi`) - parallel to `api/lib/` but scoped to that one app.
- `data/`: Stores persistent and temporary data generated by the system, such as files, images, downloaded or sent emails, cache, and temp files.
- `public/`: The only directory published by the web server, generated by `make web` or `make devel`, with the bundles of the client, the link to the entry point of the API and links to the public files of `web/` and `apps/`.
- `web/`: Frontend sources - JavaScript, CSS, images and libraries - of the browser interface, they work as is in the development mode.

This structure supports both application logic and data flow across the SaltOS4 system.

## Data Directory

SaltOS4 stores runtime and persistent data under the `data/` directory. This folder contains several subdirectories used for caching, file storage, logging, and background task management. It is essential for the proper operation of the system.

- `cache/`: Stores cached data to improve performance.
- `cron/`: Contains execution records and temporary files for scheduled tasks.
- `files/`: Persistent file storage used by applications.
- `inbox/`: Incoming data such as fetched emails.
- `logs/`: Application and system logs.
- `outbox/`: Outgoing data, such as email messages.
- `temp/`: Temporary files used during various operations.
- `trash/`: Items marked as deleted but not permanently removed.
- `upload/`: Staging area for newly uploaded files before they are processed.

Make sure this directory is writable by the web server and CLI user.
