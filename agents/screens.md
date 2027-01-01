# Screens

## Layout of the Screens

The screens of the apps are built using the `container`, `row` and `col` nodes, and the widgets placed inside them. The XML only defines the intention of each node using the `type` attribute, and the `size` attribute in the cols, and the render translates them into the classes used by the user interface. The `class` and `style` attributes are not allowed in these nodes, and an error is thrown if they are found.

### Auto mode

The `auto="true"` attribute creates the needed nodes automatically. A `row` with auto mode creates one `col` for each widget, and a `container` with auto mode creates the `row` and the cols. The attributes of the node are applied as follows:

- `type`: used by the node itself, the container or the row.
- `row_type`: used by the row created by a container.
- `col_size` and `col_type`: used as the default `size` and `type` of all the cols.

Each widget can define its own `col_size` or `col_type`, in this case, the col of the widget does not use the `col_size` and the `col_type` of the row, to prevent mixing sizes with types that already imply a size, such as `newline`. The `hidden` widgets are hidden automatically.

```
<row auto="true" type="form" col_size="6">
    <text id="name" label="Name"/>
    <text id="code" label="Code" col_size="3"/>
    <div col_type="newline"/>
    <textarea id="notes" label="Notes" col_size="12"/>
</row>
```

### Container types

| Value | Usage |
|---|---|
| (void) | Default container that uses all the width |
| `login` | Box used by the login screens |
| `none` | Hidden container |

The values can be combined using spaces, for example `login none`.

### Row types

| Value | Usage |
|---|---|
| (void) | Default row without gutters configuration |
| `form` | Rows that contain the fields of the forms, the lists and other contents |
| `toolbar` | Rows that contain the toolbars of the lists |
| `toolbar-top` | Rows that contain the toolbars placed in the top region of the screen |
| `buttons` | Rows that contain the buttons of the forms |
| `flush` | Rows placed at the top of a zone that use all its width, as the lists without toolbar |
| `form-tester` | First row of the tester screen |

### Col sizes

The `size` attribute of the col, `col_size` in the widgets and in the auto mode, defines the width of the col, as a list of tokens separated by spaces, each token can be a value or a breakpoint and a value separated by a colon, these values are the grid vocabulary of SaltOS and each render translates them to its own grid:

| Value | Usage |
|---|---|
| `1` to `12` | Number of columns of the 12 columns of the row |
| `auto` | Uses the width of its contents |
| `fill` | Uses the available space |

The breakpoints are `xs` (all the sizes), `sm` (from 576px), `md` (from 768px), `lg` (from 992px), `xl` (from 1200px) and `xxl` (from 1400px). The numbers without breakpoint start at `md`, below it the cols are stacked, and `auto` and `fill` without breakpoint apply to all the sizes. Some examples:

| col_size | Meaning |
|---|---|
| `3` | A quarter of the row from the md breakpoint |
| `xs:12` | All the row in all the sizes |
| `sm:6 md:4 lg:3` | A half from sm, a third from md and a quarter from lg |
| `md:auto` | The width of its contents from the md breakpoint |

### Col types

The `type` attribute of the col, `col_type` in the widgets and in the auto mode, defines the role of the col, as a list of tokens separated by spaces, without breakpoints:

| Value | Usage |
|---|---|
| `none` | Hidden col |
| `empty` | Empty col that does not add vertical space, used with a size as spacer |
| `newline` | Empty col that uses all the row to break the line |
| `bottom` | Col aligned to the bottom of the row |
| `login` | Col used by the fields of the login box |
| `login-image` | Col used by the image of the login box |
| `login-button` | Col used by the button of the login box |

The size and the type can be combined, for example `col_size="xs:6" col_type="empty"` defines a spacer of the half of the row, and `col_size="md:auto" col_type="bottom"` defines a col with the width of its contents aligned to the bottom of the row.

A type without size uses the automatic width of the cols, unless the type already defines its own width, as `newline` or the login types, for example `col_type="bottom"` defines a col with the automatic width aligned to the bottom of the row.

### Colors

The `color` attribute of the widgets, the `color` of the manifests and the colors returned by the backend (as the `header_color` of the lists, the color columns of the tables or the cells of the spreadsheets) use the colors vocabulary of SaltOS, each render translates these names to its own colors and throws an error when a name is not found:

| Value | Usage |
|---|---|
| `primary` | Default color of the widgets and the main actions |
| `secondary` | Secondary actions and contents |
| `success` | Affirmative actions and positive states |
| `danger` | Negative or destructive actions and error states |
| `warning` | Warnings and pending states |
| `info` | Informative contents |
| `none` | Without color, as the widgets without border |

The void color means the default color of the widget.

### Icons

The `icon` attribute of the widgets, the `icon` of the manifests and the icons returned by the backend (as the `header_icon` of the lists or the columns of type `icon` of the tables) use the neutral names of the icons vocabulary of SaltOS, each render maps these names to its own icons (`icons.js` of each render) and throws an error when a name is not found:

`badge`, `bell`, `bookmark`, `bookmark-add`, `bookmark-check`, `bookmark-remove`, `bookmarks`, `box`, `boxes`, `bug`, `building`, `calendar`, `cart`, `chart`, `check`, `checklist`, `close`, `cloud`, `cloud-upload`, `code`, `collection`, `credit-card`, `document`, `double-left`, `double-right`, `external`, `file`, `filter`, `filter-off`, `folder`, `folder-add`, `folder-move`, `folder-remove`, `forward`, `gear`, `group`, `hierarchy`, `history`, `home`, `key`, `label`, `login`, `logout`, `mail`, `menu`, `move`, `paperclip`, `pdf`, `pencil`, `people`, `percent`, `person`, `person-add`, `plug`, `plus`, `question`, `receipt`, `reply`, `reply-all`, `save`, `search`, `sliders`, `sync`, `tags`, `tools`, `trash`, `truck`, `verified`

The names describe the drawing and not the action, for example `trash` is used by the delete buttons and by the app of the trash, a new icon must be added to the map of all the renders. In the Material render, a new symbol must also be added to `web/lib/symbols/names.txt`, the subset of the font rebuilt with its `sanz.txt`, and its codepoint (from `codepoints.txt`) added to the symbols table of `icons.js`.

## Available Layouts

The contents of the apps are typified using categories, the `append` attribute of the layouts and titles defines the category of the contents, and the render decides where each category is shown depending on the screen used by the app:

| Category | Contents |
|---|---|
| `main` | The only contents of the screens without list, as the dashboard |
| `list` | The list of the app |
| `detail` | The register opened in the app (create, view and edit) |
| `extra` | The secondary contents of the register (pdf viewer, history, log, files) |
| `toolbar` | The toolbar of the top of the screen |
| `header` | The header of the screen, used by the navbar |
| `help` | The contents of the help |
| `panel` | The contents of the side panel, as the profile |

```
<layout append="detail">
    ...
</layout>
<title append="extra">History of changes</title>
```

The screen is selected by the app using the `screen` node, and the render uses a preset for each screen. Screens are named following this pattern:

type[N][variant]

Where:
- N defines the number of main zones (1, 2, or 3).
- Variants (modal, fluid, cards, full, emails) specify additional layout behavior.

| Screen | list | detail | extra |
|---|---|---|---|
| type1 | Main zone | Main zone of a new window | Main zone of a new window |
| type1fluid | Main zone, all the width | Main zone of a new window | Main zone of a new window |
| type1cards | Main zone, all the width, its contents are cards (dashboard) | Main zone of a new window | Main zone of a new window |
| type1modal | Main zone | Modal | Modal |
| type1full | Main zone, all the width | Modal | Modal |
| type2 | Left column | Right column | Right column |
| type2modal | Left column | Right column | Modal |
| type2emails | Left column (narrow) | Right column (wide) | Modal |
| type3 | Left column | Center column | Right column |

When the screen can not show a category at the same time than the list, the register is opened in a new window.

When the user closes a category shown as a dialog, the render clicks the elements of the contents that contain the `autoclose` attribute, as the close and cancel buttons, to execute the close action of the driver.

### Mobile adaptation

If the window is not wide enough for the screens with more than one column (less than 1200 pixels in the current render), the render automatically uses type1, regardless of the layout configured by the app. This improves usability on mobile devices by simplifying the workflow and avoiding cluttered interfaces.

When a row of type `toolbar`, `toolbar-top` or `buttons` does not fit in one line with the labels of its buttons, at any width, the render uses one line with horizontal scroll: the buttons only show their icons, with the label kept for the screen readers, the `fill` cols are removed, the fields of the toolbars use the rest of the line, and the row stays at the right when it fits and starts at the left when it overflows, with the sides that have hidden buttons faded. The render measures the row each time its width changes, so a row that fits keeps its labels, also in the phones. In the phones (less than 600 pixels in the current render), the fields of the forms of the panels use all their width. The apps need no changes, but the icons of the buttons of these rows must be clear without their labels. A button or a dropdown with `keeplabel="true"` keeps its label when the row only shows the icons, for the main action of a screen or a button whose icon needs its label, as the `Reply` of the emails.

## Actions of the Screens

The events of the widgets (`onclick`, `onchange`, `onenter`, and the `onload` and `onselection` of the jspreadsheet) never contain JavaScript code. They contain the name of an action registered in the `saltos.actions` object (web/js/actions.js). The optional `arg` attribute is the argument of the action, and it is shared by all the events of the node.

```
<button onclick="search" label="Search"/>
<button onclick="close" arg="true" accesskey="escape"/>
<text id="search" onenter="copy_search" onchange="copy" arg="search_extra"/>
```

When the screen is created, `saltos.actions.resolve` replaces each name by a function, so the render only receives functions. An unknown name throws an error when the screen is created.

### Registering actions

The core actions are registered in web/js/actions.js: the driver and common actions without prefix (`search`, `reset`, `more`, `open`, `insert`, `update`, `delete`, `cancel`, `close`, `filter`, `create`, `edit`, `init`...), and the field actions `copy`, `copy_search`, `focus`, `uncheck` and `disable`, where the `arg` is the id of the target field. Each app registers its own actions at the end of its JavaScript file, using the name of the app as prefix:

```
saltos.actions.register('emails.reply', () => saltos.emails.reply());
saltos.actions.register('emails.setter', arg => saltos.emails.setter(arg));
```

The function of the action receives `(arg, id, ...args)`:

- `arg`: the `arg` attribute of the node.
- `id`: the id of the field that contains the event, used instead of `this`, for example to read its value.
- `args`: the arguments sent by the widget when the event is raised, as the event of the browser, the node of the jstree, or the instance, cell, x, y and value of the jspreadsheet.

The rules are:

- The JavaScript file of the app must be loaded before the layout that uses its actions, in the `<main>` node or in a `<javascript>` node before the `<layout>`.
- Each event executes one action. When an event needs several steps, a new action is registered with all of them, as `copy_search`.
- When an action needs several values, it receives them in the `arg` and parses it, as `widget_update`.

### Actions of the rows

The `actions` of the tables and lists use the names of the actions too, and the `arg` of each row is sent by the backend in the data. The `merge_data_actions` function adds the `arg` and removes the `onclick`, because the handler is defined only in the layout.

```
<actions>
    <view onclick="open"/>
    <delete onclick="delete"/>
</actions>
```

The items of a list are clickable only when the list uses `clickable="true"`, and then the click executes the first action of the item.

### Actions of the javascript node

The `<javascript>` node loads files using `<file>` and executes actions using `<action>`, in the same order, with the `arg` attribute as argument. Any other node, as the old `<inline>`, throws an error.

```
<javascript>
    <action arg="view">init</action>
    <action>allfiles</action>
    <action>allnotes</action>
</javascript>
```

## Render Interface

The specification of the screens (XML, YAML and PHP of the apps) and the frontend code (form.js, app.js, driver.js, common.js and the JavaScript of the apps) never use the classes or the DOM structure of the render. Everything goes through the render using the `saltos.render` object, and the translations of the arguments go through the `saltos.gettext.render` overloads. This section is the dictionary of everything that the rest of the system asks to the render, and it is the contract that another render must implement to replace the current one.

The Material render is the `saltos.material` object in the web/js/material/ folder (material.js contains the core and it is loaded before the other files), and it defines `saltos.render` as an alias of `saltos.material`. To replace the render, another folder must provide another object with the same interface and define `saltos.render` as an alias of it. It is based on the Material Design 3 guidelines of Google, and has its own CSS in web/css/material/: `themes.css` contains the color roles of each theme in light and dark mode, generated by `scripts/material_themes.mjs` with the material-color-utilities library (Apache-2.0, only used by the script) from the Bootstrap palette, `tokens.css` contains the typography, shape, elevation, state and motion tokens, and each component has its own file. The icons use a subset of Material Symbols (web/lib/symbols) and `icons.js` maps the names of the icons vocabulary to them. The overlays use the native dialog element and the menus, tooltips and snackbars the Popover API (`native.js`). The render does not load Bootstrap: `reboot.css`, `structure.css`, `grid.css` and `utilities.css` contain its own base, grid and utilities, derived from Bootstrap (MIT), the grid and the utilities keep the class names of Bootstrap because they are the vocabulary of the layout translators, and the components use their own classes (see Material class names).
Material uses `data-md-mode` for the color mode, `data-md-title` for tooltips and
`data-md-accesskey` for keyboard shortcuts. Tom Select, jsTree and Jspreadsheet load their
base stylesheets. The rules in `widget.css` apply the Material color and shape tokens to
these widgets in both light and dark modes.

### Material render design and authorship

The Material render follows the Material Design 3 guidelines published by Google. It is an independent implementation, not affiliated with Google, and the only Google asset it uses is the Material Symbols font (Apache-2.0).

On top of the guidelines, some decisions are specific to SaltOS: the compact switch (40x24 instead of 52x32), the focus ring of the buttons also used by the toolbar fields, the leading icon of the snackbars, the same tint for all the rows of the lists and tables, the label above the editors and the spreadsheets, and the spreadsheets without frame.

The render (web/js/material/, web/css/material/ and scripts/material_themes.mjs) was designed and implemented with the assistance of Claude Code (Anthropic), under the direction and review of the author of SaltOS, who made the design decisions.

The complete list of widgets and their arguments is in the web documentation (web.pdf), generated from the code of the render.

### Material class names

The classes of the Material render follow these rules, and the new code must use them:

- **Components:** the `md-` prefix and the name of the component in the Material Design 3 guidelines, not the Bootstrap one, as `md-<component>`, with `md-<component>-<part>` for its parts and `md-<component>-<variant>` for its variants, using simple hyphens (for example `md-btn`, `md-btn-label` and `md-btn-tonal`).
- **Colors:** the variants of color use the names of the colors vocabulary (see Colors), the same names that the apps write in the `color` attribute, as `md-snackbar-danger`, instead of the names of the color roles of Material Design 3, as error.
- **States:** the native attributes instead of classes: `disabled` (and the `:disabled` pseudo-class) for the buttons and the menu items, `aria-disabled` for the other elements, `aria-current` for the current item of the lists, the menus, the navigation and the rows of the tables, `aria-selected` for the rows checked in the tables, `aria-pressed` for the active sort buttons, `aria-expanded` for the buttons that open a menu and `aria-invalid` for the validation of the inputs. The states without a native attribute keep a class with the `md-` prefix: `md-open` and `md-closing` for the transitions of the dialogs, `md-overlay-open` and `md-drawer-open` for the document, `md-dragover` for the drop zones and `md-invalid` for the border of the boxes of the widgets whose input is inside (as the editors).
- **Utilities and grid:** the generic names of `utilities.css` and `grid.css` (as `mt-3`, `d-flex`, `w-100`, `row` and `col-6`) are kept without prefix, Material Design 3 does not define utilities and these names are the vocabulary of the layout translators.
- **Third party libraries:** the classes of the libraries (as `ts-*` of Tom Select, `jstree-*` and `jodit-*`) are never renamed, the rules of `widget.css` style them using these classes.

| Bootstrap | Material Design 3 | Class |
|---|---|---|
| `btn`, `btn-group` | Button, button group | `md-btn`, `md-btn-group` (the icon, sort, row menu, field and file buttons use their own class: `md-icon-btn`, `md-sort-btn`, `md-row-menu`, `md-field-trailing` and `md-file-btn`) |
| `form-control` | Text field | `md-field`, also the box of the widgets shown as a field (editors, charts, tables, spreadsheets, images, PDF viewers and iframes) |
| `form-select` | Select | `md-select` |
| `form-label` | Label | `md-label` |
| `form-check`, `form-check-input`, `form-check-label`, `form-switch` | Checkbox, switch | `md-check`, `md-check-input`, `md-check-label`, `md-switch` |
| `input-group` | Text field with trailing icon | `md-field-group` (`md-field-box` is the box of a field with its buttons) |
| `list-group`, `list-group-item`, `list-group-item-action` | List, list item | `md-list`, `md-list-item`, `md-list-item-action` |
| `alert`, `alert-dismissible` | (no equivalent) | `md-alert`, `md-alert-dismissible` |
| `badge` | Badge | `md-badge` |
| `toast`, `toast-container` | Snackbar | `md-snackbar`, `md-snackbars` |
| `modal`, `modal-dialog`, `modal-header`, `modal-body`... | Dialog | `md-dialog`, `md-dialog-box`, `md-dialog-header`, `md-dialog-body`... |
| `offcanvas-header`, `offcanvas-body`... | Sheet | `md-sheet-header`, `md-sheet-body`... |
| `dropdown`, `dropdown-menu`, `dropdown-item`, `dropdown-divider` | Menu, menu item | `md-menu-anchor`, `md-menu`, `md-menu-item`, `md-menu-divider` |
| `table`, `table-hover`, `table-sm`, `table-responsive` | Data table | `md-table`, `md-table-hover`, `md-table-small`, `md-table-box` |

### Common attributes

| Attribute | Values |
|---|---|
| `color` | A name of the colors vocabulary (see Colors) |
| `shadow` | (void) for the default shadow, `none` |
| `rounded` | (void) for the default corners of each widget, `pill`, `top` |
| `menu_align` | (void) or `start` for the default side, `end` to open the dropdown menus of the navbar from the end |
| `class`, `style` | Not allowed, an error is thrown if they are found |
| `onclick`, `onchange`, `onenter`, `onload`, `onselection`, `onorder` | Functions, a void string means no event, the render never evaluates code, the table calls `onorder` with the new order (`field ASC` or `field DESC`) |

The layout attributes `type`, `size`, `row_type`, `col_size` and `col_type` are explained in the previous section.

### Widget types

The `type` attribute contains the variant of each widget, the widget itself is the name of the node.

| Attribute | Widget | Values |
|---|---|---|
| `type` | div | `panel` (hidden content moved to a panel), `spacer` (vertical space), `login` (background of the login screen) |
| `type` | hr | `form` (separator between the groups of fields) |
| `type` | label | `login-title`, `login-text` |
| `type` | image | (void) for a responsive image, `login`, `qrcode` (centered image) |
| `type` | button | `login`, `modal` (buttons of the modal footer), `dashboard` (buttons that fill the cell) |
| `type` | alert | `dashboard` (alerts that fill the cell) |
| `type` | table | `small` |
| `type` | menu | `left`, `right` |
| `modal_size` | modal | `xl` |
| `scroll` | jspreadsheet | `true` (default, the widget uses its own scroll), `false` (the widget grows with its contents and the dropdowns of the cells are shown outside of it) |

The values of each attribute can be extended by adding entries to the `__widget_class` table of the render.

### Data semantics

Some data returned by the backend has a meaning that the render must paint:

- The `type` of a column in the header of a table can be `text` (default), `icon` (the value is the name of an icon), `boolean` (1 is true and other values are false), `html` and `link`.
- The `color` of a column in the header of a table is the name of the data field that contains the background color of the cell.
- The `nowrap` of a column in the header of a table paints its cells without line breaks.
- Each item of a list can use `active`, `disabled` and `highlight` (for example, the unread emails), and the small texts and icons `header_text`, `header_icon`, `header_color`, `body_text`, `body_icon`, `body_color`, `footer_text`, `footer_icon` and `footer_color`.
- The cells of a jspreadsheet can use `color`, `strong` (intense color), `wrap` (break the long words) and `readOnly`.
- The names of the icons are the names of the icons vocabulary (see Icons), another render must map all of them to its own icons.

### Constructors

| Function | Usage |
|---|---|
| `field(widget, spec)` | Creates the widget using the arguments of the spec |
| `modal(args)` | Opens a modal, with a string: `close`, `isopen`, `body` and `title` return the action or the part of the open modal, and `onhide` or `onhidden` with a callback as second argument |
| `offcanvas(args)` | Opens a panel, with a string: `close`, `isopen`, `body`, `title`, and `onhide` or `onhidden` with a callback as second argument |
| `toast(args)` | Shows a notification |
| `menu(args)` | Creates a menu, used by the navbar |
| `navbar(args)` | Creates the navbar of the top of the screen |
| `navbar_title(title)` | Sets the title of the screen in the navbar |
| `navbar_extra(obj)` | Sets the extra contents of the screen in the navbar, replacing the previous ones, null removes them and the screen clear too |
| `icon(name)` | Returns an icon element |
| `screen(type)` | Adds the screen to the document using the preset of the type, returns false if a screen already exists |
| `zone(category)` | Returns the element used by a category of contents in the current screen, or null |
| `zone_inline(category)` | Returns true if the category can be shown at the same time than the list |
| `zone_empty(category)` | Returns true if the zone of the category does not contain contents |
| `zone_title(category)` | Returns the element used by the title of a category, or null if the category has no title in the current screen |
| `screen_update(key)` | Updates the screen after loading contents (heights, paddings and resizable columns, whose sizes are stored using the key) |
| `screen_clear()` | Removes the current screen |
| `zone_show(category, args)` | Shows the contents loaded in the zone of a category, for example moving them to a modal, `args` contains the texts of the dialog |
| `zone_close(category)` | Closes the contents of a category, for example closing the modal or painting a placeholder |
| `dashboard_cell(element, type)` | Decorates a cell of the dashboard depending on the widget that contains |

### Helpers

| Function | Usage |
|---|---|
| `set_visible(element, visible)` | Shows or hides an element |
| `get_wrapper(element)` | Returns the element that wraps a widget in the layout (its col, or the item of the menu) |
| `get_attr(element, key)` | Returns an attribute of the spec stored in a container, such as the title of a panel |
| `checkbox_ids(obj)` | Returns the ids of the checked items of a table or list |
| `set_valid(color, focus, valid)` | Marks a field as valid or invalid, used by the required checks |
| `loading(action)` | Shows or hides the loading indicator: `show`, `hide`, `isshown` |
| `tooltip_hide()` | Hides all the tooltips, used when the screen changes |
| `raw_error(text)` | Returns the element that shows an error that is not a JSON response, such as the raw output of a fatal error of the server |
| `get_mode()`, `set_mode(mode)`, `check_mode(mode)` | Light, dark or auto mode |
| `get_theme()`, `set_theme(theme)`, `check_theme(theme)` | Color theme of the interface, a void or unknown theme uses the default theme of the render |
| `get_themes()` | Returns the themes offered in the profile, as an array of objects with label and value |

### Interface of the widgets

Each widget stores in its main element an object called `saltos` with the functions used by the frontend:

| Member | Usage |
|---|---|
| `is_input` | True for the widgets that contain a value of the form |
| `old_value` | The initial value, used to detect the changes |
| `set_value(value)` | Sets the value of the widget |
| `get_data()` | Returns an array with the current and the initial values |
| `set_disabled(bool)` | Enables or disables the widget |
| `set_readonly(bool)` | Sets or removes the readonly mode of the widget |
| `check_required()` | Returns the value and the elements used by `set_valid` |
| `add_value(value)` | Adds data to a table or a list |
| `set_active(id)` | Marks the active row of a table or item of a list |
| `is_empty()` | Returns true if a table does not contain data |
| `get_item(id)`, `update_item(id, changes)` | Gets or updates the data of an item of a list |

## Pitfalls

- **Declarative actions and routing.** Layout events invoke action names registered in `saltos.actions` (`onclick="search"`, optional `arg`) and `<javascript>` uses `<action>` instead of `<inline>`, never put raw JS code in layout events. Similarly, hashes preserve filters and panels via `saltos.hash.decode` and `saltos.hash.encode` (`#/app/X/?/k1/v1`), and the backend XML reads `route/*` via `decode_route()` and `encode_route()` rather than positional `rest/*` offsets.
