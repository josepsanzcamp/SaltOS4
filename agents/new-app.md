# How to Add a New App

This example installs a standalone app with three files in `code/apps/myapp/xml/`. If you received a ZIP with paths beginning with `code/apps/`, extract it at the project root and check the paths before setup. Avoid overwriting existing apps.

## Create the App Folder

Inside code/apps/, create a new folder with the app name, e.g. myapp/. This folder will contain:

- php/: backend PHP logic (optional).
- js/: frontend JavaScript logic (optional).
- xml/: configuration files like manifest.yaml and optionally dbschema.xml, dbstatic.xml.
- locale/: translations (optional).

## Define the Manifest

Create `xml/manifest.yaml`. Check the ID, codes, table and dashboard space against the installed apps. Here we assume ID 9000 and rows 19 to 21 are free. Choose an unused ID and follow the Dashboard chapter (`agents/dashboard.md`) to place the group and button. To reuse an existing group, omit the `groups` section and use its code in `group`. Keep the app's own layout.

```
groups:
    - active: 1
      code: examples
      name: Examples
      description: Example applications
      position: 10
      color: info
      layout: "0,19,4,2"

apps:
    - id: 9000
      active: 1
      group: examples
      code: myapp
      name: My App
      description: My new application
      position: 1
      color: info
      icon: people
      layout: "0,21,1,1"
      table: app_myapp
      field: name
      has_control: 1
      has_version: 1
      has_log: 1
      perms: main,menu,help,create,list*,view*,edit*,delete*
      folder: myapp
```

Declare the `help` permission in every app with a screen: the navbar shows the Help item, and without the permission the help is denied (`make audit file=denials` checks it).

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

Nothing must be linked by hand: `code/api/apps` and `code/api/data` are links of the repository to `../apps` and `../data`, and `code/public/api/index.php` is a link to `code/api/index.php`, that finds the API next to `public`. When the app has public files (`js/`, `css/`, ...), run `make web` or `make devel` to publish them in `code/public/apps/`, the only part of the apps that the browser can reach.

## Run Database Setup

From the project root, run `make setupsqlite` first only for a fresh SQLite installation. Keep the configured engine on an existing instance. Register the app and apply its schema on the target instance with:

```
make setuponly
```

## Assign Permissions

On a new installation the setup gives all the permissions to the admin user and the admin group, on an existing one they must be granted in the permissions of the Users or Groups apps. Never write these permissions with SQL.

## Test the App

For a local test in a development checkout, run these commands from the project root and open `http://127.0.0.1:8080/` in a browser.

```
cd code
php -S 127.0.0.1:8080 -t public ../scripts/router.php
```

Sign in with a user who has menu access. Verify that the dashboard loads and open the app from its button. Check that:

- Lists and forms load correctly.
- Data can be inserted, updated, and deleted.
- Permissions are enforced.
- After reloading, saved values and translated option labels agree in the list and form.
