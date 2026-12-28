# XML-based Complex Apps

When an app needs more than the YAML format offers (custom queries, extra screens, its own actions or its own JavaScript), it is defined directly in XML, in the file `xml/<code>.xml` of its folder. The YAML apps produce the same XML using the template `apps/common/xml/default.xml`, so this template is the reference of a complete app: a new XML app usually starts as a copy of it with its `TODO` parts filled.

## Requests and nodes

Each request `app/<code>/<node>/<id>` is answered by one node of the root of the XML file (`code/api/php/action/app.php`). The node is found as follows:

- Without node: the only node of the file, or the node with `default="true"`.
- A node and a second word: the node with that name and that `id` attribute, as `app/invoices/list/data` for `<list id="data">`.
- A node: the node with that name and without `id`, as `app/invoices/view/5` for `<view>`.
- Only an id: the node whose `id` is that word, when it is unique, as `app/invoices/insert` for `<create id="insert">`.

Inside the XML, `get_data('route/app')`, `get_data('route/node')` and `get_data('route/id')` give the parts of the route, and `get_data('json')` the data sent by the client.

## Processing of a node

The children of the node are processed in order, and the result is returned as JSON:

- `<check>`: must be the first child, a node without it can not be requested and answers "Permission denied". Its value must be true, otherwise the request fails with the `message` attribute (by default "Permission denied"), and with `logout="true"` the user is sent to the login. The HTTP status of the failure is 403 by default, 401 with `logout="true"`, and the `status` attribute overrides both, as `status="409"` for the validations of the data like a name used by other user. The checks are not returned.
- `<temp>`: is evaluated, for its side effects, and is not returned.
- `<output>`: its value is the whole answer, and the rest of the children are ignored.
- Any other child is returned as a key of the answer.

Only three attributes are interpreted by the engine, the rest are passed to the client:

- `eval="true"`: the value of the node is PHP code, and the node gets its result.
- `ifeval="expression"`: the node is removed when the expression is false.
- `require="file.php"`: loads PHP files (separated by commas) before the evaluation, for the functions used by `eval`.

## Nodes of a typical app

| Node | Request | Answer |
|---|---|---|
| `<main>` | `app/<code>/main` | screen type, translations, navbar and JavaScript files of the app |
| `<list default="true">` | `app/<code>` | the screen of the list, from its cache |
| `<list id="cache">` | `app/<code>/list/cache` | title, layout and actions of the list screen |
| `<list id="data">` | `app/<code>/list/data` | rows of the list, with the search, the order and the page of the client |
| `<create>` | `app/<code>/create` | the creation screen, from its cache |
| `<create id="insert">` | `app/<code>/insert` | inserts the register (`insert()` of `php/lib/actions.php`) |
| `<view>` | `app/<code>/view/<id>` | the data of a register, with the view screen from its cache |
| `<edit>` | `app/<code>/edit/<id>` | the data of a register, with the edit screen from its cache |
| `<edit id="update">` | `app/<code>/update/<id>` | updates the register (`update()`) |
| `<delete>` | `app/<code>/delete/<id>` | deletes the register (`delete()`) |
| `<action id="name">` | `app/<code>/action/name` | an action of the app, with the `action` permission |

The date filter of the YAML apps (`datefilter`) can be used in an XML app with the helpers of `apps/common/php/datefilter.php`: `add_datefilter_fields()` adds the From date and Until date fields to the search form, `make_datefilter_query()` returns the condition of the range for the queries of the list and of its total, and `check_datefilter()` checks a date of a list that is not read from a database (quotes, invoices, files log and DB stats use them).

The nodes whose name starts with `_`, as `<_form>` (the fields of the form) and `<_data>` (the query of a register), have no `<check>`: they are not requests, they are parts included by other nodes with `xmlfile2array(detect_app_file(...))['_form']`.

The screens with `id="cache"` are requested once and kept by the client, and the nodes with the data are requested each time. The screens are made of layouts, widgets and actions, explained in the chapter Screens.

## Permissions

The usual checks of a node are:

```
<check eval="true" logout="true">current_user()</check>
<check eval="true">check_app_perm_id(get_data('route/app'), get_data('route/node'), get_data('route/id'))</check>
```

`check_app_perm_id()` checks that the user has the permission named as the node (`list`, `create`, `view`, `edit`, `delete`, `action`, ...) for the app and, when the id is passed, that the register is inside the owner level of that permission (`all`, `group` or `user`). The queries of the lists use `check_sql()` with the same purpose. Never remove these checks.

An action of the app, as the ones of `apps/emails/xml/emails.xml`:

```
<action id="server">
    <check eval="true" logout="true">current_user()</check>
    <check eval="true">check_app_perm_id(get_data('route/app'), get_data('route/node'))</check>
    <output require="apps/emails/php/getmail.php,apps/emails/php/sendmail.php" eval="true">array_merge(getmail_server(), sendmail_server())</output>
</action>
```

## JavaScript of the app

The JavaScript of an app lives in `js/<code>.js` of its folder, and the `<main>` node loads it. `make web` writes its minified file in the public directory, `file_with_min()` uses it when it exists and `file_with_hash()` adds the hash of the file that the browser receives:

```
<javascript>
    <file eval="true">file_with_hash(file_with_min('apps/sales/js/invoices.js'))</file>
</javascript>
```

The file registers named actions, that the layouts and the `<javascript>` nodes use by name, never with inline code:

```
saltos.actions.register('invoices.modes', () => saltos.invoices.apply_modes());
```

```
<button onclick="invoices.modes" label="Modes"/>
<javascript>
    <action>invoices.modes</action>
</javascript>
```

## Other files of the app

- `php/*.php`: PHP functions of the app, loaded with the `require` attribute.
- `xml/<code>_pdf.xml`: definition of the PDF of a register, when the app has one.
- `locale/<lang>/messages.yaml`: translations, as in the YAML apps.

## Examples of the repository

- `code/apps/common/xml/default.xml`: the template of the YAML apps, a complete and simple app.
- `code/apps/sales/xml/invoices.xml`: an app with lines, taxes, its own JavaScript and a PDF.
- `code/apps/crm/xml/quotes.xml`: an app close to the invoices.
- `code/apps/users/xml/users.xml`: an app with a matrix of permissions in a spreadsheet.
- `code/apps/emails/xml/emails.xml`: an app with many actions of its own.
