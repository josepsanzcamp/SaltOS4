# Database

## Data Model using dbschema.xml

Each application in SaltOS4 can define its own database schema through a `dbschema.xml` file located in the `xml/` folder. This file describes the required tables, fields, types, indexes, and relationships.

There is also a central file (`api/xml/dbschema.xml`) that defines the **core system tables** used by SaltOS4, including:

- tbl_apps, tbl_perms, tbl_users_apps_perms, tbl_groups_apps_perms: permissions per user and group.
- tbl_uploads: temporary uploaded files.
- tbl_cron: log of scheduled tasks.
- tbl_push: push notifications.
- tbl_trash: deleted records.

### Structure of dbschema.xml

A typical `dbschema.xml` file includes:

- `<table>`: Defines a database table.
  - `name`: Table name.

- `<fields>`: Contains `<field>` entries:
  - `name`: Column name.
  - `type`: SQL type (supports MySQL and SQLite variants), the apps use `INTEGER`, `BIGINT`, `VARCHAR(255)`, `TEXT`, `MEDIUMTEXT`, `FLOAT`, `DECIMAL(9,2)`, `DATE` and `DATETIME`.
  - `pkey`: Marks the primary key if `true`, each table needs the field `id` with `type="INTEGER" pkey="true"`.
  - `fkey`: The field stores the `id` of a row of the table named here.
  - `null`: `false` to forbid the NULL values.
  - `default`: Default value of the field, the existing rows get it when the field is added.
  - `password`: `true` when the field stores a password, the versions keep a hash of its value instead of the value, a HMAC-SHA256 with a key derived from the `server/cryptkey`, the same hash while the password does not change. With the `server/cryptkey` of the config, the inserts and updates store it encrypted, and the code that uses it calls `password_decrypt()` (see the install chapter).

- `<indexes>` (optional): Contains `<index>` entries listing:
  - `fields`: Comma-separated list of fields in the index.

### Example

Example (trimmed here for brevity, see full XML files in repository):

```
<table name="app_taxes">
    <fields>
        <field name="id" type="INTEGER" pkey="true"/>
        <field name="name" type="VARCHAR(255)"/>
        <field name="description" type="TEXT"/>
        <field name="value" type="FLOAT"/>
        <field name="active" type="INTEGER"/>
        <field name="default" type="INTEGER"/>
    </fields>
</table>
```

A taxes table might include:

- Primary key id (integer).
- Fields like name (varchar), description (text), value (float), active (integer), and default (integer).
- No special indexes beyond the primary key (unless defined explicitly).

### Automatic Schema Management

SaltOS4 automatically reads the `dbschema.xml` definitions and compares them against the live database. If it detects changes (new fields, indexes, tables), it applies the required SQL commands **automatically** to synchronize the schema.

This means:

- Developers do **not** need to write migration scripts.
- Admins do **not** need external tools (like phpMyAdmin).
- Schema updates happen transparently during deployment or app installation.

### System-Wide and App-Specific Schemas

- The **system-wide schema** (`api/xml/dbschema.xml`) defines shared tables.
- Each **app-specific schema** (`apps/<app>/xml/dbschema.xml`) defines tables used only by that app.

The system merges both to build the complete data model.

### Benefits of dbschema.xml

- Guarantees consistency across MySQL and SQLite setups.
- Acts as the single source of truth for the data structure.
- Enables automatic upgrades without manual SQL.
- Simplifies building custom apps with tailored tables.
- Prevents schema drift between environments.

### Complement: dbstatic.xml

SaltOS4 also uses a `dbstatic.xml` file to define **static data** (preloaded values), like the default permissions. The apps, their groups and their permissions are registered with the same mechanism from the `manifest.yaml` files, and the setup creates the admin user and the admin group.

Together, `dbschema.xml`, `dbstatic.xml` and the manifests allow SaltOS4 to fully bootstrap a new installation, ensuring it is immediately usable after setup.

## Static Data using dbstatic.xml

The file `dbstatic.xml` defines static records that are inserted into the database during system initialization, and synchronized again each time that the file changes. These values are essential for SaltOS4 to operate correctly.

The core file `api/xml/dbstatic.xml` defines only the table `tbl_perms`, with the available permissions like `main`, `create`, `widget`, `action`, etc., and their optional ownership levels (`user`, `group`, `all`).

The rest of the initial data does not come from this file:

- The registered applications, their groups and the permission-to-application assignments come from the `manifest.yaml` files, that are loaded with the same mechanism.
- The admin user, the admin group and their permission grants are created by the setup.

All this data is loaded by the `make setuponly` and `make setupall` targets.

Each `<row>` inside `<table>` specifies a record to insert, using attributes like `id`, `code`, `name`, `owner`, and `active`.

This static data ensures consistent behavior across installations and is critical to bootstrapping the system correctly.

## Pitfalls

- **Multi-database SQL.** MySQL/MariaDB and SQLite are the supported deployment targets; PostgreSQL and MSSQL drivers also ship (`code/api/php/database/pdo_{mysql,sqlite,pgsql,mssql}.php`) but for targeted integration work, not general deployment. Never write engine-specific SQL inline: `parse_query()` (`code/api/php/autoload/sql.php`) strips or keeps fragments wrapped in `/*MYSQL*/ ... /*SQLITE*/ ... /*PGSQL*/ ... /*MSSQL*/ ...` comment blocks depending on the active driver, put engine-specific SQL there, not in plain string concatenation.
