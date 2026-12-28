# YAML-based Apps

SaltOS4 allows simple applications to be defined using YAML. This format is ideal for CRUD-style interfaces with a list and a form. Use only the keys, types and attributes of this chapter: an unknown type throws an error when the app is loaded. When an app needs more than this, it must be defined in XML (see the chapter XML-based Complex Apps).

## How it works

A YAML file defines the interface of an app declaratively. It is an intermediate specification that SaltOS4 transforms into an XML file, which is the format actually processed by SaltOS4.

When a YAML-defined app is loaded, SaltOS4 uses the `require` and `template` keys to generate the XML dynamically (`make_app_file()` in `apps/common/php/default.php`). This generated XML is stored in the cache directory and includes a comment line like:

```
<!-- source: apps/crm/xml/customers.yaml -->
```

This comment traces the XML back to its original YAML source. The cache is rebuilt by itself when the YAML or its template changes, so there is nothing to clear after editing an app. Lines starting with `#` are comments in YAML and are ignored by the parser.

## Keys

- `app`: the `code` of the app in its `manifest.yaml`.
- `require` and `template`: always `apps/common/php/default.php` and `apps/common/xml/default.xml`.
- `indent`: `true` to indent the generated XML.
- `screen`: layout of the app, `type2modal` and `type2` (the list in the left column and the register in the right column) are the usual ones, see the table of the layouts in the chapter Screens.
- `col_size`: default width of the form fields, in columns of a row of 12 from the md breakpoint (6 if omitted).
- `dropdown`: `true` to show the actions of each row in a menu, `false` to show them as buttons, `auto` (default) to use the menu only when there are several actions.
- `list`: columns of the list, each one `[field, type, label]`.
- `form`: fields of the form, each one `[field, type, label]`.
- `select`: relations with other tables, used by the `select` and `multiselect` types.
- `options`: fixed lists of values, used by the `options` type.
- `attr`: extra attributes of the form fields.
- `overload`: optional XML file whose nodes are added to the app, as extra actions (a node with the name of an existing node is added as another node, it does not replace it).
- `datefilter`: optional date or datetime field of the table. It adds the From date and Until date fields to the search form, and the list only shows the rows of that range (both dates included, both optional). In a hash route the range is passed as `list/?/date1/2026-11-01/date2/2026-11-30`.

## Types of the list

- `text`: the value as text.
- `select`: the name of the related row, from the `select` section.
- `options`: the label of the value, from the `options` section.
- `boolean`: a green or red icon, true when the value is not 0.
- `hastext`: like `boolean`, true when the field has text.

## Types of the form

- `text`, `integer`, `float`, `color`: one line inputs.
- `date`, `time`, `datetime`: date and time pickers.
- `checkbox`, `switch`: on and off fields, stored as 1 and 0.
- `textarea`: text of several lines.
- `joditeditor`: rich text (HTML).
- `codemirror`: source code (use `mode` in `attr`, such as `json`).
- `select`: one row of another table, from the `select` section.
- `options`: one value of a fixed list, from the `options` section.
- `multiselect`: several rows of another table, stored as their ids separated by commas.
- `newline`: ends the current line of the form, written alone as `- newline`. It injects a `<div>` with `col_type="newline"`, an empty col that uses all the row without adding vertical space.
- `hrline`: horizontal line between groups of fields, written alone as `- hrline`. It injects an `<hr>` with `col_size="xs:12"` and `type="form"`.

## Select section

Each entry is `[field, table, name_field, where]`, the last two are optional:

```
select:
    - [type_id, app_customers_types]
    - [tax_id, app_taxes, name, type=0]
```

- Without `name_field`, SaltOS4 uses the `field` of the manifest of the other app.
- `where` filters the rows offered by the `select` and `multiselect` of the form, not the list.
- When the table belongs to an app, the form only offers the rows that the user can list (`check_sql` with the `list` permission), and the insert and the update reject an id that the user can not list.
- The field of a `select` is an `INTEGER` with `fkey` to the other table, the `fkey` enables the check of the insert and the update. The field of a `multiselect` is a text with the ids, without `fkey`, so only the rows offered are filtered.

## Options section

A list of `[value, label]` pairs per field, without another table. The table stores the value, the list and the form show the label:

```
options:
    priority:
        - [1, Low]
        - [2, Normal]
        - [3, High]
```

The field is usually an `INTEGER` of the `dbschema.xml` with a `default` for the existing rows, and the `value` attribute of the `attr` section sets the initial value of the form.

## Attr section

Attributes per form field, added to the widget of the field:

```
attr:
    name:
        required: true
        autofocus: true
    priority:
        value: 2
    notes:
        col_size: 12
        height: 5em
```

- `required`: the field is mandatory.
- `autofocus`: the field gets the focus when the form opens.
- `value`: initial value in the creation form.
- `placeholder`: example text shown while the field is empty.
- `col_size`: width of the field, from 1 to 12, instead of the default.
- `height`: height of `textarea`, `joditeditor` and `codemirror`, such as `5em`.
- `mode` and `indent`: language and indentation of `codemirror`.
- `readonly` and `disabled`: the field can not be changed.

## Translations

The labels of the YAML are written in English. To translate them, use the `messages.yaml` file of the `code/apps/<folder>/locale/<lang>/` folder, where `<lang>` is `es_ES`, `ca_ES` or `en_US`. The key is the label in lowercase, with the spaces replaced by `_`:

```
incident: Incidencia
priority: Prioridad
low: Baja
normal: Normal
high: Alta
```

A label without translation is shown as written in the YAML.

## Apply the changes

- In a development checkout, `make setuponly` registers a new app and updates the tables from `dbschema.xml`. On a new installation the setup gives all the permissions to the admin user and the admin group, on an existing one they must be granted in the permissions of the Users or Groups apps.
- In the Docker of the tutorial, build and run the image again.

## Example: add a priority to an app

Request: "Add a priority (Low, Normal or High) to the incidents, editable in the form and visible in the list."

`dbschema.xml`, a new field with a default for the existing rows:

```
<field name="priority" type="INTEGER" null="false" default="2"/>
```

`incidents.yaml`, the same field in the list and in the form, with its options and its initial value:

```
list:
    - [name, text, Incident]
    - [priority, options, Priority]
    - [active, boolean, Open]
form:
    - [name, text, Incident]
    - [description, textarea, Description]
    - [priority, options, Priority]
    - [active, switch, Open]
options:
    priority:
        - [1, Low]
        - [2, Normal]
        - [3, High]
attr:
    priority:
        value: 2
```

`manifest.yaml` does not change.

## Examples of the repository

### tokenslog.yaml

```
app: tokenslog
require: apps/common/php/default.php
template: apps/common/xml/default.xml
indent: true
screen: type2
col_size: 6
dropdown: false
list:
    # [id, type, label]
    - [user_id, select, User]
    - [created_at, text, Created]
    - [token, text, Token]
    - [active, boolean, Active]
form:
    # [id, type, label]
    - [active, switch, Active]
    - newline
    - [user_id, select, User]
    - [created_at, datetime, Created]
    - [updated_at, datetime, Updated]
    - [remote_addr, text, Remote Address]
    - [user_agent, text, User Agent]
    - [token, text, Token]
    - [expires_at, datetime, Expires]
select:
    # [id, table, optional field]
    - [user_id, tbl_users]
attr:
    # field:
    #     attr: value
    user_agent:
        col_size: 12
```

### configlog.yaml

```
app: configlog
require: apps/common/php/default.php
template: apps/common/xml/default.xml
indent: true
screen: type2
col_size: 6
dropdown: false
list:
    # [id, type, label]
    - [user_id, select, User]
    - [key, text, Key]
form:
    # [id, type, label]
    - [user_id, select, User]
    - [key, text, Key]
    - [val, codemirror, Value]
select:
    # [id, table, optional field]
    - [user_id, tbl_users]
attr:
    # field:
    #     attr: value
    key:
        required: true
        autofocus: true
    val:
        required: true
        mode: json
        indent: true
        col_size: 12
        height: 5em
```

### taxes.yaml

```
app: taxes
require: apps/common/php/default.php
template: apps/common/xml/default.xml
indent: true
screen: type2modal
col_size: 6
dropdown: false
list:
    # [id, type, label]
    - [name, text, Name]
    - [description, text, Description]
    - [type, options, Type]
    - [value, text, Value]
    - [active, boolean, Active]
    - [default, boolean, Default]
form:
    # [id, type, label]
    - [active, switch, Active]
    - [default, switch, Default]
    - [name, text, Name]
    - [type, options, Type]
    - [value, float, Value]
    - [description, textarea, Description]
options:
    # field:
    #     - [value, label]
    type:
        - [0, Tax]
        - [1, Withholding]
attr:
    # field:
    #     attr: value
    name:
        required: true
        autofocus: true
    type:
        value: 0
        col_size: 3
    value:
        col_size: 3
    description:
        col_size: 12
        height: 5em
```
