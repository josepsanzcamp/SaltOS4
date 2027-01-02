# Isolated audits

The `audit/` directory contains isolated HTTP integration tests written with PHPUnit. They check
what each profile can see and change through the real REST API, on SQLite and on MariaDB, and
compare the HTTP responses with the final state of the database and the runtime files.

The suite validates the behavior that the framework provides by default. Most scenarios use
Customers, a YAML app rendered by `default.xml`, and Invoices, an app with its own XML that adds
lines, taxes, the issue of the proforma and its PDF. Every app uses the same backend: the routes,
the checks of the permissions, the SQL filters of the rows, the insert, update and delete
actions and the logs. Checking these two apps covers that shared code for all the apps, and
Quotes and Meetings add the other generated PDF documents. The own PHP code of an app, as the
emails or the certificates, is only covered by the scenarios of that app.

The lower layers keep their own tests: `utest/test_perms.php` checks the internal permission
functions and `ujest/test_perms.js` checks the row actions of the Material table. The Jest test
and `audit/test_profiles.php` share the expected row actions in `audit/files/customer_actions.json`.

## Running the suite

Run the commands from the repository root:

```
make audit                        # SQLite, then MariaDB
make audit db=sqlite              # SQLite inside the saltos4server container
make audit db=mariadb             # MariaDB with Mroonga inside the saltos4server container
make audit file=perms             # profiles, groups, policy, sharing and resources
make audit file=auth,sessions     # Selected scenarios, by short name, on both engines
make audit file=zap               # OWASP ZAP scans, excluded from the default run
make audit file=zap_records       # One test of ZAP, as passive, active, frontend or records
```

The `file` parameter takes the short names of the `audit/test_*.php` files, separated by commas,
and stops with an error on an unknown name. The full runs, without `file` or `name`, write
`audit/reports/audit-summary-ENGINE.txt` with the time, the code (`rNNNN` and the hash) and the
tests and assertions of each file, and `make docs file=audit` adds the summaries of the audit and
of ZAP as the Results chapter of `docs/audit.t2t`, so the results can be older than the code. The PHPUnit configuration is `scripts/phpunit_audit.xml`
and stops on the first failure. To check for order dependencies, run
`SALTOS_AUDIT_DB=sqlite phpunit -c scripts/phpunit_audit.xml --order-by=reverse`.

Requirements:

- PHP with the SQLite and MySQL PDO drivers and curl, and PHPUnit on the PATH or in the global
  Composer directory. `make test` checks the style and static analysis of the suite.
- Docker and the local `saltos4server` image, built once with `make serverbuild`, for both
  engines.
- Documents: `pdftotext` from Poppler.
- Recovery: `tar` and gzip.
- Two-factor and ZAP: `oathtool`, from the `oathtool` package, to compute the codes of the
  authenticator app.
- Browser: the built frontend in `code/public`, Node.js, npm, Puppeteer, Chromium at
  `/usr/bin/chromium` and the OpenSSL command.
- ZAP: Docker and the `saltos4-zap` image, the official image of ZAP with its beta and alpha
  rules, built once with `docker build -t saltos4-zap -f audit/Dockerfile.zap audit`. Build it
  again to update ZAP and its rules.

## How it works

Each engine gets one clean installation under `code/data/temp/audit-*`, served as in production
by one disposable container of the `saltos4server` image, started with `docker run --rm` without
the entrypoint of the image, so neither the demo data nor the cron run. The installation is
mounted at `/opt/saltos4/instance` and built inside the container by `scripts/make_instance.sh`,
with the repository mounted read only, plus the `auditcase` fixture as an app. Its directories are
private to `www-data`, which gets the uid of the current user. nginx, with the recipe of
`scripts/server.nginx.conf`, and php-fpm answer on a dynamic loopback port. With MariaDB, the
server with Mroonga of the same container runs on temporary filesystems, with a generated password
for a database-scoped account and a dynamic loopback port for the tests. The setup, the cron, the
gc and the helpers of `audit/lib` run with the PHP CLI of the container. Neither a running Compose
service nor a development database is used.

The tests reach nginx through the gateway of the container, so the installation trusts that
address in `server/trustedproxies`, as a production server trusts its reverse proxy. nginx answers
the methods other than GET, HEAD and POST on `/api/` with its own 405, while `/api/index.php`
answers them with the 405 and the `Allow` header of the API.

The first case creates the reference dataset in `audit/lib/permission_profiles.php`:

| User | Group | Customers permissions |
|---|---|---|
| alice, bob | sales_a | list and view of the group, create, edit own records |
| carol, david | sales_b | list and view of the group, create, edit own records |
| hugo | sales_a, sales_b as secondary | same as sales_a, for both groups |
| iris | individual | list and view of own records |
| eva | supervisors | list, view, create, edit and delete all |
| frank | readonly | list and view all |
| grace | restricted | none |

Alice, Bob, Carol and David own one customer each. The database and the runtime files are saved
after the setup and restored after every case, including failed assertions. Each case starts with
fresh HTTP sessions and keeps the state that its own scenario needs to observe.

## Scenarios

| File | Checks |
|---|---|
| `profiles` | Visibility, row actions, inserts, updates and deletes for each profile |
| `groups` | Team visibility, including a user with a secondary group |
| `policy` | Individual readers, denials over grants, revocation and membership changes |
| `sharing` | Records shared with a user or a group, and the end of the sharing |
| `resources` | Notes, attachments, history permission and the meeting PDF |
| `api` | Customer lifecycle, partial updates, rejected writes and paginated search |
| `tampering` | Record ids, links of the subtable rows and unknown attachments sent by authorized users |
| `references` | Options of the selects that point to customers and invoices, references to the records of another team, and the isolation and PDF of the workorders |
| `certs` | Certificate nicknames with shell syntax |
| `cron` | Logins with shell syntax in the tasks launched for all the users |
| `conversions` | PostScript and SVG files with the extension of an image in the conversion to text, skipped without `convert` and `tesseract` |
| `emails` | Local files requested by the HTML of an email in its PDF, remote images of the server or its network, and sending in English |
| `hardening` | Failed login limits, login timing, client address, user agents and languages with SQL and markup, disabled users, anonymous reports, security headers, the search, order, page and dates of the lists, also with values that are not strings, and the HTTP status of the unknown, malformed and denied requests and of the internal errors |
| `auth` | Login, disabled accounts, password update and expired password renewal |
| `twofactor` | Login with the code of the authenticator app, reused codes, registration and disable from the profile, registration forced by the configuration, and reset and history of the users app |
| `sessions` | Session limit, sessions of the profile, logout, expiration and refresh |
| `files` | Removing one of two attachments and replacing a note |
| `log` | Version authors, access log, list entries and attachment downloads |
| `integrity` | Customer versions and ownership, and quotes that block a deletion |
| `quotes`, `invoices` | Quote and proforma isolation, lists of ids, lines of each document, the issuing company, the text of the PDF documents and the charts of the invoices |
| `browser` | Shared browser, attachment names, stored logins, browsers and customer names, and widget data with markup, also in the charts and their tooltips, sandbox of the email frames, content security policy, offline edits, discarded queue and session expiration |
| `denials` | Every action of every app, with and without a record id, for a user without permissions, and the help of every app for a user with the permissions of the admin |
| `newapp` | The `auditcase` YAML fixture with team visibility and owner history |
| `config` | Database driver, directories, Composer checks, session lifetime and filters |
| `deployment` | Production packaging with `makepublic.php` and the `gc` cleanup task |
| `diagnostics` | Event and JavaScript error reports and log rotation |
| `dependencies` | `checklibs.txt`, Composer metadata and PHPass |
| `recovery` | PHP restart between writes and restoration into a clean directory |
| `zap_*` | Passive and active scans of OWASP ZAP of every route of every app and of the client, and the isolation between users, one file for each test, only with `file=zap` or `file=zap_NAME` |

The authentication tests move timestamps in the temporary database to exercise expiration without
changing the system clock, and use the default session lifetime of `code/api/xml/config.xml`.

## Recovery and continuity

Run `make audit file=recovery` with `tar` and gzip available. The restart
case restarts php-fpm and nginx in the container between completed HTTP
writes. It reuses the original sessions and checks team access, saved
values and version numbers.

The recovery case closes the test database connection and stops php-fpm
and nginx in the source container while creating a temporary archive. It
includes files, inbox, outbox, logs, trash and pending uploads. SQLite
lives under files. MariaDB uses a full schema and data dump from the
existing audit container.
The archive gets its final name only after tar succeeds.

After restarting the source, the test deletes its sample customer and
checks that the attachment has left customer storage. A separate empty
directory receives the archive and uses the same SaltOS code. Cache,
cron and temporary directories start empty. MariaDB imports into a new
database with a separate application account in the same container.

Before any restored login, the test compares ownership, version history,
access events, attachment metadata and notes with the original rows.
Fresh HTTP sessions check the customer, note and attachment contents,
team permissions and an owner edit that appends a version. The recovery
directory is discarded after the case. The archive and temporary database
are discarded with the audit instance.

This exercise uses synthetic data, an idle source and the same software
revision. It does not run the example database scripts, validate external
backups, simulate a host failure or interrupt an in-flight transaction.

## New applications

Run `make audit file=newapp` for a working example based on the standard
YAML template. The temporary installation links the existing app directories
and `audit/files/auditcase` into its own apps directory before setup. The
fixture uses ID 9011, has no dashboard button and lives only in the audit
installation. Setup stops on an ID, code, table or folder conflict.

Use the following matrix when adapting `test_newapp.php` to an app with
team visibility and owner-only writes. Define the expected policy before
assigning permissions. A passing example covers only the fixture.

| Profile | List and detail | Writes |
|---|---|---|
| Alice and Carol | Each sees her own team's records | Create records, edit and delete own records |
| Bob and David | See Alice's and Carol's records respectively | Cannot change a teammate's record |
| Other team | Its records only | Cannot change the first team's records |
| Grace | No list permission | No grants |

1. Check the manifest identity, schema, declared permissions, ownership,
   version and log settings against the app's requirements.
2. Use distinct data for both teams. Compare list IDs and detail fields.
   Check persisted values after rejected writes and after an authorized edit.
3. Check owner and group, version authors, final deletion and the surviving
   event history. Test both database engines and repeat in reverse order.
4. Extend the matrix for any additional features. See `test_files.php`,
   `test_quotes.php` and `test_browser.php` for attachments, PDF contents,
   rendered controls and offline state. Record any untested features.

## Installation and settings

Run `make audit file=config` to check the selected database driver, the runtime
directories and the PHP requirements reported by SaltOS's Composer check.
Audit supplies the private directories. A CLI process loads SaltOS configuration
and checks its response to a missing upload directory using an in-memory setting.
An HTTP test follows a text attachment from upload to storage and trash.

The session test checks the default lifetime and changes the short lifetime to
30 minutes in the temporary instance. The normal case teardown restores the
original configuration. The filter test saves the same filter name for three
users, deletes one copy and checks that the others retain their own settings.

These checks apply to the temporary deployment. Production filesystem permissions
and web server settings require separate review, and the published advisories of
the dependencies are checked with `make advisories`.

## Deployment and cleanup

Run `make audit file=deployment` to exercise the production packaging script
and the CLI cleanup task in the temporary installation.

The packaging test starts with the development tree of a synthetic web and
app tree. It runs `scripts/makepublic.php` twice, checks the public links, the
link to the entry point of the API and the removal of the generated files, and
verifies that the source files remain intact. The fixtures cover the sources
of the client, the files of the libraries, minified JavaScript, source maps,
modules, styles, help pages, tester files, Composer vendor files, PHP and
declarative app definitions. The working frontend stays unchanged.

The cleanup test runs `php index.php gc` directly. It compares current,
two-day-old and 31-day-old files with the default one-day and 30-day limits.
It also stages real HTTP uploads and moves attachments to trash by deleting
a customer. The test backdates one database row in each pair and verifies
the resulting files and rows. The filesystem test covers files without rows.

### Evidence to collect for a deployment

| Item | Evidence outside the isolated suite |
|---|---|
| Web root | Active site configuration and release build. The Apache and nginx templates publish `code/public`. The shared hosting recipe uses `scripts/server.htaccess` at the code root. |
| Runtime | Effective PHP and database versions, selected site configuration and the service accounts used for HTTP and scheduled tasks. Omit credentials. |
| Cleanup | Effective cache and trash intervals, scheduler timezone, last successful run and next due run. The default `code/api/xml/cron.xml` schedules `gc` at 22:00. |
| Logs | Retention period, responsible service, archive destination and evidence of the most recent expiry run. The tested cleanup leaves the sample log files intact. |

The suite runs the CLI task directly and serves the installation with the nginx
and php-fpm of the `saltos4server` container. It does not validate the live
scheduler, Apache, the nginx of a deployment or hosting overrides.

## Diagnostics and log rotation

Run `make audit file=diagnostics` to submit synthetic events and JavaScript
error reports over HTTP. The test omits each required report field in turn,
checks the JSON error and verifies that no partial report is written. It
then checks that complete reports and ordinary messages go to separate files.

A temporary 1024-byte limit triggers two rotations. The test compares each
gzip archive with the previous active file and reads all three generations
through Files log. Eva receives list and view permissions for this case.
Alice can submit an event but cannot list or view the files.

The instance restores its original configuration and files after each case.
Rotation preserves older messages. This test makes no assumption about a
deployment's retention period or scheduled deletion of archives.

## Third-party dependencies

Run `make audit file=dependencies db=sqlite` for a local check without starting
a database or contacting package repositories. The full suite repeats this
check for each engine.

SaltOS tracks upstream releases with `make libs`. That command can update
`scripts/checklibs.txt`. Audit reads the file without changing it and checks
entry structure, unique identifiers, URL syntax and nonempty patterns and
decoded references. It checks coverage of the API, web and application
`lib/licenses.yaml` catalogs except for the Atkinson and Gorri Sans fonts.
Some feeds track dates or prereleases. A saved feed value is not necessarily
the version deployed by SaltOS.

For each Composer project in `code/api/lib` and `code/apps/*/lib`, the test
compares production package names, versions and source and distribution
references in `composer.lock` and `vendor/composer/installed.json`. It checks
direct package constraints and reads each installed package's own manifest.
Each project has its own lock file, so versions can differ between projects.
The standalone PHPass check reads the package name and checks for its class
file and a nonempty version file.

The checks cover local metadata. They do not authenticate file contents,
check advisories or determine the versions in the built frontend.

### Reviewing published advisories

Keep the dated review separate from the reproducible local tests. For each
release or dependency change, record the revision and the actual package
name, version and path. Keep separate entries for different installed copies.

1. Run the local dependency tests. Reconcile any metadata mismatch before
   selecting the version to review. Use `make libs` for release tracking and
   `make advisories` for the published advisories of the versions in use.
2. For each Composer project, review published notices for its production
   lock file, including indirect packages. The [Composer audit documentation](https://getcomposer.org/doc/03-cli.md#audit)
   describes the locked, production-only and JSON report options.
3. For standalone libraries, frontend assets and runtime components, match
   the shipped version to the maintainer's notices. The [GitHub Advisory Database](https://docs.github.com/en/code-security/how-tos/report-and-fix-vulnerabilities/fix-reported-vulnerabilities/browse-advisory-database)
   supports package and ecosystem filters. Record unknown versions or
   unavailable sources as pending.
4. Record the review date, source URL, advisory ID, applicable version
   range, decision and rationale, responsible maintainer and next review.
   Store the review privately. After a change, verify the shipped version
   and repeat the relevant app tests on both engines before closing the item.

## OWASP ZAP

`make audit file=zap` checks the API with OWASP ZAP, an independent security scanner. It is excluded
from the default run in `scripts/phpunit_audit.xml` because it needs the image of ZAP and takes a
long time, more than one hour for each engine: the scan of the routes and the blocks of the records
and the sends of the emails take most of it, and the rest of the tests take a few minutes. Each test
of ZAP is a file of its own, `audit/test_zap_NAME.php`, with the code shared by all of them in
`audit/lib/zap_test.php`, so a failed test is fixed and repeated alone, as `make audit
file=zap_emails db=sqlite`, the tests are `passive`, `active`, `frontend`, `records`, `emails`,
`sendmail`, `certs`, `admin` and `widgets`. Each active scan writes its progress in
`audit/reports/zap-NAME-ENGINE.progress`, a line for each phase, and each scan leaves its report and
the log of ZAP in `audit/reports/zap-NAME-ENGINE.html` and `.log`, ignored by git and out of the
reach of the gc, to be reviewed. Each test also writes a summary for humans in
`audit/reports/zap-NAME-ENGINE.txt`: the requests and attacks sent, the attacks and the minutes of
each phase, the markers, answers, log entries, data and versions checked, the alerts of ZAP and the
result, and `audit/reports/zap-summary-ENGINE.txt` joins the summaries of all the tests of the
engine. Each summary names the code of its run, as `Code: SaltOS r3004 (f72f006ac)`.

The test starts one ZAP daemon of the `saltos4-zap` image with `docker run --rm --network host`,
without access to the marketplace of ZAP, so every run uses the rules of the image. Its API
listens only on the loopback interface with a random key, and it attacks the nginx and php-fpm
of the `saltos4server` container of the installation. Before ZAP records anything, a visitor
without session, a user without permissions and a user with the permissions of the admin
request every route of every app, with and without a record id, and only the requests that
exist and do not write are kept: no request may be an internal error, and every app must have
a valid request. The kept requests pass through ZAP as a proxy, with a sales user that lists,
views, edits and creates customers, the admin that deletes a customer created for it, the
two-factor authentication without valid logins: its status, its disable and a login with a
wrong code, and the writes of the apps with their own queries by users with the permission: a
quote, a user and a group created for the scan, a saved filter and the change of the own
password. The answers of these requests are checked. ZAP analyzes the answers with its passive
rules, as the security headers, the cookies, the errors and the information disclosed, and the
active scan repeats the recorded requests with the attacks of its active rules, as SQL
injection, cross site scripting, command injection or path traversal. The rule of the DOM based
cross site scripting is disabled, because it opens each answer in a browser and the answers of
the API are JSON that the client paints as text. Of the alpha rules of the image, only the time
based SQL injection of SQLite is enabled, the other database engines have their time based rules
in the release rules.

The attacks have two limits. The route of the API lives in the query string without a value, as
`?/app/customers/view/1`, and ZAP only appends its payloads to it, so the segments and the ids of
the route are not attacked one by one: the fields of the requests are. And the rule of the stored
cross site scripting sends no attack, because the answers of the API are JSON and not pages where
ZAP can find its stored values: the stored markup is checked by the `browser` test, that paints it
in the client.

The active scan runs in two phases: first it attacks the requests that only read, and then the
requests that write, as the authentication, the uploads and the actions that create, update,
delete, send, move, index or save the filters of the records, listed by the `WRITES` constant of
`audit/lib/zap_test.php`. So the records created by an attack never change the answers that the
rules of the injections compare. After the scan, a sample of 500 attacks of each phase, kept in
`audit/reports/zap-NAME-ENGINE.phases`, is checked: every attack of the first phase reads and
every attack of the second one writes. After the active scan and the isolation tests, the
sessions of the recorded requests are checked out of ZAP: they must still be valid, because a
revoked session answers 401 to the rest of the attacks and the checks would pass without testing
anything.

Every scan fails with any alert, except the ones listed with their reason, risk and urls in the
`ACCEPTED` constant of `audit/lib/zap_test.php`: the names of the routes of the tokens log and the
passwords contain the words token and pass, ZAP identifies the login request, the token of the
login and of the change of the own password, the requests that create a user or change its
password and the name of the node of the expire password switch, the answers change with other user agents because the token is bound to the browser of the
login, and because nginx redirects `/api` to `/api/` with the port of the container, and the logins
log, the tokens log and the source of an email, with its `X-Originating-IP` header, show the private
address of the gateway of the container, as they show the addresses of the clients of an intranet. In the client, the help pages keep their
styles inline, the pages of nginx for the directories and the missing files have only the policy of
its headers and are padded for Internet Explorer, the index allows its inline handlers by their
hashes and the inline styles of the libraries and of the bodies of the emails, and the comments and
constants of the code look like disclosures. The md5 hashes of the names and contents of the
uploaded files can contain a run of digits that looks like the number of a credit card, and this
alert is only accepted when every copy of the number in the answer is inside a hash. The rule of the
source code included by a file name compares the answers to an empty value and to a random one, that
differ by design in the uploads and the signature of the emails, that return the data they receive,
in the search and the order of the lists, and in the numbers of the lines of a quote, where an empty
value is accepted and a text is rejected. The answers of the API forbid their storage and the
static files can be stored, the minified libraries contain calls to `eval` that the policy of the
index blocks, the root answers the index with the rewrite headers of other proxies, the tester app
shows an example of SQL, and the client sends the `Cross-Origin-Resource-Policy` and
`Cross-Origin-Opener-Policy` headers but not the `Cross-Origin-Embedder-Policy`, that would block
the frames of the client. An entry can also be limited to the attacked parameters, as the lists of
the config log, whose pages change between two requests because each list saves its filter in the
same table, and the parameters of all the lists for the time based rule of SQLite, that only
compares times: the search escapes each word inside a `LIKE`, and a search with
`randomblob(100000000)` answers as fast as a plain one, while the function alone takes half a
second. Each test keeps the entries that its alerts used in
`audit/reports/zap-NAME-ENGINE.accepted`, and the summary of the engine lists the entries that no
test used, to review or remove them.

### Frontend

`test_frontend` requests the client as a browser does: the index, every static file of the public
directory, a missing file and the directories. The passive rules check the policies, headers and
contents of the answers, and the active rules look for hidden, backup and traversed files. The
help pages of the apps and the page of the network check carry their own content security
policy, without scripts in the help and with only the hash of its script in the ping, so they
do not depend on the headers of the web server.

### Isolation between users

The rules of ZAP find injections and leaks of the server, but an answer with the data of another
user is a normal answer for them. The isolation tests give ZAP that check. Carol, a user of the
`sales_b` team, is the victim: her data carries unique markers, random words that only exist in
her data. Alice, a user of the `sales_a` team, Grace, a user without permissions, and a visitor
without session request that data through ZAP, with the ids of Carol and mixed with their own
ids, and the active scan repeats those requests with its attacks, in the same two phases. The
answers of these requests are checked before the scan: the own requests of each user are
valid and the requests to the data of Carol are rejected. After the scan the test checks three
things:

- No answer recorded by ZAP contains a marker of Carol, as is, escaped in JSON or in base64 as
  the downloads, unless the request contains it too, as an echo of the input, so the searches
  of the data of Carol use only a part of her markers. The answers to the admin and to Eva, the
  supervisor with the certificates, are skipped, because they see all the data by design.
- The access log of each app has no entry of Alice or Grace on the records of Carol. SaltOS logs
  a view, a download or a PDF only after its checks, so this also covers the PDFs, where the
  markers are compressed.
- The data of Carol is unchanged: her records, controls, versions, attachments, notes, lines,
  pending uploads, emails, folders, certificates, users, groups, permissions, passwords and
  sessions, and the contents of her files. The hash chain of the versions of all the records of
  the apps is valid.

Each block prepares its own data, runs its own ZAP and is independent of the others:

| Test | Apps | Checks |
|---|---|---|
| `test_records` | Customers, a YAML app, and Invoices, an app with its own XML | records, attachments, notes, versions, access log and uploads, the code shared by all the apps, and the products, the issue and the PDF of the invoices |
| `test_emails` | Emails and Emails accounts | the passwords of the accounts, the emails, attachments, source, PDF, states, moves between accounts, folders, signatures and addresses |
| `test_sendmail` | Emails | the replies and the forwards of the emails, in their own test because each send creates an email and the sends of an instance are done one by one |
| `test_certs` | Certs | the certificates are shared by the users with permissions and denied to the others, and the name of a certificate with shell syntax never runs |
| `test_admin` | Tokens, logins, trash, config, push, cron, upload and files logs, DB stats, users and groups | the data of Carol in the apps of the admin, and the attempts of Alice to raise her permissions, join other groups, change the password of Carol, create a user or close her sessions |
| `test_widgets` | Dashboard and the widgets of every app | the summaries of the widgets of the invoices and the last emails, with the emails and a closed invoice of Carol, the widgets show only what the user can list |

## Browser and documents

Run `make audit file=browser` from the repository root to test two sales teams
in a single Chromium profile. Add `db=sqlite` or `db=mariadb` to select one engine.
The full `make audit` includes this test.

Use the built frontend in `code/public` and the Node.js environment used by the
frontend tests. The browser test requires Node.js and npm on PATH, Puppeteer
available to Node, Chromium at `/usr/bin/chromium` and the OpenSSL command.
The makefile sets NODE_PATH to the global npm module directory.

The test starts an HTTPS server on a temporary loopback port. Chromium accepts
the public key of the temporary certificate for this run. The server forwards
API calls to the audit instance. It first returns HTTP 503 for API calls while
static assets remain available. A separate step takes both the tab and the
service worker offline in Chromium and reloads the frontend. The test checks the SaltOS
service worker response source and compares the returned and displayed customer
names with the expected team. It also checks each row's view, edit and delete
permissions in the API response and the rendered menu against the same team
policy. Browser storage persists across the two logins.
The browser profile is discarded when Chromium closes.

The second case edits a customer offline, cancels logout at the pending changes
prompt and reconnects. SaltOS handles synchronization through its online event.
The test checks the queue, the number of submitted edits and the author in the
database.

The third case confirms logout while offline. It verifies that the first user's
queue is empty before reconnecting and signing in as a different team. It checks
that the discarded edit never reaches the API and the original row stays intact.

The fourth case expires an active session in the temporary database after the
customer list is visible. Reloading must trigger a failed session check, clear
local session fields and return the user to the login form.

The default viewport is 1920 × 1080. `make audit` repeats the browser cases at 800 × 600
when they are selected, using `SALTOS_AUDIT_COMPACT=1`.

Run `make audit file=quotes,invoices` for PDF isolation checks. These require
`pdftotext` from Poppler on PATH and check extracted text across customer
documents, including quote revisions and proformas.
