# How to Add a New App

Adding a new app in SaltOS4 involves several steps that combine both backend and frontend configuration.

## Create the App Folder

Inside code/apps/, create a new folder with the app name, e.g. myapp/. This folder will contain:

- php/: backend PHP logic (optional).
- js/: frontend JavaScript logic (optional).
- xml/: configuration files like manifest.yaml and optionally dbschema.xml, dbstatic.xml.
- locale/: translations (optional).

## Define the Manifest

Create xml/manifest.yaml inside the app folder. This file declares the app to the system, specifying:

- Unique id (check unused IDs in existing manifests).
- code, name, description.
- Associated group (like crm, sales, etc).
- Main table, field, and optional subtables.
- Flags like has_index, has_control, has_version, etc.
- Required permissions (perms).

Example:

```
apps:
    - id: 100
      active: 1
      group: crm
      code: myapp
      name: My App
      description: My new application
      table: app_myapp
      field: name
      perms: main,menu,create,list*,view*,edit*,delete*
```

## Define the Database Schema

Create xml/dbschema.xml to declare the app's database tables. SaltOS4 will read and apply this schema automatically.

Example for a simple table:

```
<root>
    <tables>
        <table name="app_myapp">
            <fields>
                <field name="id" type="INTEGER" pkey="true"/>
                <field name="name" type="VARCHAR(255)"/>
                <field name="description" type="TEXT"/>
                <field name="active" type="INT(11)"/>
            </fields>
        </table>
    </tables>
</root>
```

## Define the Static Data (Optional)

Use xml/dbstatic.xml if the app needs initial records (like predefined types or statuses).

## Add the Application Definition

For a YAML-based app, create a file like xml/myapp.yaml to define the screens, forms, and lists.

Example:

```
app: myapp
require: apps/common/php/default.php
template: apps/common/xml/default.xml
indent: true
screen: type2modal
col_size: 6
dropdown: false
list:
    - [name, text, Name]
    - [active, boolean, Active]
form:
    - [name, text, Name]
    - [description, textarea, Description]
    - [active, switch, Active]
attr:
    name:
        required: true
        autofocus: true
    description:
        required: true
```

## Publish the Public Files

Nothing must be linked by hand: `code/api/apps` and `code/api/data` are links of the repository to `../apps` and `../data`, and `code/web/api/index.php` jumps to `code/api/index.php`. When the app has public files (`js/`, `css/`, ...), run `make web` or `make devel` to publish them in `code/web/apps/`, the only part of the apps that the browser can reach.

## Run Database Setup

Apply the new schema and static data:

```
make setuponly
```

## Assign Permissions

On a new installation the setup gives all the permissions to the admin user and the admin group, on an existing one they must be granted in the permissions of the Users or Groups apps. Never write these permissions with SQL.

## Test the App

Navigate to the app from the SaltOS4 interface and check that:

- Lists and forms load correctly.
- Data can be inserted, updated, and deleted.
- Permissions are enforced.

This structured process ensures the new app integrates smoothly with the SaltOS4 framework and follows its conventions.
