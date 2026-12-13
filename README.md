<div align="center">

# SaltOS 4

### A Modular ERP/CRM Suite, Extensible Declaratively in YAML/XML
**Ready-to-use business apps - and the framework to build your own**

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE.md)
[![PHP](https://img.shields.io/badge/PHP-8.2%20to%208.6-777BB4.svg)](https://www.php.net/)
[![Release](https://img.shields.io/github/v/release/josepsanzcamp/SaltOS4)](https://github.com/josepsanzcamp/SaltOS4/releases/latest)
[![Demo](https://img.shields.io/badge/Demo-Live-success)](https://demos.saltos.org/)
[![Docs](https://img.shields.io/badge/Docs-9%20PDFs-orange)](https://github.com/josepsanzcamp/SaltOS4/tree/master/docs)

[**🚀 Try Demo**](https://demos.saltos.org/) • [**📖 Documentation**](https://github.com/josepsanzcamp/SaltOS4/tree/master/docs) • [**💬 Discussions**](https://github.com/josepsanzcamp/SaltOS4/discussions) • [**📝 Changelog**](CHANGELOG.md)

</div>

---

## 🎯 The Problem

Building custom business applications is expensive and slow:
- Traditional development: months of work for a basic business application.
- Proprietary enterprise platforms: high recurring licensing costs and vendor lock-in.
- Customizing platforms: expensive and complex.
- No-code tools: limited power for complex business logic.

## ✨ The Solution

**Start with the built-in apps (CRM, sales, purchases, HR, emails) and extend them, or define new ones, declaratively in YAML/XML.** SaltOS 4 automatically generates:
- ✅ REST API with authentication and permissions
- ✅ Responsive web UI (desktop + mobile)
- ✅ Tamper-evident version history using cryptographic hash chains
- ✅ Multi-language support (EN/ES/CA)
- ✅ Progressive Web App with offline support
- ✅ PDF generation from templates
- ✅ Full-text search indexing
- ✅ Configurable dashboards and widgets

### Example: CRM App Definition

```yaml
# code/apps/crm/xml/customers.yaml
app: customers
require: apps/common/php/default.php
template: apps/common/xml/default.xml

list:
    - [name, text, Name]
    - [code, text, Tax ID]
    - [city, text, City]
    - [active, boolean, Active]

form:
    - [name, text, Name]
    - [code, text, Tax ID]
    - [email, text, Email]
    - [phone, text, Phone]
    - [notes, textarea, Notes]
    - [type_id, select, Type]

select:
    - [type_id, app_customers_types]

attr:
    name:
        required: true
    notes:
        height: 5em
```

Plus **database schema** (`dbschema.xml`) and **app manifest** (`manifest.yaml`).
👉 [See complete CRM example](https://github.com/josepsanzcamp/SaltOS4/tree/master/code/apps/crm/xml)

**You automatically get:**
- ✅ Full REST/JSON API (`app/customers/list`, `app/customers/view/123`, ...)
- ✅ Responsive web UI with search, filters and pagination
- ✅ Create, edit and delete forms with validation
- ✅ Version history with hash-chain integrity verification
- ✅ File attachments and notes
- ✅ User and group permission management
- ✅ Full-text search indexing

---

## 📐 How Apps Are Structured

Every SaltOS app combines three main declarative definitions:

<table>
<tr>
<td width="33%">

**1. UI Definition**
`customers.yaml`

```yaml
app: customers

list:
  - [name, text, Name]
  - [email, text, Email]

form:
  - [name, text, Name]
  - [email, text, Email]
```

Defines list views, forms and field types.

</td>
<td width="33%">

**2. Database Schema**
`dbschema.xml`

```xml
<table name="app_customers">
  <fields>
    <field name="id"
           type="INTEGER"
           pkey="true"/>
    <field name="name"
           type="VARCHAR(255)"/>
    <field name="email"
           type="VARCHAR(255)"/>
  </fields>
</table>
```

Defines tables, fields and relationships.

</td>
<td width="33%">

**3. App Manifest**
`manifest.yaml`

```yaml
apps:
    - id: 50
      code: customers
      name: Customers
      table: app_customers
      has_version: 1
      has_files: 1
      has_notes: 1
```

Registers the app and its metadata and features.

</td>
</tr>
</table>

Applications can also include PHP and JavaScript for custom business logic and client-side behaviour.

### What Gets Automatically Provided

| Component | Definition | Result |
|-----------|------------|--------|
| **REST API** | YAML + Schema | Application endpoints (`app/customers/list`) |
| **Web UI** | YAML + Render | Lists, forms and screens |
| **Database** | Schema | Automatic schema updates |
| **Search Index** | Manifest | Full-text indexing |
| **Version History** | Manifest | Tamper-evident change history |
| **File Management** | Manifest | Attachment management |
| **Permissions** | Manifest | User and group access control |

[📖 Learn more in the Developer Guide](https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/docs/devel.pdf)

---

## 🔥 Key Features

### For Developers
- **🚀 Declarative Development**: define applications declaratively instead of implementing every CRUD operation manually.
- **🏗️ Automatic Schema Updates**: database structures are maintained from XML definitions.
- **🔐 Tamper-Evident Versioning**: changes are recorded in a cryptographic hash chain.
- **📱 PWA Support**: offline support with service worker caching and request queueing.
- **🎨 Independent UI Renders**: Material Design 3 and Bootstrap implementations share the same application logic.
- **🧪 Automated Testing**: PHPUnit and Jest.
- **🌍 Multi-Database**: MySQL/MariaDB and SQLite are the supported deployment targets. PostgreSQL and MSSQL drivers are also included for targeted integration work rather than general deployment.

### For Businesses
- **💰 Zero Licensing Costs**: MIT open source.
- **🔒 Self-Hosted**: your data stays on your servers.
- **📊 Auditability**: actions are recorded with user and timestamp information.
- **🌐 Multilingual**: built-in internationalization with YAML catalogs.
- **📄 PDF Generation**: templates for invoices and reports.
- **🔄 Import/Export**: CSV, Excel (XLS/XLSX/ODS), XML, JSON and EDI.

---

## 🎨 User Interface

SaltOS 4 includes two independent frontend renders. Both use the same application definitions and business logic, while providing different visual implementations.

### Material Design 3 - Default Render

Material Design 3 is the primary visual design system of SaltOS 4.

The Material render is implemented natively within SaltOS, using dedicated CSS and JavaScript modules. It is not a Bootstrap theme or a compatibility layer on top of Bootstrap.

Its main characteristics include:
- Material Design 3 color roles and design tokens.
- Light and dark color schemes.
- Twelve color themes with generated tonal palettes.
- Material Symbols iconography.
- Atkinson Hyperlegible typography.
- Dedicated components for navigation, forms, buttons, tables, dialogs, overlays and widgets.
- Responsive layouts and application screen presets.

The theme generation process uses Google's `material-color-utilities` library at build time. The generated theme definitions are included in SaltOS; the utility library is not required by the runtime.

### Bootstrap - Alternative Render

SaltOS also retains a separate Bootstrap 5 render.

It provides an alternative implementation of the same application interface and allows existing installations to continue using the Bootstrap visual system.

The two renders are built independently:

| Feature | Material | Bootstrap |
|---------|----------|-----------|
| Design system | Material Design 3 | Bootstrap 5 |
| CSS implementation | Native SaltOS CSS | Bootstrap CSS |
| JavaScript components | Native SaltOS modules | Bootstrap-based modules |
| Application definitions | Shared | Shared |
| Business logic | Shared | Shared |

The selected render is controlled by `code/web/index.html`, which points to the corresponding HTML entry point (`material.html` or `bootstrap.html`).

Material is the default selection for new builds. Existing instances can retain their selected render.

---

## 📸 Screenshots

The following automated screenshots currently document the alternative Bootstrap render. They are retained as a reference for that implementation; the default Material 3 interface should be represented by dedicated Material screenshots.

<table>
  <tr>
    <td><img src="https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/ujest/snaps/test-screenshots-js-screenshots-users-login-1-snap.png" alt="Login"/></td>
    <td><img src="https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/ujest/snaps/test-screenshots-js-screenshots-dashboard-dashboard-en-us-light-1-snap.png" alt="Dashboard"/></td>
    <td><img src="https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/ujest/snaps/test-screenshots-js-screenshots-sales-invoices-view-100-en-us-light-1-snap.png" alt="Invoices"/></td>
    <td><img src="https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/ujest/snaps/test-screenshots-js-screenshots-sales-invoices-create-en-us-light-1-snap.png" alt="Invoice form"/></td>
  </tr>
  <tr>
    <td><img src="https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/ujest/snaps/test-screenshots-js-screenshots-emails-emails-view-100-en-us-light-1-snap.png" alt="Emails"/></td>
    <td><img src="https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/ujest/snaps/test-screenshots-js-screenshots-emails-emails-create-en-us-light-1-snap.png" alt="Email form"/></td>
    <td><img src="https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/ujest/snaps/test-emails-js-app-emails-action-help-1-snap.png" alt="Help"/></td>
    <td><img src="https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/ujest/snaps/test-emails-js-app-emails-action-about-1-snap.png" alt="About"/></td>
  </tr>
  <tr>
    <td><img src="https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/ujest/snaps/test-screenshots-js-screenshots-emails-emails-view-100-en-us-dark-1-snap.png" alt="Emails"/></td>
    <td><img src="https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/ujest/snaps/test-screenshots-js-screenshots-emails-emails-view-viewpdf-100-en-us-dark-1-snap.png" alt="PDF"/></td>
    <td><img src="https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/ujest/snaps/test-screenshots-js-screenshots-crm-customers-edit-100-en-us-dark-1-snap.png" alt="Customers"/></td>
    <td><img src="https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/ujest/snaps/test-screenshots-js-screenshots-crm-meetings-view-viewpdf-100-en-us-dark-1-snap.png" alt="PDF"/></td>
  </tr>
</table>

---

## 🚀 Quick Start

### Try the Demo (No Installation)

👉 **[https://demos.saltos.org/](https://demos.saltos.org/)**
- Username: `admin`
- Password: `admin`

Each visitor gets an isolated SQLite-based instance, similar to the `devel` Docker profile.

### Local Installation

```bash
# 1. Clone repository
git clone https://github.com/josepsanzcamp/SaltOS4.git
cd SaltOS4

# 2. Create instance
mkdir instance
cd instance
bash ../scripts/make_instance.sh

# 3. Configure database (SQLite or MySQL)
# Create data/files/config.xml to override the defaults in code/api/xml/config.xml

# 4. Run setup
php api/index.php setup
user=admin php api/index.php setup/common
user=admin php api/index.php setup/certs
user=admin php api/index.php setup/company
user=admin php api/index.php setup/emails
user=admin php api/index.php setup/crm
user=admin php api/index.php setup/hr
user=admin php api/index.php setup/purchases
user=admin php api/index.php setup/sales

# 5. Start web server
php -S 0.0.0.0:8080 -t web ../scripts/router.php

# 6. Validate web server configuration
php api/index.php setup/server http://localhost:8080/api

# 7. Open browser
open http://localhost:8080
```

### Web Server

Only the `web` directory must be published by the web server.

The `api`, `apps` and `data` directories must remain outside the document root. The web client reaches the API through `web/api/index.php`, and only public application files are linked inside `web/apps`.

`scripts/` provides ready-to-adapt configurations:
- `scripts/server.nginx.conf`: nginx with PHP-FPM.
- `scripts/server.apache.conf`: Apache with access to the global configuration.
- `scripts/server.htaccess`: Apache on shared hosting environments.

After changing the web server configuration, validate it with `setup/server`. A `count` of 0 means that no private files are exposed.

### Docker Profiles

SaltOS 4 provides two main runtime Docker profiles:
- `devel`: lightweight development environment using SQLite and the PHP built-in server.
- `server`: production-oriented environment using nginx, PHP-FPM and MariaDB.

Additional profiles are also included for testing and public demo hosting:
- `test`: external services for integration testing (SQL Server, PostgreSQL, GreenMail and Dovecot).
- `demos`: maintainer-only profile used to host isolated demo instances.

### Development with Docker

```bash
make develbuild
make develstart
```

- http://localhost:8080
- Username: `admin`
- Password: `admin`

### Production Server with Docker

```bash
make serverbuild
make serverstart
```

- http://localhost:8080
- Username: `admin`
- Password: `admin`

The containers publish plain HTTP on their port 80, mapped to port 8080 on the host. HTTPS must be provided by an external layer, such as a reverse proxy.

Container management, test and demo profiles, and the complete command reference are documented in [CONTRIBUTING.md](CONTRIBUTING.md).

---

## 🏗️ Architecture

```text
┌────────────────────────────────────────────────────────┐
│                    Web Browser (PWA)                   │
│                                                        │
│       Material Design 3 Render (default)               │
│       Bootstrap Render (alternative)                   │
│                                                        │
│       Vanilla JavaScript · Service Worker              │
└────────────────────────┬───────────────────────────────┘
                         │ REST/JSON
┌────────────────────────▼───────────────────────────────┐
│                     PHP API Layer                      │
│                                                        │
│       Router · Auth · Permissions · Versioning         │
│       Database · Business Logic                        │
└────────────────────────┬───────────────────────────────┘
                         │
┌────────────────────────▼───────────────────────────────┐
│                 Declarative Applications               │
│                                                        │
│       YAML/XML Definitions · PHP · JavaScript          │
│       Shared Application Logic                         │
└────────────────────────┬───────────────────────────────┘
                         │
┌────────────────────────▼───────────────────────────────┐
│                  Database Abstraction                  │
│                                                        │
│                 MySQL/MariaDB · SQLite                 │
└────────────────────────────────────────────────────────┘
```

**Docker profiles:**
Development uses SQLite and the PHP built-in server.
Production uses nginx, PHP-FPM and MariaDB.

MySQL/MariaDB and SQLite are the supported deployment targets. PostgreSQL and MSSQL drivers are included for targeted integration work rather than general deployment.

### Core Technologies

- **Backend**: PHP 8.2-8.6, strict types.
- **Frontend**: Vanilla JavaScript, Material Design 3 render and Bootstrap 5 alternative render.
- **Material Design**: Native SaltOS CSS/JavaScript implementation, Material Symbols and generated color themes.
- **Storage**: PDO database abstraction.
- **Testing**: PHPUnit and Jest.
- **Internationalization**: gettext-style API with YAML catalogs.
- **PDFs**: TCPDF and tc-lib-pdf with XML templates.
- **Excel**: PHPSpreadsheet for import and export.
- **Rich Text**: Jodit Editor.
- **Charts**: Apache ECharts.
- **Code Editing**: CodeMirror.
- **Select Controls**: TomSelect.
- **Dashboard Layouts**: Gridstack.

---

## 📚 Built-In Apps

SaltOS 4 includes ready-to-use business applications:

| App | Description |
|-----|-------------|
| **CRM** | Customers, leads, quotes and meetings |
| **Sales** | Products, invoices, work orders, taxes and payment methods |
| **Purchases** | Suppliers and purchase orders |
| **HR** | Employees and departments |
| **Emails** | POP3/IMAP/SMTP integration, folders and inbox management |
| **Company** | Company profile and settings |
| **Certificates** | Digital certificate management |
| **Dashboard** | Configurable widgets and customizable layouts |
| **Users** | User and group management, permissions |

---

## 🔐 Tamper-Evident Version History

Every change is stored as a new version in a cryptographic hash chain.

```php
// Version 1 (created)
{
    "reg_id": 123,
    "ver_id": 1,
    "user_id": 1,
    "datetime": "2025-01-01 10:00:00",
    "data": {"app_customers": {"123": {"name": "Acme Corp", ...}}},
    "hash": "9f2c..."  // md5 of this version, computed with an empty previous hash
}

// Version 2 (updated - only deltas)
{
    "reg_id": 123,
    "ver_id": 2,
    "user_id": 2,
    "datetime": "2025-01-05 14:30:00",
    "data": {"app_customers": {"123": {"email": "new@acme.com"}}},
    "hash": "4b7e..."  // md5 of this version, including the hash of version 1
}
```

The `data` field is stored serialized and base64-encoded. It is shown decoded here.

**Tamper-evident integrity:** modifying a stored version breaks the hashes of subsequent versions. SaltOS detects and reports integrity violations when the version history is read.

---

## 📖 Documentation

The project includes nine PDF documents. The user manual is available in English, Spanish and Catalan.

- 📘 **User Manual**: [English](https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/docs/user_en_us.pdf) · [Spanish](https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/docs/user_es_es.pdf) · [Catalan](https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/docs/user_ca_es.pdf)
- 🔧 [**Developer Guide**](https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/docs/devel.pdf): architecture and customization.
- 🌐 [**API Reference**](https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/docs/api.pdf): REST endpoints.
- 💻 [**Web Client**](https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/docs/web.pdf): frontend architecture and renders.
- 📦 [**Apps Guide**](https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/docs/apps.pdf): building custom applications.
- 🧪 **Testing**: [PHPUnit](https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/docs/utest.pdf) and [Jest](https://raw.githubusercontent.com/josepsanzcamp/SaltOS4/master/docs/ujest.pdf) guides.

---

## 🤝 Contributing

We welcome contributions!

See [CONTRIBUTING.md](CONTRIBUTING.md) for guidelines and [AGENTS.md](AGENTS.md) for instructions when working with AI coding agents.

### Development Setup

```bash
# Code quality and tests
make test        # phpcs + phpstan + jscs
make utest       # PHPUnit backend tests
make ujest       # Jest frontend tests
```

---

## 📄 License

SaltOS is licensed under the [MIT License](LICENSE.md).

```text
Copyright (c) 2007-2026 Josep Sanz Campderrós
```

SaltOS 4 versions prior to 4.1 were licensed under GPL-3.0. Starting with version 4.1, the project is licensed under MIT.

---

## 💬 Community & Support

- 🌐 **Website**: [saltos.org](https://www.saltos.org)
- 💬 **Discussions**: [GitHub Discussions](https://github.com/josepsanzcamp/SaltOS4/discussions)
- 🐛 **Issues**: [GitHub Issues](https://github.com/josepsanzcamp/SaltOS4/issues)
- 📧 **Email**: josep.sanz@saltos.org

---

## 🙏 Acknowledgments

SaltOS 4 is built on top of excellent open source projects.

**Backend:**
- [TCPDF](https://tcpdf.org/) and [tc-lib-pdf](https://github.com/tecnickcom/tc-lib-pdf): PDF generation.
- [PHPSpreadsheet](https://phpspreadsheet.readthedocs.io/): Excel import/export.
- [PHP EDIFACT](https://github.com/php-edifact/edifact): EDI message parsing.
- [PHPMailer](https://github.com/PHPMailer/PHPMailer): email sending.
- [Symfony YAML](https://symfony.com/components/Yaml): YAML parser.
- [FPDI](https://www.setasign.com/fpdi): PDF manipulation.
- [MailMimeParser](https://github.com/zbateson/mail-mime-parser): email parsing.
- [zxcvbn-php](https://github.com/bjeavons/zxcvbn-php): password strength.
- [html2text](https://github.com/soundasleep/html2text): HTML to text conversion.

**Frontend:**
- [Bootstrap](https://getbootstrap.com/): optional Bootstrap render.
- [Material Design Icons](https://github.com/google/material-design-icons): Material Symbols iconography.
- [Atkinson Hyperlegible](https://brailleinstitute.org/freefont): interface typography.
- [Jodit Editor](https://xdsoft.net/jodit/): rich text editor.
- [Apache ECharts](https://echarts.apache.org/): data visualization.
- [PDF.js](https://mozilla.github.io/pdf.js/): PDF viewer.
- [CodeMirror](https://codemirror.net/): code editor.
- [TomSelect](https://tom-select.js.org/): enhanced select boxes.
- [Interact.js](https://interactjs.io/): drag and drop.
- [Jspreadsheet CE](https://github.com/jspreadsheet/ce): spreadsheet widget.
- [jsTree](https://www.jstree.com/): tree widget.
- [Gridstack](https://gridstackjs.com/): dashboard layout.
- [Material Color Utilities](https://github.com/material-foundation/material-color-utilities): build-time Material 3 color generation.

**Testing:**
- [PHPUnit](https://phpunit.de/): PHP testing framework.
- [Jest](https://jestjs.io/): JavaScript testing framework.

**Full list:** [View all dependencies in checklibs.txt](https://github.com/josepsanzcamp/SaltOS4/blob/master/scripts/checklibs.txt)

---

<div align="center">

**Built with ❤️ by [Josep Sanz Campderrós](https://github.com/josepsanzcamp)**

[⭐ Star this repo](https://github.com/josepsanzcamp/SaltOS4) if you find it useful!

</div>
