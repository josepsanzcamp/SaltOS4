# Backend (api/)

The backend is under the `api/` folder and contains four folders (autoload, database, lib and action) to organize the code depending their usage and functionality.

## Autoloaded Modules (`php/autoload/`)

Core functions automatically loaded on each request:

- `autoload/apps.php`: Apps helper module
- `autoload/array.php`: Array helper module
- `autoload/config.php`: Config helper module
- `autoload/database.php`: Database helper module
- `autoload/datetime.php`: Datetime helper module
- `autoload/error.php`: Error helper module
- `autoload/exec.php`: Execution helper module
- `autoload/file.php`: File utils helper module
- `autoload/getdata.php`: Get data helper module
- `autoload/gettext.php`: Gettext helper module
- `autoload/iniset.php`: Iniset helper module
- `autoload/json.php`: Json helper module
- `autoload/log.php`: Log helper module
- `autoload/memory.php`: Memory helper module
- `autoload/mime.php`: Mime helper module
- `autoload/output.php`: Output helper module
- `autoload/pcov.php`: PCOV helper module
- `autoload/perms.php`: Permissions helper module
- `autoload/semaphores.php`: Semaphore helper module
- `autoload/server.php`: Server helper module
- `autoload/sql.php`: SQL utils helper module
- `autoload/strings.php`: String utils helper module
- `autoload/system.php`: System helper module
- `autoload/tokens.php`: Tokens helper module
- `autoload/user.php`: User helper module
- `autoload/version.php`: Version helper module
- `autoload/xml2array.php`: XML to Array helper module
- `autoload/yaml.php`: Yaml helper module
- `autoload/zindex.php`: Main execution module

## Database Drivers (`php/database/`)

Supports:

- `database/libsqlite.php`: SQLite3 functions library
- `database/mysqli.php`: MySQL improved driver
- `database/pdo_mssql.php`: PDO MsSQL driver
- `database/pdo_mysql.php`: PDO MySQL driver
- `database/pdo_pgsql.php`: PDO PostgreSQL driver
- `database/pdo_sqlite.php`: PDO SQLite driver
- `database/sqlite3.php`: SQLite3 driver

## Libraries (`php/lib/`)

Not autoloaded; provide extra functionality:

- `lib/actions.php`: Actions module
- `lib/array2xml.php`: Array to XML helper module
- `lib/ascii.php`: Make Table ASCII
- `lib/auth.php`: Login functions
- `lib/barcode.php`: Barcode helper module
- `lib/captcha.php`: Captcha helper module
- `lib/color.php`: Color helper module
- `lib/control.php`: Control helper module
- `lib/cron.php`: Cron utils helper module
- `lib/dbschema.php`: Database schema helper module
- `lib/dbstats.php`: DB Stats module
- `lib/depend.php`: Dependencies feature
- `lib/export.php`: Export helper module
- `lib/files.php`: Files module
- `lib/gc.php`: Garbage collector helper module
- `lib/gdlib.php`: GD utils helper module
- `lib/import.php`: Import file helper module
- `lib/indexing.php`: Make index helper module
- `lib/license.php`: License and legal information helpers for SaltOS framework
- `lib/log.php`: Log helper module
- `lib/math.php`: Math utils helper module
- `lib/notes.php`: Notes module
- `lib/password.php`: Password helper module
- `lib/pdf.php`: PDF helper module
- `lib/push.php`: Push utils helper module
- `lib/qrcode.php`: QRCode helper module
- `lib/score.php`: Score image helper module
- `lib/server.php`: Server helper module
- `lib/setup.php`: Setup helper module
- `lib/trash.php`: Send file to trash
- `lib/unoconv.php`: Unoconv library
- `lib/upload.php`: Add upload file
- `lib/version.php`: Version helper module

## Action Modules (`php/action/`)

Handle concrete system actions (CLI-aware where needed):

- `action/about.php`: Exposes framework metadata, license information, third-party libraries and legal text as JSON.
- `action/add.php`: Handles log or auxiliary add operations triggered by the system.
- `action/app.php`: Main application dispatcher for `app/...` REST and CLI calls.
- `action/auth.php`: Implements authentication endpoints (`login`, `check`, `logout`, `update`).
- `action/cron.php`: Executes scheduled tasks defined in `cron.xml`.
- `action/gc.php`: Executes garbage collection routines (cleanup of expired or temporary data).
- `action/image.php`: Generates dynamic images (e.g., barcodes or other image-based outputs).
- `action/indexing.php`: Triggers full-text indexing and index maintenance processes.
- `action/integrity.php`: Executes integrity validation checks for records and system data.
- `action/push.php`: Handles push-related operations and notification dispatching.
- `action/setup.php`: Performs schema synchronization and static data initialization.
- `action/upload.php`: Handles file upload processing and attachment management.

## Other API Components

This section lists complementary elements in the backend that support the main API logic.

- `index.php`: Main API entry point. It loads required bootstrap files (`autoload`, `zindex.php`) and dispatches incoming REST or CLI requests.
  Each request follows the same steps: token validation, permission validation, action dispatch (reading the route with `decode_route()`) and JSON serialization of the result.
- `img/`: Contains SaltOS4 logos and branding assets.
- `locale/`: Stores per-language `messages.yaml` translation files (`en_US`, `es_ES`, `ca_ES`).
- `xml/`: Holds the configuration files of the core: `config.xml`, `cron.xml`, `dbschema.xml`, `dbstatic.xml` and `locale.xml`.
- `lib/`: Contains third-party or integrated libraries used across the backend logic. Includes:
  - `atkinson`, `gorrisans`: font support
  - `edifact`: EDI message parsing
  - `html2text`: HTML-to-plain-text conversion (used for email and document processing)
  - `phpass`: legacy password hashing for compatibility with older PHP installs
  - `phpspreadsheet`: spreadsheet creation and parsing
  - `semver`: version constraint checking (used by `check_composer()` to validate vendored libraries against the running PHP)
  - `tc-lib-pdf`: used to import the Atkinson Hyperlegible font into the PDFs generated with TCPDF
  - `tcpdf`, `yaml`: PDF generation and YAML parsing
  - `zxcvbn`: password strength estimation

## Configuration Files

SaltOS4 relies on several XML configuration files to define system-wide behavior, languages, scheduled tasks, and database initialization. These files are stored in `code/api/xml/` and are essential for proper system setup.

### dbschema.xml

Defines the database schema structure used across all applications. It lists all tables, their fields, types, primary keys, indexes, and relationships.

### dbstatic.xml

Populates static content in the database. This includes predefined record values required for the system to operate correctly (e.g., permission types, core options).

### config.xml

Contains global system configuration, such as paths, timezones, defaults, UI settings, and other bootstrap parameters.

### cron.xml

Specifies scheduled tasks and their timing. Each entry defines a script to be executed periodically, along with interval definitions and optional conditions.

### locale.xml

Defines available languages and translation mappings for the interface. Used by the frontend and backend to provide multi-language support.

## API Access

SaltOS4 supports access via HTTP or CLI.

### Web server access (Nginx or Apache)

The web server publishes `code/public/` (see the recipes `scripts/server.nginx.conf`, `server.apache.conf` and `server.htaccess`), and the requests reach the API as REST routes, with the data sent as JSON.

**Note:** `@rest/x` and `@json/x` below are shorthand for the corresponding
`get_data('rest/x')` / `get_data('json/x')` call - the function that reads
these values in XML `eval="true"` attributes and PHP action code, e.g.
`get_data('rest/1')` in `code/apps/sales/xml/invoices.xml`.

- GET with REST:
  - An example request: `https://host/api/?/app/invoices/view/2`
  - `@rest/0` = app
  - `@rest/1` = invoices
  - `@rest/2` = view
  - `@rest/3` = 2

- Route of the app requests:
  - `decode_route()` maps the request to `@route/app`, `@route/action`, `@route/subaction`, `@route/id` and `@route/sub_id`; unknown requests return a 404 error
  - The XML files use `@route/id` instead of the position, so `app/invoices/view/2` and `app/invoices/update/2` both give `@route/id` = 2
  - Another example: `app/invoices/view/viewpdf/2/7` gives `@route/subaction` = viewpdf, `@route/id` = 2 and `@route/sub_id` = 7
  - `@route/node` is the node that answers the request, used by the permissions, so `app/invoices/update/2` gives `@route/action` = update and `@route/node` = edit

- POST with JSON:
  - An example request: `https://host/api/?/app/invoices/insert`
  - Use `Content-Type: application/json`
  - Body parsed into `@json/...`

### HTTP status codes

The answers of the API keep the same JSON with any status, the errors contain `error` with its `text` and `code`, and the HTTP status tells the kind of the answer:

| Status | Situation |
|---|---|
| 200 | The normal answers, `auth/check` and the `status: ko` answers of the forms and the login, as a wrong password |
| 400 | A malformed request, as a GET with contents, a POST without JSON or a missing field |
| 401 | A request without session or with an invalid token, the routes of the apps also send `logout: true` |
| 403 | A user without the permission, or an action only allowed from the command line requested from the web |
| 404 | An unknown request, app, action or route |
| 405 | A method other than GET and POST, with the `Allow: GET, POST` header |
| 409 | A validation of the data, as a name used by other user, with `status="409"` in its `<check>` |
| 429 | A blocked login, after too many failures |
| 500 | An internal error of PHP, the database or the XML files |

The status is sent from one place, the `status` option of `output_handler()`, 200 by default, that uses `__output_status()`, a filter that ignores it in the CLI and adds the `Allow` header to the 405. The helpers pass it with an `$extra` array of options, and only when they receive it:

- `show_json_error($msg, $extra)`: the controlled errors, with the `logout` and `status` options.
- `show_php_error($array, $extra)`: the internal errors, logged in the files of `data/logs/`, 500 by default, the permission errors that must be logged as attempts use `['status' => 403]`.
- `output_handler_json($array, $extra)`: the JSON answers, with the `status` option.
- The `<check>` nodes of the XML files answer 403 by default, 401 with `logout="true"`, and their `status` attribute overrides both (see the XML apps chapter).
- The functions of `php/lib/auth.php` return the answer and the extra options of `output_handler_json()`, as `[$array, ['status' => 429]]` for the blocked logins.

The frontend and the service worker process the errors with JSON as the other answers (see the frontend chapter).

### Command-line access (CLI)

- `php api/index.php app/customers/view/100`
- `user=admin php api/index.php app/customers/view/100`
- `cat data.json | user=admin php api/index.php app/customers/insert`

## API Authentication

SaltOS4 implements token-based authentication for both HTTP and CLI access. The authentication logic is handled by `auth.php`, which delegates to utility functions in `php/lib/auth.php`. Tokens are validated based on IP address and user agent.

Supported authentication actions:

- `auth/login`: Authenticates a user using `user` and `pass` (JSON fields), with `code` (and `secret` while registering it) when the user uses the two-factor authentication. Returns the token with its creation and expiration dates.
- `auth/check`: Validates the current token and refreshes its expiration within the absolute session lifetime.
- `auth/logout`: Invalidates the current token and ends the session.
- `auth/update`: Changes the password of the currently authenticated user.
- `auth/renew`: Replaces an expired password using the login, expired password and confirmed new password.
- `auth/twofactor/<action>`: Manages the two-factor authentication of the current user from the profile: `status`, `setup`, `enable` (`code` and `secret`) and `disable` (`code`).
- `auth/sessions/<action>`: Manages the active sessions of the current user from the profile: `list` (the sessions with the `current` flag) and `close` (`ids`, the current session is only closed by the logout).

Successful login, update and renewal issue a fresh token. A login keeps the earlier active tokens of the user up to `auth/maxsessions` in `xml/config.xml` (five by default), closing the oldest ones, so the user can work from several devices. The update and the renewal of the password revoke all the earlier active tokens of the user.
Every attempt to login or to renew the password is stored in `tbl_users_logins` with its address, browser and status (`ok`, `ko`, `expired`, `blocked` or `twofactor`), and is never removed. Five failures of a login from the same address, or twenty from the same address, within fifteen minutes lock it until fifteen minutes after the last failure, and the locked attempts return `Too many attempts` without checking the password (`auth/loginattempts`, `auth/loginaddrattempts` and `auth/loginwindow` in `xml/config.xml`). A successful login resets the failures of its login and address. Disabling a user closes its active tokens.
The client address is `REMOTE_ADDR`, the `X-Real-IP` header is only used when the request comes from an address of `server/trustedproxies`.
The HTTP regression tests are in `audit/test_auth.php`, `audit/test_sessions.php` and `audit/test_hardening.php`.

### Two-factor Authentication

The two-factor authentication uses the time based one-time passwords of the RFC 6238 (TOTP) with the parameters of all the authenticator apps: SHA1, six digits and periods of thirty seconds (`php/lib/twofactor.php`). It is always available: each user enables or disables it in the profile, the administrators enable, disable or reset it in the users app, and `auth/forcetwofactor` in `xml/config.xml` requires it to all the users.

- The `twofactor` field of `tbl_users` enables it for the user, set by the administrators in the users app and by the user in the profile, the changes of the profile also go to the log and the versions of the users app.
- The secret is only stored in `tbl_users_twofactor` when a code confirms it, encrypted with `server/cryptkey` as the other password fields. The rows are never removed: a new secret, the disable action and the reset of the administrators deactivate the active row, so the table keeps the history. It is a subtable of the users app, so the versions keep a hash of each secret, never its value, and deleting the user removes its rows.
- A valid password of a user with the two-factor authentication returns `ko` with the `twofactor` flag instead of the token. If the user has not registered a secret yet, the answer also contains `enroll` (the secret and its QR code as a data uri), and the next login sends the same secret with a code of the app.
- The renew of an expired password follows the same step: the password is changed and the login continues with the new password and the code.
- The code of the previous, the current and the next period is accepted, a period is never accepted twice, and the wrong codes count as failed attempts of the login, also in the profile actions.
- `auth/forcenewpass` in `xml/config.xml` stores expired the passwords set by the administrators, as the switch of the users app, so the user sets a new one in the first login.

Each request is handled in `api/php/action/auth.php`, which delegates to utility functions defined in `php/lib/auth.php`.

The token is associated with the client IP address and user-agent to prevent misuse. Internally, `current_token()` retrieves the token from the request and validates it against stored sessions.

### HTTP Access

Users authenticate by calling the `auth/login` endpoint with a JSON payload and receive a token in response. This token must be included in subsequent requests using the `Authorization` header.

Example of authenticating via `curl`:

```
curl -X POST "https://yourdomain/api/?/auth/login" \
    -H "Content-Type: application/json" \
    -d '{"user":"admin", "pass":"secret"}'
```

Once authenticated, subsequent requests must include the token using a header:

```
curl "https://yourdomain/api/?/app/yourapp/list" \
    -H "Authorization: Bearer your-token-goes-here"
```

The backend automatically links the token to the user and group using functions from `autoload/user.php`. Permissions are enforced using `autoload/perms.php`, which determines whether a user can perform a given action on a given application or record.

### CLI Access

Authentication also works from the command line using the same API structure. Credentials are provided as JSON via stdin, and the result is a token.

Example:

```
echo '{"user":"admin","pass":"secret"}' | php index.php auth/login
```

Subsequent authenticated requests use the token as an environment variable:

```
token=your-token php index.php app/customers/list
```

Alternatively, from the command line the token is not required. You can specify the user directly:

Example:

```
user=admin php index.php app/customers/list
```

This shortcut is only available from the command line, never from HTTP. It is not a security boundary: any system user that can execute the PHP scripts can also read the configuration and the data of the instance, so the access to the command line must be restricted with the file system permissions.

## Token Lifecycle & Session Security

SaltOS4 uses token-based authentication for both HTTP and CLI access. Beyond basic login/logout operations, the system enforces session integrity and security through token validation mechanisms.

### Token Binding

Each token is bound to the following client attributes:

- **IP address** (`remote_addr`)
- **User agent** (`user_agent`)

This ensures that a token cannot be reused from another location or browser, protecting against token theft and reuse attacks.

### Expiration and Invalidation

Tokens are subject to expiration based on system configuration (`auth/tokenshortexpires` and `auth/tokenlongexpires`). They are invalidated:

- After a period of inactivity, each `auth/check` renews the expiration up to the maximum lifetime of the token
- On user logout
- When the same user gets a new token beyond the `auth/maxsessions` limit (login), or changes the password (password update or password renew)
- When the user closes them from the sessions of the profile
- When the user has not an active password, for example because it has expired
- When the user is out of its allowed time range or days
- When an administrator deactivates them

A valid token used from another IP address or user agent is rejected.

Expired or invalid tokens are automatically deactivated by `crontab_users()`, that is executed before each token validation.

### CLI Considerations

When executing scripts from the command line:

- Tokens can be obtained via `auth/login` and passed as `token=...` in subsequent commands.
- Tokens can be bypassed by specifying `user=...` directly, this shortcut is not available from HTTP.
- The actions `setup`, `cron`, `gc`, `integrity` and `indexing` are only allowed from the command line.
- The file system permissions are the real protection: any system user that can execute the PHP scripts can also read the configuration and the data of the instance.

### Additional Protections

- The backend checks token validity on every request via `current_token()`, for both HTTP and CLI access.
- The `auth/check` action (`checktoken()`) validates the token and renews its expiration.
- Sessions are tightly coupled to server-side validation and cannot be spoofed via headers alone.

These security measures collectively ensure that only valid users can perform actions and that token reuse or hijacking is effectively prevented.

## Pitfalls

- **`api/index.php` locates the instance with `$_SERVER['SCRIPT_FILENAME']`**, never `__DIR__`: instances created by `scripts/make_instance.sh` link the files of `code/`, and `__DIR__` would resolve them to `code/` and use the wrong `data/`.
- **Autoload modules** (`code/api/php/autoload/*.php`: `sql.php`, `tokens.php`, `user.php`, `apps.php`, `perms.php`, ...) are all loaded automatically by `zindex.php` on every request. Don't require them manually or duplicate their logic elsewhere.
- **Token binding** is checked against `remote_addr` and `user_agent` on every request (`current_token()` in `code/api/php/autoload/user.php`), don't relax or bypass this check.
- **Version and audit chain** lives in `code/api/php/lib/version.php` (`make_version()`), it stores deltas plus a hash of the previous version per register. Never write to version rows directly, always go through this function.
