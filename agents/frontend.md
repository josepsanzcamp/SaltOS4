# Frontend (web/)

Frontend is a JavaScript SPA in the `web/` folder, the sources of the client, that work as is in the development mode, `make web` builds from them the `public/` folder.

- `index.html`: loader of the web client, it loads each css and js file, `make web` reads from it the files of the bundles
- `proxy.js`: loader of the service worker, `make web` reads from it the files of the bundle `public/proxy.js`
- `manifest.json`: manifest of the web app, with the name, the colors and the icons (`img/icon_*.png`, generated from `img/logo_blue.svg` with the recipe of `img/sanz.txt`), the browsers use it to install the client as an app, the render updates the `theme-color` meta of `index.html` with the color of the top bar of the current theme and mode
- `web/js/`: client-side modules
- `web/js/material/`: the render, see the Render Interface section
- `web/lib/`: JS libraries

JavaScript Modules:

- `actions.js`: Named actions module, translates the names of the events of the layouts to functions
- `app.js`: Application helper module
- `auth.js`: Authentication helper module
- `backup.js`: Backup & Autosave helper module
- `common.js`: Common helper module
- `core.js`: Core helper module
- `driver.js`: Driver module
- `filter.js`: Filter module
- `form.js`: Form helper module
- `gettext.js`: Gettext helper module
- `hash.js`: Hash helper module
- `object.js`: Object helper module
- `polyfill.js`: Global prototype extensions and polyfills
- `proxy.js`: Proxy module
- `push.js`: Push & favicon helper module
- `storage.js`: Storage helper module
- `token.js`: Token helper module
- `window.js`: Window helper module

## Logic (core.js and app.js)

SaltOS4's frontend architecture is built upon two central modules: `core.js` and `app.js`. Together, they form the foundation for most runtime behavior, enabling dynamic interaction with the backend and managing the user interface.

### core.js Overview

The file `core.js` contains low-level utility functions and system-wide features. It is responsible for:

- Capturing and reporting JavaScript errors, including sourcemapped stack traces.
- Sending AJAX requests, abstracted through `saltos.core.ajax(...)`.
- Creating and manipulating HTML and DOM nodes (`saltos.core.html(...)`, `saltos.core.append(...)`).
- Managing configuration options and global parameters.
- Serving as a base for other frontend modules (like auth, filter, window, etc).

This file acts as the technical backbone for the client-side logic.

### app.js Overview

The file `app.js` implements the high-level application layer. It builds on top of `core.js` and adds features related to UI interaction and view management:

- Registers and manages application views and layouts.
- Handles modal dialogs, toast notifications, and main layout rendering.
- Sends the requests of the hash-based navigation (`#/app/xyz/...`) and processes the responses, the hash is parsed and routed by `hash.js`.
- Manages event hooks (e.g., `saltos.app.login`, `saltos.app.ready`).
- Integrates layout types (`type1` to `type3`) through `saltos.driver`.

It is also responsible for launching the application when loaded in the browser.

### Hash and params (hash.js)

The hash has two parts: the route, used to load the contents, and the params, that store
the state of the screen as key/value pairs:

- An example hash: `#/app/customers/?/search/foo/panel/filter`
- `saltos.hash.get()` returns the route (`app/customers`)
- `saltos.hash.get(true)` returns `{hash, params}`, the params as `{search: 'foo', panel: 'filter'}`
- `saltos.hash.set(hash, params)` and `saltos.hash.add(hash, params)` replace or add the hash in the history; a null hash keeps the current route, the missing or empty params are removed, and nothing is done if the hash and the params are the same in any order
- Each search stores the filters fields that are not in their default value, and the `panel` key stores the last open panel (about, help, profile, filter or the panels added by the apps to `saltos.common.__panels`)
- When the history changes only the params, `saltos.driver.params()` updates the filters and the panel without reloading the screen

### Integration and Responsibilities

- `core.js` provides shared functionality, DOM helpers, AJAX, and error reporting.
- `app.js` drives the user interface, manages state, and coordinates navigation.
- Modules like `auth.js`, `filter.js`, `form.js` and others rely on both core and app for foundational logic.

These two modules form the base platform for all SaltOS4 frontend applications.

## Custom Widgets

Each widget of the web client is a constructor registered in `saltos.material.__field` using
the name of the widget, and `saltos.material.field(widget, field)` only dispatches each field
of the layout to the constructor of its widget, that is the name of the node. For this reason,
any application can provide its own widgets library: it only needs to register the new
constructors in a javascript file loaded using the `<javascript>` node before the `<layout>`
node, and since then, the new widgets can be used in the layouts as any other widget of SaltOS.

The framework does not know anything about the types of the widgets, the functions that work
with the fields of the form (`saltos.app.get_data`, `saltos.app.check_required`,
`saltos.app.form_disabled`, `saltos.app.form_readonly`, `saltos.form.data` and
`saltos.driver.reset`) only use the features
that each widget stores in the `element.saltos` object.

### The element.saltos object

The native properties of the DOM elements are maintained in the element, and all features and
internals added by SaltOS are stored in `element.saltos`, for example, the instances of the
libraries used by some widgets (`codemirror`, `joditeditor`, `tomselect`, `jspreadsheet`, ...)
or the queue used to wait for them.

The data input fields must store the object returned by `saltos.material.__saltos_helper`:

```
element.saltos = saltos.material.__saltos_helper(element, field);
```

This object contains the contract of the data input fields, with the default features that
can be replaced by each widget after the call to the helper:

- `is_input`: true, used to identify the data input fields.
- `old_value`: the original value, used by `get_data` to detect the changes, by default
  `field.value`, it is updated by `saltos.form.data` when the sync argument is enabled.
- `set_value(value)`: sets the value in the widget, by default `element.value = value`, used by
  `saltos.form.data` and `saltos.driver.reset`.
- `set_disabled(bool)`: enables or disables the widget, by default sets or removes the disabled
  attribute, used by `saltos.app.form_disabled`. A disabled widget can not be used and is
  painted dimmed.
- `set_readonly(bool)`: sets or removes the readonly mode of the widget, by default sets or
  removes the readonly attribute, and the changes of the selects, checkboxes, radios, files and
  colors are canceled while it exists, used by `saltos.app.form_readonly`. A readonly widget can
  not be modified, but can be focused, selected and copied, and is painted like a normal widget
  to be read easily. The view screens use the readonly mode, and the disabled mode is reserved
  to the fields that can not be used at all.
- `get_data()`: returns the current and the original values as `[val, old]`, normalized to
  allow to `saltos.app.get_data` to compare both values in a reliable way, by default
  `[element.value, old_value]`.
- `check_required()`: returns an object with `value` (the value to check), `color` (the element
  to colorize), `focus` (the element to focus) and optionally `extra` (a function that receives
  the value, used to colorize other elements), used by `saltos.app.check_required`, by default
  the element value and the element itself.

### Rules

- The data input fields use the helper once, and then they replace the features that need a
  different behavior.
- The widgets that are not data input fields (buttons, lists, tables, ...) do not use the
  helper, they only create the object using `element.saltos = {}` and add their own features,
  for example, the lists and tables provide `set_value` and `add_value`.
- The widgets constructed using other widgets do not use the helper again, because the element
  already contains the object and it would be replaced, losing the features programmed by the
  original widget, instead of this, they wrap the original features.
- The features use the original value stored in `old_value` and never the `field.value`, because
  some widgets receive a copy of the field and `saltos.form.data` only updates the original one.
- The templates of `saltos.core.html` only build the structure of the widget. The data is never
  written inside them: the texts are added with `append` or `textContent`, the values with
  `.value` and the attributes with `setAttribute`, so the data with markup is shown as text and
  never runs as code. The strings passed as body or footer of the modals, the toasts and the
  offcanvas are painted as text, the HTML contents must be passed as nodes, and the `html` type
  of the tables is the only one that paints its data as HTML.

### Example

An application can provide its own widgets library, for example, a file `apps/myapp/js/rating.js`
that provides the rating widget, a data input field that shows five stars and stores the
selected value in a hidden input, it replaces all features of the contract.

This example is not included in SaltOS. It is written for the Material render: it uses the
helpers and the classes of `saltos.material`, which are not part of the render interface, so
a widget like this one must be written again for each render that has to support it:

```
saltos.material.__field.rating = field => {
    saltos.core.check_params(field, ['id', 'value', 'disabled', 'readonly', 'required',
                                     'tooltip', 'label', 'color']);
    let color = 'primary';
    if (field.color !== '') {
        color = saltos.material.__check_color(field.color);
    }
    const obj = saltos.core.html(`
        <div>
            <input type="hidden" id="${field.id}" />
            <div>
                <div class="rating d-inline-flex px-2 rounded"></div>
            </div>
        </div>
    `);
    const input = obj.querySelector('input');
    const stars = obj.querySelector('.rating');
    // The data is added after the template, as attributes, never inside it
    input.setAttribute('value', field.value);
    stars.setAttribute('data-md-title', field.tooltip);
    // The hidden input is the data input field, and it receives the default features
    input.saltos = saltos.material.__saltos_helper(input, field);
    for (let i = 1; i <= 5; i++) {
        const star = saltos.core.html(`
            <button type="button" class="md-btn md-btn-text p-0 text-${color}"
                aria-label="${i}">${saltos.material.__symbol_html('star')}</button>
        `);
        star.addEventListener('click', () => {
            if (input.hasAttribute('readonly')) {
                return;
            }
            input.saltos.set_value(i);
        });
        stars.append(star);
    }
    // Program the set_value feature, that stores the value and paints the stars
    input.saltos.set_value = value => {
        value = parseInt(value, 10);
        if (!saltos.core.is_number(value)) {
            value = 0;
        }
        input.value = value ? value : '';
        stars.querySelectorAll('.md-icon').forEach((star, index) => {
            star.classList.toggle('md-icon-fill', index < value);
        });
    };
    // Program the set_disabled feature, that disables the buttons of the stars
    input.saltos.set_disabled = bool => {
        stars.querySelectorAll('button').forEach(star => {
            star.disabled = bool;
        });
    };
    // The default set_readonly feature sets the readonly attribute of the hidden input, and the
    // click of the stars is ignored while it exists, the stars keep their normal look
    // Program the get_data feature, the void value and 0 are the same value
    input.saltos.get_data = () => {
        let val = parseInt(input.value, 10);
        let old = parseInt(input.saltos.old_value, 10);
        if (!saltos.core.is_number(val)) {
            val = 0;
        }
        if (!saltos.core.is_number(old)) {
            old = 0;
        }
        return [val, old];
    };
    // Program the check_required feature, the hidden input can not be colorized or focused
    input.saltos.check_required = () => ({
        value: input.value,
        color: stars,
        focus: stars.querySelector('button'),
    });
    if (field.tooltip !== '') {
        saltos.material.__tooltip_helper(stars);
    }
    // Initialize the widget using the previous features
    input.saltos.set_value(field.value);
    if (saltos.core.eval_bool(field.disabled)) {
        input.saltos.set_disabled(true);
    }
    if (saltos.core.eval_bool(field.readonly)) {
        input.saltos.set_readonly(true);
    }
    obj.prepend(saltos.material.__label_helper(field));
    return obj;
};
```

The rating widget is used in the layout of the application as any other widget, the
javascript file is loaded before the layout to register the new widget before the creation of
the fields:

```
<main>
    <javascript>
        <file eval="true">file_with_hash(file_with_min('apps/myapp/js/rating.js'))</file>
    </javascript>
    <layout append="list">
        <row auto="true">
            <rating id="rating1" label="Rating" required="true"/>
            <rating id="rating2" label="Rating with value and color" value="3" color="danger"/>
        </row>
    </layout>
</main>
```

And the functions of the framework use the rating widget without any change:

- `saltos.app.get_data` returns the value as an integer, and detects the changes comparing it
  with the original value, where the void value and 0 are the same value.
- `saltos.app.check_required` colorizes the stars container and focuses the first star when
  the rating is void.
- `saltos.form.data` and `saltos.driver.reset` call the `set_value` feature to paint the stars.
- `saltos.app.form_disabled` calls the `set_disabled` feature to disable the buttons of the
  stars.
- `saltos.app.form_readonly`, used by the view screens, calls the default `set_readonly`
  feature, and the stars are painted as usual but can not be changed.

The widgets constructed using other widgets can be seen in the core widgets, for example, the
tags widget is constructed using the text widget, the onetag widget is constructed using the
select widget, and the codemirror and joditeditor widgets are constructed using the textarea
widget, in all these cases, the helper is not used again and the features are replaced or
wrapped.

## Deployment

Before deploying to production, make sure frontend assets are generated using:

```
make web
```

Production environments should not rely on development mode builds.

To use SaltOS4 from the browser:

- Publish only `public/`, the `api/`, `apps/`, `data/` and `web/` directories
  must stay outside of the document root

- Inside `public/`, generated by `make web`:
  - `api/index.php` → the only entry to the backend, a link to `api/index.php`, that finds the API next to `public/`
  - `apps/` → links to the public files of the apps (js, css and html)
  - the bundles of the client and links to the public files of `web/`

- Inside `api/`, symbolic links to:
  - `data/` → file storage
  - `apps/` → app definitions

- Configure the web server with the recipe of `scripts/` that matches it:
  - `server.nginx.conf` → nginx with PHP-FPM
  - `server.apache.conf` → Apache with access to the global configuration
  - `server.htaccess` → Apache on shared hostings where all the code is published

- Validate the result with `php api/index.php setup/server <api url>`, a `count`
  of 0 means that nothing private is exposed

As the private directories are not published, the web server does not need
access rules. The `.htaccess` files of `api/`, `apps/` and `data/` only deny
everything: they are a minimum security for Apache when the full code is
published by mistake, and nginx ignores them.

## Offline Support (Service Worker)

SaltOS4 includes a service worker defined in `js/proxy.js` that transparently enables offline support and network optimization. It plays a key role in improving performance and user experience, even under poor connectivity conditions.

### Main Features

- Intercepts all `fetch` requests and serves them from cache when offline.
- Queues write operations (e.g., POST) and synchronizes them when the network is restored.
- Integrates seamlessly with the core AJAX layer (`core.js`), requiring no changes in application logic.
- Logs operations (network, cache, queue, error) using visual debug tools.
- Handles smart caching and fallback strategies depending on the request type.
- The errors of the API arrive with their HTTP status and the JSON of the error (see the backend chapter): `saltos.core.ajax()` processes them as the other answers, the service worker returns them instead of the cached copy, so a user who loses a permission does not see old data, and the sync of the queue discards them and notifies the user instead of retrying them. Only the answers without JSON, as an error page of a proxy, are treated as network failures, and then the cache is used.

### Internal Structure

The service worker (`js/proxy.js`) contains the following key components:

- **`console_log(message)`**:
  - Broadcasts messages to all connected clients using `postMessage`, since `console.log()` is often suppressed in service workers.

- **`debug(action, url, type, duration, size)`**:
  - Builds color-coded debug output showing the nature of the request (`network`, `cache`, `queue`, `error`), its duration, and response size.

- **`fetch` event listener**:
  - Intercepts all network requests.
  - Determines behavior based on request method and headers.
  - Responds from cache, fetches from the network, or queues operations depending on availability and context.

- **`message` event listener**:
  - Handles external control commands sent by the application. Supported messages include:
    - `resetcache`: clears the entire cache storage.
    - `resetqueue`: clears the queue of pending offline operations.
    - `stop`: unregisters the service worker.
    - `hello`: returns a "hello" reply for testing communication.
    - `sync`: processes all queued requests and tries to send them online.

These capabilities allow external scripts to manage the state and behavior of the proxy dynamically.

### Storage and sessions

- The `index.html` of `make web` sets a Content Security Policy, added by `scripts/csphash.php` (the sources of `web/` have no policy, so the development mode has no restrictions), that blocks plugins, other base urls and forms to other sites, and limits the requests and the images to the own origin, `blob:` and `data:`, so a script injected by an error could not send data to other sites. The scripts are limited to the files of the own origin (`script-src 'self'`) plus the hash of the inline script that selects the dark mode before the first paint, so an injected script or event handler is never executed, and `eval` is not allowed. The only inline event handler allowed is `return false`, by its hash with `'unsafe-hashes'`, used by jspreadsheet in the corner of its selection, harmless because it does nothing more. The styles are not limited because the widgets and the emails use inline styles.
- `saltos.core.require()` loads the libraries and the files of the apps with tags (`script` with `src`, `script type="module"` or `link`), never with inline code. The files carry their sha384 hash as querystring in the format of the integrity attribute (`file.js?sha384-...`): the same value forces the browser to download the new versions and is used as `integrity` of the tag, so the browser checks the contents. The hashes are added by `scripts/sha384.php` to the `lib/` files named in the code, to the files of `index.html` and to the fonts and images of the `url()` of the css bundles, and by `file_with_hash()` to the files of the apps. When a file with hash fails, the client checks the version of the server and reloads the page if it was updated.
- The token is stored in the `localStorage` and sent in the `Authorization` header, never in the urls, and the server only accepts it from the address and the browser of the login.
- The cached answers are stored with the id of the user in the key, so each user only receives its own answers, and they are kept after the logout on purpose: the next login of the same user starts with the data already cached. The logout only purges the queue of the user (`purge`). SaltOS expects to be used in a trusted computer, or at least in a user of the operating system that is not shared.
- The browser isolates the `localStorage` and the cache by origin, not by path, so each instance must use its own origin (see the installation chapter).

### Debugging and Observability

To aid debugging:

- All major proxy actions are logged with clear visual indicators.
- Logs are forwarded to client tabs for visibility, even if the browser suppresses SW console output.
- This makes the proxy easier to monitor during development.

### Summary

SaltOS4’s service worker acts as a smart, low-level proxy that enables offline functionality and efficient request handling. It ensures smooth interaction with the backend while minimizing the impact of network failures or latency.

## Authentication

SaltOS4 uses JavaScript modules to handle login and authentication on the client side. The core logic is implemented in `web/js/auth.js`, while the login form logic is defined in `apps/users/js/login.js`.

### Core Auth Module

The `saltos.authenticate` module provides these functions:

- `authtoken(user, pass)`: Sends credentials to the backend (`auth/login`). If successful, stores the token using `saltos.token.set(...)`.
- `checktoken()`: Validates the current token by calling `auth/check`.
- `deauthtoken()`: Logs out the user and removes the token (`auth/logout`).
- `authupdate(old, new, renew)`: Changes the user's password (`auth/update`).

These functions internally use `saltos.app.ajax(...)`, which wraps `saltos.core.ajax(...)` for simplified usage.

### Login Workflow

The `saltos.login.authenticate` function handles the login form:

- Validates that required fields are filled.
- Retrieves `user` and `pass` from the form.
- Calls `saltos.authenticate.authtoken(...)`.
- If the password is expired, shows the form to renew it.
- On failure, shows an error with `saltos.app.modal(...)`.
- On success:
- Redirects to `app/dashboard` if login was accessed directly.
- Triggers the global event `saltos.app.login`.

This flow enables seamless login via the web UI while leveraging the same token-based backend used for API and CLI access.

## Build System

SaltOS4 provides two build modes for the frontend: production and development. These modes control how JavaScript assets are generated and loaded in the browser.

The build process must be executed from the project root using the Makefile. In production environments, assets should already be generated before deployment.

### Overview of Modes

- **Production Mode (`make web`)**:
  - Combines and minifies all JavaScript into `index.js` and the CSS of the render into `index.css`.
  - Combines the service worker proxy and the md5 library into `proxy.js`.
  - Generates a minified `index.html` whose files use the sha384 hash as `integrity` and as cache busting querystring (the icons and the manifest only as querystring), and whose policy contains the hash of its inline script.
  - Generates `manifest.json` with the sha384 hash of its icons as cache busting querystring.
  - Generates `public/` with the bundles, the link to the entry point of the API and links to the public files of the web and the apps only.
  - Loads minimal assets, optimized for performance and security.

- **Development Mode (`make devel`)**:
  - Loads all source files individually from the `js/` folder.
  - Skips minification, hashing, and integrity checks.
  - Uses the source `web/index.html`, that loads each file, for direct debugging.
  - Uses the source `web/proxy.js`, a lightweight loader with `importScripts(...)`.
  - `public/` links the full `web/` and `apps/` directories and contains the link to the entry point of the API, not intended to be published, `data/` is never linked.

### Build Process with Makefile

- `make web`:
  - Uses `webfiles.php` to read the css and js files of `web/index.html` and `web/proxy.js`, in their order, and joins them in the bundles of `public/` with `fixpath.php`, `sha384.php`, `uglifyjs`, `minify` and `csphash.php`.
  - Generates `public/index.html` from `web/index.html`, with one tag for each bundle, the hashes and integrity attributes and the policy with the hash of the minified inline script, and `public/html/ping.html` with its policy and the hash of its script.
  - Uses `makepublic.php` to create `public/` with the link to the entry point of the API and one link for each public file: the png and svg images and the js, mjs, css, woff2 and gif files of the libraries of the web (except the js files of the bundle `lib/index.js`), and each js, mjs, js.map, css and html file of the apps (a js file is skipped when its min.js exists, and the composer `vendor` directories are skipped too) and one link for each file of the `files` directory of the tester app.

- `make devel`:
  - Uses `makepublic.php --devel` to create `public/` with one link for each entry of `web/`, a link to the full `apps/` and the link to the entry point of the API, nothing is generated.

To add a css or js file to the client, add its tag to `web/index.html`, the bundles of `make web` follow its list. The sources have no content security policy, `make web` adds it with the hashes of the inline scripts, defined in `scripts/csphash.php`. The render uses the CSS files of `web/css/material/`.

### Web and Public Directories Overview

The sources, in `web/`:

- `css/`: own CSS of the render (`css/material/`)
- `html/`: `ping.html`, the page that closes the window opened to check the connection
- `img/`: interface images and logos
- `index.html`: main entry point and loader of the sources
- `js/`: source JavaScript code
- `lib/`: third-party libraries
- `proxy.js`: loader of the service worker

The generated `public/`, the only directory published by the web server:

- `api/index.php`: link to the entry point of the backend API (`code/api/index.php`), that finds the API next to `public/`
- `apps/`: links to the public files of the apps, and the `js/*.min.js` files and the help pages minified by `make web` (production) or link to `code/apps` (development)
- `index.html`: minified loader of the bundles (production) or link to `web/index.html` (development)
- `index.css`, `index.js`, `index.js.map`, `lib/index.css` and `lib/index.js`: bundles (production only)
- `proxy.js` and `proxy.js.map`: combined service worker (production) or link to `web/proxy.js` (development)
- `manifest.json`: copy of `web/manifest.json` with the sha384 hash of its icons (production) or link to `web/manifest.json` (development)
- `html/`, `img/` and `lib/`: links to the public files of `web/` (production) or to the full directories (development), with `css/` and `js/` only in development

### Comparison Table

| Feature | Production Mode (`make web`) | Development Mode (`make devel`) |
|---|---|---|
| Main JS | Combined in `index.js` | Loaded as individual source files |
| Proxy | Minified `proxy.js` | Lightweight `importScripts(...)` loader |
| HTML Loader | Minified `index.html` with `integrity` | Source `web/index.html` with one tag for each file |
| Integrity Check | Enabled (SRI hashes) | Disabled (empty `integrity` attributes) |
| Cache Busting | Enabled (sha384 hashes) | Disabled |
| Sourcemaps | Included for debugging | Uses original sources directly |
| Apps directory | Links to the public files only | Symlink to the full `apps/` |
| Goal | Efficiency and security | Debugging and development flexibility |

## Pitfalls

- **`code/public/` is generated** by `make web` and `make devel`, never edit it: the loader is `code/web/index.html` and all the view logic lives in `code/web/js/`. Don't add logic to the shell.
