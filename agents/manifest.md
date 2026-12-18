# Manifest Files

The `manifest.yaml` file defines the metadata and registration details for each SaltOS4 application. It is a declaration file that the system reads to know how to display, categorize, and enable the app. Its use makes the system modular and extensible.

Each folder of `apps/` has its `xml/manifest.yaml`, that can declare several apps, as the `crm` folder with the customers, the leads, the quotes and the meetings.

## General Structure

The general structure of the file is as follows:

```
groups:
    - active: 1|0
      code: group_code
      name: Group Name
      description: Description
      position: number
      color: color
      layout: "x,y,w,h"

apps:
    - id: number
      active: 1|0
      code: app_code
      name: App Name
      description: Description
      group: group_code
      position: number
      color: color
      icon: icon
      layout: "x,y,w,h"
      table: main_table
      field: main_field
      subtables: alias:table(foreign_key),...
      has_index: 1|0
      has_control: 1|0
      has_version: 1|0
      has_files: 1|0
      has_notes: 1|0
      has_log: 1|0
      perms: "*"
      allow: 1
      deny: 0
      folder: folder_name

widgets:
    - active: 1|0
      code: widget_code
      name: Widget Name
      description: Description
      app: app_code
      layout: "x,y,w,h"
```

The `groups` and `widgets` nodes are optional, and the groups defined in different files are merged.

Before adding or enabling groups, apps or widgets, read the Dashboard chapter (`agents/dashboard.md`) to choose their layouts.

## Groups (<group>)

- **Identity:**
  - `active`: 1 (active), 0 (inactive).
  - `code`: unique identifier.
  - `name`: display name.
  - `description`: visible description.

- **Visual (optional):**
  - `position`: order number (lower appears first).
  - `color`: name of the colors vocabulary (see Colors).
  - `layout`: position and size of the group in the grid of the dashboard, as `x,y,w,h`.

Note: All visual attributes are optional; if not defined, they are not applied. A group, app or widget without `layout` is not shown in the dashboard.

## Apps (<app>)

- **Identity:**
  - `id`: unique numeric identifier.
  - `active`: 1 (active), 0 (inactive).
  - `code`: internal code (used in URLs, API, etc.).
  - `name`: display name.
  - `description`: short description.

- **Visual (optional):**
  - `group`: group code it belongs to.
  - `position`: order within the group (lower appears first).
  - `color`: name of the colors vocabulary (see Colors), the same as the group's.
  - `icon`: name of the icon of the app in the icons vocabulary (see Icons), shown in the menu of the navbar.
  - `layout`: position and size of the button of the app in the grid of the dashboard, as `x,y,w,h`.

- **Data:**
  - `table`: main associated table.
  - `field`: representative field or computed string.
  - `subtables`: related subtables (alias:table(foreign_key),...)
  - `folder`: folder of the app inside `apps/`, used to resolve the app files.

- **Feature Modules:**
  - `has_index`: enables the full-text search (creates an index table, with the Mroonga engine when MariaDB has it).
  - `has_control`: enables ownership and sharing control.
  - `has_version`: enables version control (with a hash chain).
  - `has_files`: enables files management.
  - `has_notes`: enables notes management.
  - `has_log`: enables data access logging.

- **Permissions:**
  - `perms`: list of permissions (comma-separated or using `*` as wildcards).
  - `allow`: 1 to force global access.
  - `deny`: 1 to force global denial.

Notes:

All visual attributes are optional; if not defined, they are not applied. New apps with the `menu` permission should define `layout`, or they have no button in the dashboard.

If the permission refers to a permission code without an `owner` (e.g., `main`, `menu`, `create`), you can simply write the code as is.

For permission codes that support ownership (like `list`, `view`, `edit`, `delete`), you must specify the full code by combining the permission and the owner (e.g., `viewall`, `viewuser`, `viewgroup`), or use a wildcard (e.g., `view*`) to include all ownership levels.

Example:

- `main,create,viewall` (valid)
- `view` (invalid → must be `viewall`, `viewuser` or `viewgroup`, or use `view*`)

Using wildcards (e.g., `view*`) is common to grant all ownership levels.

## Widgets (<widget>)

The `widgets` node declares the widgets of the dashboard provided by the apps:

- `active`: 1 (active), 0 (inactive).
- `code`: identifier of the widget.
- `name` and `description`: texts of the widget.
- `app`: code of the app that provides it.
- `layout`: position and size of the widget in the grid of the dashboard, as `x,y,w,h`.

## Permission System

SaltOS4 defines standard permissions in `tbl_perms`:

| Code   | Owner  | Name                                |
|---|---|---|
| main   |        | Main access                         |
| menu   |        | Show in menu                        |
| create |        | Create records                      |
| widget |        | Show widget                         |
| action |        | Execute action                      |
| config |        | Configure app                       |
| help   |        | Show help                           |
| info   |        | Info feature                        |
| list   | user   | List only user records              |
| list   | group  | List user and group records         |
| list   | all    | List all records                    |
| view   | user   | View details only user records      |
| view   | group  | View details user and group records |
| view   | all    | View details all records            |
| edit   | user   | Modify only user records            |
| edit   | group  | Modify user and group records       |
| edit   | all    | Modify all records                  |
| delete | user   | Delete only user records            |
| delete | group  | Delete user and group records       |
| delete | all    | Delete all records                  |

`allow: 1` forces global access; `deny: 1` globally denies access.

Permissions codes with an `owner` require specifying the permission together with the owner.
For example, instead of `view`, use `viewall`, `viewgroup` or `viewuser`.

Wildcards like `view*` are supported to include all ownership levels at once.

Simple permission codes (those without owner) like `main`, `menu`, `create` can be used directly.

## Feature Modules

The feature modules (`has_*`) add extra functionality:

- `has_index`: automatically creates a full-text index table, using Mroonga as a storage engine when MariaDB has it, enabling high-performance searches without external services like Elasticsearch. This index includes not only the fields of the app's main table but also any defined subtables, as well as related files and notes for each record. The system keeps the index automatically updated on each data change, ensuring consistent and up-to-date search results across all linked information.

- `has_control`: enables the ownership and sharing control module, adding metadata to each record to store the creator’s `user_id`, `group_id`, and optional lists of additional users and groups with whom the record is shared. It also tracks a creation timestamp. This module allows precise control over who owns and who can access each record at the user and group level, used by the owner levels of the permissions (`user`, `group` and `all`).

- `has_version`: enables automatic version control for the app. Every change to a record is stored as a delta in a dedicated version table, preserving the full history of modifications over time. Each version stores a hash of the previous one, so the integrity checks detect any change made outside SaltOS4. The user interface automatically includes a button on each record’s detail view to access and review the version history, showing who made each change, what was changed, and when.

- `has_log`: activates access and query logging for the app, creating a log table that records every read, write, update, or delete operation performed on the app’s data. This provides complete traceability of data access for auditing purposes. Like `has_version`, a button is automatically added to the record detail view to allow users to consult the access log for each record, showing who accessed the data, from where, and when.

- `has_files`: automatically adds the SaltOS4 file module to the app. This creates an additional table to store files related to each record in the app’s main table. It also automatically updates the user interface to include:
  - a button to upload new files on create and edit screens,
  - a table showing attached files on view and edit screens.
  This functionality is integrated into the core system so that any app enabling `has_files` gains built-in file upload, management, and display features without needing extra development.

- `has_notes`: similar to `has_files`, but for notes. It creates a notes table linked to the main table and automatically adds UI elements to allow adding new notes and displaying all notes associated with each record on relevant screens. Like `has_files`, this module is pre-integrated into the core and ready for any app that enables it.

## Special Cases

- Apps without `group`: e.g., `login` (embedded or functional apps).
- Apps without `table` and `field`: e.g., `login`, `dashboard`, `certs` (use backend functions).
- Groups defined in different files are globally merged.
- If visual attributes are not defined → no effect (equivalent to null), and an item without `layout` is not shown in the dashboard.

## Example

From the `manifest.yaml` files of the `users`, `crm` and `emails` folders:

```
groups:
    - active: 1
      code: crm
      name: CRM
      description: Customer Relationship Management
      position: 1
      color: success
      layout: "0,0,4,2"

apps:
    - id: 1
      active: 1
      code: login
      name: Login
      description: Login screen
      perms: main
      allow: 1
      deny: 0
      folder: users

    - id: 50
      active: 1
      code: customers
      name: Customers
      description: Customers management
      table: app_customers
      field: name
      has_index: 1
      has_control: 1
      has_version: 1
      has_files: 1
      has_notes: 1
      has_log: 1
      perms: "*"
      group: crm
      position: 1
      color: success
      icon: people
      layout: "0,2,1,1"
      folder: crm

widgets:
    - active: 1
      code: last_n_emails
      name: Last emails
      description: Shows the latest received or sent emails
      app: emails
      layout: "0,4,4,8"
```

## Usage Notes

- Groups and apps are ordered by `position` ascending; within the same position, alphabetically.
- Visual attributes are optional; if not defined they have no effect and only affect the UI appearance, not backend logic.
- `perms` supports `*` and wildcards (e.g., `view*`), the `perms` attribute controls what actions are available (e.g., `main, create, viewall, editall, deleteall`) or can be set to `*` for full access.
- The setup (`make setuponly` or `php api/index.php setup`) reads all the `manifest.yaml` files and stores them in the `tbl_apps*` tables, so a change of a manifest needs a new setup.
- Disabling an app (`active: 0`) will hide it from UI but preserve its data in the database.
- Subtables help link detailed records like line items or attachments and are used for indexing relationships.
- Apps without `group` or without `table`/`field` are valid depending on their function (e.g., embedded apps like `login` or `dashboard`) and may fetch data directly through backend functions instead of database queries.
- Feature modules activated via `has_*` automatically create and manage their corresponding tables and features.
- `has_index` enables full-text indexing, using Mroonga when MariaDB has it, for high-performance searches without external services like Elasticsearch.
- `has_version` enables automatic version control, storing each change as a delta in a version table, with a hash chain that detects changes made outside SaltOS4.
- `has_control` adds ownership metadata (user_id, group_id, sharing) and timestamps for each record.
- `has_files` and `has_notes` add UI elements and storage for user-uploaded files and notes.
- `has_log` creates a log table to register access and queries for the app, providing traceability.
- For permissions requiring ownership, you must specify the full code (e.g., `viewall` instead of `view`), or use a wildcard (e.g., `view*`).

This manifest system makes SaltOS4 highly modular and easy to extend.
