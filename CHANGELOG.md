# Changelog

All notable changes to SaltOS 4 are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
Each release is identified by its version and by its revision (`rN`, the
git commit count), as shown in the About dialog (`SaltOS v4.1 rN`).

## [Unreleased]

### Upgrade notes
- Emails already in Trash or Junk have no move date and are never purged. Empty both folders once by hand after updating.
- The email accounts now validate the certificates of the servers. Enable the new Insecure option in the accounts with a self-signed or expired certificate.
- The color mode and the theme of each user return to their defaults once. Choose them again in the profile.
- The events of the layouts no longer contain JavaScript. An instance with its own `brand/onclick` in its `config.xml` must use the name of an action instead, as `about`.
- The existing Mroonga fulltext indexes keep the old tokenizer. Delete the `xml/dbschema.xml/%_index/indexes` keys of `tbl_config` and run the setup to rebuild them.
- The colors no longer accept an opacity suffix, as `primary-75`, and the render throws an error. Remove the suffix from the `color` of the manifests of your own apps.
- The Material render no longer uses the class names of Bootstrap for its components and states. The custom CSS or JavaScript of an instance that styles or selects them (as `.btn`, `.form-control`, `.modal-body` or `.active`) must use the new classes and attributes described in the Material class names section of the developer docs.
- The web server publishes `code/public` instead of `code/web`. Change the document root of the web server to the `public` directory, and run `scripts/migrate_instance.sh` inside each instance, that creates its `public` directory and replaces its `web` directory by a link to the sources.
- The history of the repository was rewritten to remove the screenshots of the tests and the generated PDFs. Clone it again, or update an old clone with `git fetch` and `git reset --hard origin/master`, because `git pull` fails.
- The `brand/width` and `brand/height` keys of `config.xml` are replaced by `brand/login` and `brand/navbar`, each one with its own `width` and `height`. Move the sizes of the own brand of an instance to the new keys.
- Run the setup after updating to create the `tbl_users_logins` table of the login attempts, without it the logins fail. The attempts are never removed.
- The `X-Real-IP` header is only used when the request comes from an address of the new `server/trustedproxies` setting, by default `127.0.0.1,::1`. A reverse proxy on another host or container must be added there, otherwise all the clients share the address of the proxy in the tokens, the logs and the limits of failed logins.
- The remote images of the emails are no longer downloaded from the server itself, link local addresses or private networks. List the hosts or networks of the intranet that serve images in the new `emails/imageshosts` setting, as `192.168.1.20` or `10.0.0.0/8`.
- The bodies and the footers of the modals, the toasts and the offcanvas, the titles of the tables, the lists and the trees, and the labels, tooltips, placeholders, titles and texts of all the widgets are painted as text. The own apps that pass HTML as a string must pass nodes instead, and the cells with HTML must use the `html` type of the table.
- The API answers its errors with an HTTP status other than 200, with the same JSON (see the HTTP status codes section of the developer docs). The own clients of the API must read the JSON of the answers with any status. The own code that calls `show_json_error($msg, true)` must use `show_json_error($msg, ['logout' => true])`.
- The selects of the forms only offer the records that the user can list, and the insert and the update reject the ids that the user can not list. Grant the `list` permission of the catalogs (company, taxes, payment methods, statuses, types, products and employees) to the users and groups that use them in their forms.
- Run the setup after updating: `app_meetings.customer_id` gets its foreign key to the customers, and `app_leads.assigned_to` changes from text to an integer with a foreign key to the employees.
- The recipes of the web servers send the `Cross-Origin-Resource-Policy`, `Cross-Origin-Opener-Policy` and `Permissions-Policy` headers. Add them to the configuration of the web server of each instance, as in `scripts/server.nginx.conf`.
- The client has a manifest to install it as an app. Add the link `public/manifest.json` to each existing instance (`ln -s ../../code/public/manifest.json` inside its `public` directory), or run `scripts/migrate_instance.sh` again, otherwise the browsers do not offer the install.
- The recipes of the web servers send `Cache-Control: no-cache` for the `index.html`, so the browsers never load an old client after an update. Add it to the configuration of the web server of each instance, as in `scripts/server.nginx.conf`.

### Added
- Date filter in the search form of the lists: the `datefilter` key of the YAML apps (logs, meetings, purchases, work orders and employees) and the helpers of `datefilter.php` for the XML apps (quotes, invoices, files log and DB stats).
- Logins log app (core group) to audit the attempts to login and to renew the password, with their address, browser and result.
- Automatic purge of Trash and Junk per account: delete option and days in each folder.
- The hash keeps the filters and the open panel as params (`#/app/X/?/k1/v1`), so the history can go back to each search and panel.
- Demo data for the push, cron, upload, trash, logins, files and DB stats logs (`setup/common`).
- Demo data for the users and groups apps (`setup/users`): two groups with the permissions of their apps, a user with the two-factor authentication registered, a user with its password expired and a disabled user, with their tokens and filters for the tokens and config logs.
- The emails help describes the search form and the Move and Send/Receive buttons, with screenshots of the search form and the folders.
- `scripts/benchmark.sh` measures the API with the cli, fcgi and curl clients for each PHP version, using its own private php-fpm and nginx, and reports the app time measured by php-fpm. `scripts/saltos_client.c` can send an Accept-Encoding with `SALTOS_ENCODING`.
- The widgets support a readonly mode (`readonly`, `set_readonly` and `saltos.app.form_readonly`): the fields can be read, selected and copied but not modified.
- A visible keyboard focus ring in checkboxes, switches, links and menu items, and stronger borders and texts when the system asks for more contrast.
- `make audit file=zap` sends the requests of the audit to every route of every app through OWASP ZAP, repeats them with the attacks of its active rules and fails with any alert except the accepted ones, excluded from the default run. ZAP attacks first the requests that read and then the ones that write, so the writes never change the answers that the rules compare, and uses its beta rules too, and the time based SQL injection of SQLite of its alpha rules, from the image built with `audit/Dockerfile.zap`. The writes of the apps with their own queries, as the quotes, the users, the groups, the filters and the own password, are also sent by users with the permission, and the sessions of the recorded requests must still be valid after the attacks.
- The ZAP audit checks the client, its index and static files, and the isolation between users in six blocks (records, emails, sendmail, certs, admin and widgets): another user, a user without permissions and a visitor attack the data of a user with markers, and no answer may contain a marker, no access may be logged and no data may change. Each test of ZAP is a file of its own, run alone as `make audit file=zap_emails`, and `make audit` accepts `name` to run one test of a file.
- The browser audit checks that the markup stored by a visitor without session in the login and the browser of a failed attempt, and by a user in the name of a customer, is shown as text in the screens of the logins log and of the customers.
- `make advisories` checks the published advisories of the versions of the dependencies in the OSV database, with `scripts/checkadvisories.php` and `scripts/checkadvisories.txt`, for the same dependencies than `make libs`, and updates the versions of the file that differ from the installed ones.
- `make docs file=audit` generates the documentation of the audit tests (`docs/audit.t2t` and `docs/audit.pdf`) from the comments of `audit/`, and `make docs` includes it.
- `make audit file=references` checks the options of the selects that point to the customers and the invoices, the references to the records of another team and the isolation and the PDF of the workorders.
- The hardening audit sends values that try to break the SQL, or that are not strings, in the search, the order, the page and the dates of the lists of all the apps, and the ZAP audit attacks these parameters. It also sends a user agent and a language with SQL and markup, that ZAP does not attack.
- `make audit file=twofactor` checks the login with the code of the authenticator app, reused codes, the registration and the disable from the profile, the registration forced by the configuration, and the reset and the history of the users app, and the ZAP audit attacks the parameters of the two-factor authentication.
- The invoices audit checks that the charts of the invoices only summarize the invoices that the user can list, and the browser audit that the charts show the markup of their labels as text.
- `make audit`, `make utest file=all` and `make ujest file=all` keep a summary of the last full run, with its time, its code (`rNNNN` and the hash), its tests and its line coverage, and `make docs` adds it as the Results chapter of the audit, phpunit and jest documentation.
- Two-factor authentication with the codes of any authenticator app (TOTP). Each user enables or disables it in the profile, the administrators enable, disable or reset it in the users app, and `auth/forcetwofactor` requires it to all the users. The user registers the app with a QR code in the profile or in the next login.
- The users app can store the password already expired (Change the password in the next login), so the user sets a new one in the first login, and `auth/forcenewpass` does it with all the passwords set by the administrators.
- The API and the recipes of the web servers send the `Cross-Origin-Resource-Policy` header, so other sites can not load the answers and the files, and the recipes also send `Cross-Origin-Opener-Policy` and a `Permissions-Policy` that only allows the fullscreen and the clipboard.
- Several sessions per user: a login keeps the other sessions up to `auth/maxsessions` (5 by default) and closes the oldest. The profile lists the active sessions and closes the other ones.
- The `nowrap` attribute of the columns of the table widget paints their cells without line breaks.
- The client can be installed as an app from the browsers (Chrome, Edge and Safari), with the manifest of the web app and the SaltOS icons. The bar of the browser follows the theme and the color mode.
- The Docker images (`server`, `devel` and `demos`) install the PHP brotli extension, so the API compresses with brotli the answers to the browsers without zstd.

### Changed
- The first start of the `saltos4server` image creates a clean installation without sample data, with `auth/forcenewpass` and `auth/forcetwofactor` enabled, so the first login of the admin asks for a new password and registers its authenticator app.
- The versions keep a hash of the fields marked with `password="true"` in the dbschema, as the passwords of the email accounts, a HMAC-SHA256 with a key derived from `server/cryptkey`, and the history shows them masked, marking the versions where they change.
- The fields marked with `password="true"` are stored encrypted when the new `server/cryptkey` setting has a key, and the new `setup/cryptkey` action encrypts the existing passwords or changes the key. The `saltos4server` image creates a random key in its first start.
- The web server publishes `code/public`, generated by `make web` with the bundles of the client, a link to the entry point of the API and links to the public files of the web and the apps, so the sources of the client and the readme, license, version and recipe files of the libraries are not public anymore. `code/web` only contains the sources: its `index.html` and `proxy.js` load each file and work as is with `make devel`, and `make web` reads from them the files of the bundles instead of the lists of the makefile.
- The audit serves each installation with a disposable container of the `saltos4server` image, with nginx, php-fpm and, on MariaDB, its own server with Mroonga, as in production, instead of `php -S` and the `saltos4db` image.
- The API answers its errors with HTTP status codes and the same JSON: 400 for the malformed requests and the missing fields, 401 without session, 403 without permission and for the actions of the command line requested from the web, 404 for the unknown requests, apps, actions and routes, 405 with `Allow` for the other methods, 409 for the validations of the users and groups, 429 for the blocked logins and 500 for the internal errors. The `<check>` nodes accept a `status` attribute, and `show_json_error`, `show_php_error` and `output_handler_json` receive the status in an array of extra options. The client and the service worker process the errors with JSON as the other answers, never replace them with the cached copy and discard them from the offline queue.
- The dashboard core block gains a row: the Emails button moves there from the CRM block and the DB stats button from the HR block, together with Tester, and the sales widgets move one row down.
- The Tester app is no longer open to every user (`allow: 0`): a new installation grants it to the admin user and group, the existing installations must grant its `main` and `menu` permissions to the users or groups that need it.
- The incoming and SMTP servers of the email accounts validate the certificate, unless the Insecure option of the account is enabled.
- Updated libraries: tcpdf, tc-lib-pdf, joditeditor, md5, gridstack, phpspreadsheet, interactjs, symfony/yaml, mroonga, phpmailer, fpdi, jsuites, semver, zxcvbn.
- The web client reads and builds the hash with `saltos.hash.decode` and `saltos.hash.encode` instead of positions; unknown hashes throw an error.
- The API decodes the app requests with `decode_route()` and `encode_route()`, and the XML files read `route/*` instead of `rest/*` positions; unknown routes return an error.
- The render functions `*_bs_theme` and `*_css_theme` are renamed to `*_mode` and `*_theme`. The render provides the list of themes and the default theme.
- The events of the layouts use the names of actions registered in `saltos.actions` (`onclick="search"`, with an optional `arg`) instead of JavaScript code, and the `<javascript>` node uses `<action>` instead of `<inline>`. The render no longer evaluates code.
- The `onclick` flag of the list widget is renamed to `clickable`.
- The SQLite semaphore timeout is raised from 10 to 50 seconds, like the lock wait of MariaDB.
- The Mroonga fulltext indexes use the `TokenBigramSplitSymbolAlphaDigit` tokenizer, so the search also finds parts of words, like the LIKE search.
- The components of the Material render use their own classes, with the `md-` prefix and the names of Material Design 3 (`md-btn`, `md-field`, `md-dialog`, `md-snackbar`, `md-menu`, `md-list`, `md-table`...), and its states use native attributes (`disabled`, `aria-current`, `aria-selected`, `aria-pressed`, `aria-expanded`, `aria-invalid`) instead of classes. The grid and the utilities keep their names.
- The alerts validate their color like the buttons and the dropdowns.
- The empty zones of the Material render show a scene where the logo jumps over some cards of a list, with a neutral message that is translated and valid for all the apps, instead of the plain logo.
- The `multiselect` of the YAML apps applies the `where` of the select spec, as the `select`.
- The web client uses a Material Design 3 render, with its own CSS and JavaScript, Material Symbols and generated themes, instead of Bootstrap.
- The view screens show the fields as readonly instead of disabled, and the disabled fields are dimmed like in Material Design 3.
- The help of each app is an HTML page with its diagrams embedded, painted with the theme and the mode of the user, instead of a PDF.
- The PDFs of the documentation are no longer stored in the repository. They are published at https://www.saltos.org/docs/ and `make docs` generates them.
- `make docs` keeps the documents whose only changes are the revision and the date, and skips the PDFs and the help pages that are up to date. `force=1` generates all of them.
- The developer manual is generated from the `agents/*.md` files, one per topic, and `AGENTS.md` is the index that the AI agents read first.
- The screens use the same spaces everywhere, the contents start just below the top bar, the logo is aligned with the drawer labels and the active item of the open drawer is one pill.
- The brand of the login uses all the width of the box and the brand of the top bar keeps its proportions. `brand/mask` chooses between the theme color and the original colors of the image, and an invalid size throws an error.
- The tables of the lists use all the width of the zone, like the lists.
- The `layout` of the groups, apps and widgets of the manifests is optional. The items without it are not shown in the dashboard, and a layout that is not valid throws an error.
- The page of the app sets a Content Security Policy that limits the requests and the images to the own origin and blocks plugins, other base urls and forms to other sites.
- The Content Security Policy only allows the scripts of the files of the own origin and the hash of the inline script of the dark mode (`script-src`), and only the inline event handler `return false` used by jspreadsheet, without `eval`: `saltos.core.require()` loads the libraries and the files of the apps with `script` and `link` tags instead of inline code, and the files use their sha384 hash (`?sha384-...`) both as cache busting querystring and as `integrity`, instead of the md5 (`scripts/md5sum.php` is merged into `scripts/sha384.php`, and the new `scripts/csphash.php` adds the hash of the inline script to the policy).
- The title of the contents that replace the list in its column, as the PDF viewer of a file in a narrow screen, is shown in the top bar instead of being discarded.
- `make ujest file=all` runs all the tests except the screenshots and the diagrams, that are run by name, and `make ujest_by_parts` is removed.
- `make web` writes the minified js files and the help pages of the apps as files of the public directory instead of links, minifies the help pages and the ping page, and `file_with_min()` and `file_with_hash()` use the files of the public directory.
- The versions keep a cache of the last state of each record, in a row with `ver_id` -1, so a new version no longer restores all the previous versions. The writes of records with many files, notes or lines are several times faster.
- The toolbars and the rows of buttons that do not fit in one line use one line with horizontal scroll and only show the icons of the buttons, at any width, and keep their labels when they fit. In the phones the forms of the panels use one column. The rows of type `buttons` get the `md-buttons` class.
- Clearer icons for the reset button of the search forms and for the Send/Receive, Source and Mark buttons of the emails app.
- The buttons and the dropdowns accept `keeplabel` to keep their label when the toolbar or the row of buttons only shows the icons, used by the Reply button of the emails.
- The toolbars and the rows of buttons that scroll fade the sides that have hidden buttons.
- The short switches of the invoices, the emails, the emails accounts, the company, the payment methods and the taxes are shown two per line in the phones.
- The fonts and the images of the css, the icons and the manifest of the web app and the brand image carry the sha384 hash of their contents as querystring, so the browsers download their new versions without clearing the cache.
- The answers of the API only send `Cache-Control: no-store` as cache header, do not compress the images and respect the encodings refused by the client.

### Removed
- `scripts/makeapps.php` and `scripts/debug.php`, replaced by `scripts/makepublic.php` and `scripts/webfiles.php`.
- The gallery, card, accordion, tabs, pills and vpills widgets and the collapse option of the buttons, not used by any app, and the venobox, masonry and imagesloaded libraries. The rating widget of the tester is now only an example in the developer docs.
- The opacity suffix of the colors (`primary-75`), only used by the colors of the apps in the manifests, and its support in the buttons and in the navbar.
- The Bootstrap render and the bootstrap, bootstrap icons and themes libraries.
- The `file`, `cache`, `name` and `extra` options of `output_handler()` and its ETag, not used since the API only sends dynamic contents and the web server sends the static files.

### Fixed
- Saving a user from its screen answered an internal error, because the empty sheet of the permissions had more columns than the permissions, the empty sheet uses the size of its columns and rows now.
- The selects of the forms offered all the rows of the other table, as the customers and the invoices of other teams in the workorders and the meetings, and any id could be saved. The options only include the records that the user can list, and the insert and the update check the foreign keys of the main table and the subtables.
- `current_user()` kept the user of an old token when the login of the command line did not change. The login of the command line has precedence over the token now.
- `make docs file=audit` stopped at the reports of ZAP and kept the old documentation of the audit.
- A negative page in the lists gave an internal error on MariaDB.
- The history of changes showed no changes and the tables lost the colors of their cells, their classes were missing in the Material render since Bootstrap was removed.
- The waiting page of the server and development containers never reloaded when the instance was ready, because the API answers 404 to its unknown request now.
- The help of the apps was not shown, because the headers against the frames of other sites also blocked the frames of the own site, and the frame widget failed when its document was not accessible.
- The backtraces of the errors of the client were not mapped to the sources when the hash of a file contained a slash, and the errors without stack were not reported to the server.
- A spreadsheet that received empty data, as an invoice without lines, failed to paint and broke the screen, it shows the empty sheet now.
- The help pages of the apps and the page of the network check had no content security policy of their own, they carry a strict one now, and the policy of the client limits all its contents to the site with `default-src 'self'`.
- The charts of the invoices in the dashboard summarized the invoices of all the users, they summarize only the invoices that the user can list now.
- An upload with an invalid base64 answered an internal error instead of being rejected.
- Some requests of the client answered an internal error: the PDF of the apps without PDF and the help of an unknown app answer 404, and the certificate insert without files, the email without a sender account of the user and the test of an account without server answer 400.
- The unit tests of the add action log in before adding the messages, and the colorize test of the output no longer depends on the standard input of the run (`unbuffer` without `-p`).
- The Help item of the Tester app was denied: its manifest declares the `help` permission now.
- The Tester app restores the panel of the url after a reload, as the other apps, initializing its screen with the `init` action.
- Users of one team could move a line of their own quote or invoice into a document of another team, change the id of a register or create one with a chosen id. The insert and update actions reject the id and the link fields of the subtables.
- Deleting an attachment that does not exist moved the whole files directory of the app to the trash.
- Logins without a limit of failed attempts. Every attempt to login or to renew the password is stored with its address, browser and result. Five failures of a login from the same address, or twenty from the same address, within fifteen minutes lock it for fifteen minutes from the last failure (`auth/loginattempts`, `auth/loginaddrattempts`, `auth/loginwindow`), and the response time no longer reveals which logins exist.
- Any client could choose the address stored in the tokens and the logs with the `X-Real-IP` header.
- Disabling a user did not close its open sessions.
- Anonymous requests could write in the logs with `add/log` and `add/error`, both require a session now.
- Quotes and proforma invoices could be saved without an issuing company. The company is required in the form and checked by the server.
- Saving offline in a compact screen reported a JavaScript error when the list was not loaded.
- A list of ids in the PDF of a quote, an invoice or an email checked only the first one, so it could include documents of another team. All of them must be allowed now.
- The name of an attachment was shown as HTML in the title of its viewer, so a file or an email attachment with markup ran its code in the session of the reader. The titles are text now.
- The nickname of a certificate, taken from the uploaded file, was passed to the shell without escaping, so it could run commands in the server. All the arguments of the certificate commands are escaped.
- The PDF of an email could include files of the server with frames or objects in its HTML. It only loads the font and inline images now.
- Users with permissions of their own or of their group could not open the PDF, the body or the attachments of an email.
- Users with permissions of their own or of their group saw only some lines and taxes of a quote or an invoice, and saving it removed the hidden lines.
- Emails could not be sent with the interface in English.
- The remote images of an email were downloaded by the server from any address chosen by the sender, including the server itself and its network, and without a time limit. Each address and redirection is checked now, public addresses use the ports 80 and 443, and each download stops after 10 seconds.
- The widgets painted as HTML some data received from the server: the titles and the footers of the tables, the texts of the lists, the options of the selects and the datalists, the nodes of the trees, the bodies of the modals, the toasts and the offcanvas, and the raw errors of the server. A folder of an email account, a saved filter or an option with markup ran its code in the session of the reader. All of them are painted as text, and the links of the tables only accept the http, https and mailto protocols.
- The body of the emails is shown in a sandboxed frame without scripts, forms or navigation of the app.
- The cron tasks of all the users put the login of each user without escaping in the shell command that launches them, so a login with shell syntax, set by any user with permission on the users app, ran commands in the server. The logins and the commands are escaped, as the paths of the import of big spreadsheets, the revision of git and the PDF of the emails.
- The conversion to text of the images, used by the search of the files and the attachments of the emails, decided the format by the contents, so a PostScript or a SVG uploaded or received with the extension of an image was run by Ghostscript or the SVG renderer of the server. Each image is read only with the decoder of its type, the other types are not converted, and the arguments of all the conversion commands are escaped.
- The labels, tooltips, placeholders, initial values, titles and texts of the widgets, the menus and the drawer were written inside the HTML of their templates, so a text with quotes or markup broke the widget or ran its code. They are added as text and attributes after the template.
- The answers of the API and the files of the web could be sniffed as other types or shown inside frames of other sites. The API sends the headers that prevent it, and the recipes of nginx and apache send them for the files of the web (the apache recipes need the headers module).
- Reply, reply all and forward check the permissions of the original email.
- Double click on a file of the view screen opens it again.
- The page stops processing a response when a new version reloads it.
- Changing the app in the same tab clears the previous screen.
- An unfinished OCR output (tesseract timeout or restart) no longer breaks the indexing.
- Enter in the retype password field of the profile updates the password.
- The Download button of the PDF view of a whole email or register downloads the file.
- The widgets that use libraries (editors, spreadsheets, charts, PDF viewers, tags) release their memory, listeners and workers when they leave the screen.
- The states of the emails (New, Read...) are translated in all the pages of the list and in the dashboard widget.
- The PDF viewer loads its loading icon, the CSS of pdfjs pointed to a missing path.
- The PHP caches of the XML and YAML files are named by their contents, so opcache can no longer return an old version when it cannot be invalidated (cli, other PHP-FPM pools, `opcache.restrict_api`, `validate_timestamps=0`).
- The disabled items of the lists of the Material render are shown with the disabled opacity and can not be clicked or focused.
- The password field of the Material render uses the same corners in the input and in the button, and the focus and the invalid state paint both parts as one field.
- A page loaded before an update of the server reloads itself when it loads a library on demand whose contents changed, instead of failing with a hash error. The reload is decided by the X-About header of the API, like the other updates, so a library that does not match the server still fails without reloading.
- The error, warning and info buttons of the Material render are elevated on hover, like the other tonal buttons.
- The login, the password change and the renew of an expired password keep the new session when the server was updated after loading the login screen, instead of reloading the page without the token.
- The checkboxes and switches of the Material render are painted with their color (fill, border, focus and handle), the color none shows the whole widget without border, and the tick keeps its contrast in dark mode.
- The disabled cells of the spreadsheets of the Material render can be read in dark mode.
- The disabled actions of the rows of the tables of the Material render keep their color with the disabled opacity, as the light red of the danger actions.
- The items with color of the menus of the Material render paint the icon with the color of the text, as the red icon of the delete actions.
- The files of a view screen can not be deleted.
- The tables of the PDF manuals wrap the long cells instead of overflowing the page.
- The actions of the repeated nodes of the fields, as the second `actions` of the files table that only remains in the edit screen, were not resolved, so the files table of the edit screen failed with the error Table onclick not found when the register had files.
- The coverage of the ujest tests was empty with Jest 30 and with the bundles of the public directory: Jest uses its v8 provider, and the browser tests translate the coverage of the bundles to the files of `code/web` with their source maps, that now point to the real files.
- The lists answered an internal error, and wrote it in the log of PHP, when the search, the order or the dates of the request were arrays instead of texts. The new `strval_protected()` reads these values without errors.
- The lists, the inserts, the updates and the actions of the emails answered an internal error, and wrote it in the log of PHP, when a number of the request was too big, as a huge page, or a text or a date was an array. The new `intval_protected()` and `floatval_protected()` limit the numbers to the range of each field of the database, the same in SQLite and MariaDB.
- The spreadsheets with defined rows, as the matrix of permissions of the users and the groups, lost their last row when it was empty, so the form saw a change that the user did not make and, going back and forward in the history, the restored data failed with a JavaScript error.
- After an update, the browser could open the old index.html from its cache, with the old code, even when the proxy asked the network. The proxy and the recipes of the web servers now always revalidate the page.

## [4.2] - 2026-11-13

### Upgrade notes
- Only the `web` directory is published, without `.htaccess` rules. After updating: run `make web` (or `bash ../scripts/migrate_instance.sh` in each instance), publish `web` with the recipe of your server (`scripts/server.*`), disable the directory listing, restart PHP-FPM or Apache, and check that `php api/index.php setup/server <api url>` returns a `count` of 0.
- The first setup after updating regenerates every table once (new hash detection). Run `make setuponly` or `php api/index.php setup`; it can be slow with big tables.
- The new tax and withholding modes of the company start as "not used". Set the tax mode to "by line" to keep the taxes as before.
- Emails folders: inside `code` and each instance, run `php ../scripts/migrate_emails_folders.php export spam.json`, then the setup, then `php ../scripts/migrate_emails_folders.php import spam.json` (it can be repeated). Sent emails go to Sent, spam to Junk and the rest to Inbox.

### Added
- `setup/server` action (formerly `setup/apache`) to validate any web server.
- Web server recipes for nginx, Apache and shared hostings (`scripts/server.*`).
- `scripts/makeapps.php`, `scripts/migrate_instance.sh` and `scripts/router.php` (PHP built-in server).
- Withholdings in invoices and quotes (like the Spanish IRPF): taxes `type` field, tax and withholding per line, both in the breakdown and the PDF. Products have a withholding field.
- Company `tax_mode` and `withholding_mode`: by line, one per document or not used. Unused columns are hidden in the form and the PDF.
- Yaml quick apps: `options` widget and optional where in `select`.
- Translated column titles in the jspreadsheet widgets.
- Email folders: Inbox, Sent, Trash and Junk per account, plus user folders (create, rename, move, delete) in a tree panel. Emails can be moved within the account, and Trash and Junk can be emptied.
- IMAP accounts with its own socket client (TLS, STARTTLS, LOGIN, PLAIN) and the server extensions when available (SPECIAL-USE, CONDSTORE, UIDPLUS, MOVE, LITERAL+, OBJECTID, Gmail ids). Server folders with subscriptions, sync in batches, and local changes sent through a queue of pending operations.
- Buttons to test the incoming and outgoing servers from the account form, without saving.
- Dovecot in the `test` Docker profile (ports 10110, 10995, 10143, 10993) for STARTTLS and the IMAP extensions. GreenMail adds IMAP on 143 and 993.

### Changed
- dbschema detects changes with two hashes per table (fields and indexes). External changes are no longer repaired.
- Setup skips db_schema and db_static when their files have not changed.
- Regenerating a table fills new fields and nulls in `null="false"` fields with their `default`.
- Boolean integer fields are `NOT NULL DEFAULT 0`, without `IFNULL` in the queries.
- Invoices and quotes matrices: 7 columns in lines, 4 in taxes and totals (withholding and type added).
- Proforma, invoice and quote codes are numbered per year, beyond 999.
- Only `web` is published: `web/api` jumps to the API and `web/apps` links the public app files (`make web`).
- `.htaccess` access rules removed. `api`, `apps` and `data` keep a deny-all one as a safety net.
- Docker `server` and `demos` images: nginx and PHP-FPM instead of Apache and mod_php.
- Docker `demos`: `private` instances and a `public` document root with one link per visitor (`scripts/demos_sync.php`). Demo urls are `/<hash>/`.
- Minimum PHP raised from 7.1 to 8.2 (required by tcpdf 7 and tc-lib-pdf).
- phpspreadsheet and symfony/yaml pinned to PHP 8.2.
- Setup checks the app libraries too; optional ones (yaml, mailmimeparser) as warnings.
- Updated libraries: joditeditor 4.20.1, bootstrap icons 1.13.2, tcpdf 7.0.22, tc-lib-pdf 8.84.0, fpdi 2.6.10, pdfjs 6.5.438, jsuites 6.6.1, symfony/yaml 7.4.23, mailmimeparser 4.0.9, semver 3.6.0, mroonga 16.15, venobox 2.2.0, phpspreadsheet 5.11.0, gridstack 14.1.0, phpmailer 7.2.0, tomselect 2.7.0, bootstrap 5.3.9.
- Faster API requests: lighter permissions check, xml cache read without semaphore.
- Yaml cache, command output and email inline images are written with a temporary file and a rename.
- `get_unique_id_md5()` uses `random_bytes()`: temporary file names are unpredictable.
- `user=` from the command line no longer checks the owner of the files; the CLI is protected by the file system permissions.
- Developer docs, `README.md`, `CONTRIBUTING.md` and `AGENTS.md` synchronized with the code.
- Deleting an email moves it to Trash; only Trash emails are deleted permanently. Spam is moved to Junk.
- POP3 uses its own socket client (PHP streams, no cURL), with one session per account, TLS and STARTTLS.
- GreenMail in the `test` profile uses the standard ports (110, 995, 587, 465).
- Demo data: two GreenMail accounts, `pop3@example.com` (with the sample emails) and `imap@example.com`.
- `saltos.filter.load()` sends the `saltos.filter.load` signal to the current tab.
- "POP3 server configuration" is now "Incoming server configuration", with the protocol. Delete and days are POP3 only.
- POP3 accounts only store the deleted emails, to not download them again. The folders tree reloads when the sync changes the folders.

### Removed
- Wrappers and polyfills for PHP older than 8.2.
- `init_random()` and `random.php`; PHP seeds the generator itself.
- `php-imap` extension (setup check and Docker images); IMAP uses its own client.
- Spam state of the emails (switch, mark menu, list label) and the "Only SPAM", "Hide SPAM", "Only inbox" and "Only outbox" filters, replaced by folders.

### Fixed
- Editing an invoice or a quote regenerated its code and dates.
- Saving an invoice or a quote rewrote unchanged lines, taxes and totals, adding noise to the history.
- open_basedir error in TCPDF on restricted hostings; TCPDF errors are exceptions again.
- JS error when the network came back without service worker (http instances).
- pdfjs widget failed in older browsers (like Safari 17); it now uses the legacy build.
- Web client waits that never ended on failure. They now use `saltos.core.wait_for()` with a time limit, and failed library or cache loads can be retried.
- The emails list filter validates the account and the dates sent by the client.
- Lazy-loaded widgets (jstree, codemirror, joditeditor, tags, onetag, jspreadsheet) could apply an old value over a newer one, like an empty folders tree.
- Null values in insert and update queries are stored as null if the field allows it, otherwise as the dbschema default. Nulls in where queries trigger an error.

## [4.1] - 2026-09-23

### Added
- Self-service password renewal for expired passwords, instead of a permanent lockout.
- New dashboard layout manager, with layouts calculated for every breakpoint.
- jspreadsheet widget, with events, fitWidth and rowHeaderWidth support.
- dbstats app to browse per-query usage statistics collected via `debug/slowquerystats`.
- About feature exposing SaltOS information and third-party libraries as JSON, integrated into the web interface, with path filter support.
- Full dark mode support for the joditeditor, codemirror, tomselect and jstree widgets, and a color inversion switch for the pdfjs, iframe and image widgets.
- Brand settings configurable in `config.xml`.
- Pure-PHP polyfill for the mailparse extension, for hosts without it.
- Onclick support in the navbar and image widgets.
- Row-level permission checks batched with `check_app_perm_ids`.
- Docker images with MariaDB compiled with the Mroonga engine, a demos deployment, cron support, tini as init process, persistent volumes and a wait page during the first boot.
- `SECURITY.md` with the security policy.

### Changed
- License changed from GPL-3.0 to MIT, with `SPDX-License-Identifier: MIT` in all source headers.
- App manifests are now defined in `manifest.yaml` instead of `manifest.xml`.
- Charts use ECharts instead of Chart.js.
- Default PDF font is now Atkinson Hyperlegible, and generated PDFs are compressed with ghostscript.
- HTML to text conversion uses soundasleep/html2text instead of league/html-to-markdown.
- MD5 in the web client uses js-md5 instead of blueimp md5.
- Revision numbers are taken from git instead of subversion.
- Strict comparisons (`===`/`!==`) and strict calls are used across the codebase.
- Slow query threshold raised from 5 to 15 seconds to reduce cold-cache false positives.
- `htm` directories and file extensions renamed to `html`.
- Third-party libraries updated to their latest releases (joditeditor 4.15.13, gridstack 14.0.0, tcpdf 7.0.11, tc-lib-pdf 8.76.1, among others).

### Removed
- Handsontable widget, replaced by jspreadsheet in all apps.
- Subversion support.
- Unused browser, geoip and security helpers, together with the browscap and phpgeoip libraries.
- Unused locutus library and bundled core PDF fonts.

### Fixed
- Race condition between `indexing_apps` and the creation flow on `app_*_index` inserts.
- Permission check broken by a strict `in_array` comparison after a type mismatch.
- Cache race condition between concurrent `prefetch_cache` calls.
- Client IP address resolution behind a reverse proxy (`HTTP_X_REAL_IP`).
- POP3 error detection misfiring when a message body contained `-ERR`.
- White flash on initial load in dark mode.
- gettext bug in the files feature.
- Tax lines order in quotes and invoices PDFs.
- Security alerts in guzzlehttp dependencies.

### Testing
- PHPUnit line coverage raised to over 96%.
- Jest screenshot tests for the dbstats app, and fixes for puppeteer ESM-only releases.

## [4.0] - 2026-02-17

First series of SaltOS 4, a full rewrite of SaltOS 3, licensed under GPL-3.0.

### Added
- Backend 100% PHP exposing a REST/JSON API, usable over HTTP and from the CLI.
- Frontend 100% vanilla JavaScript (Bootstrap 5), served as static files, with a service worker for offline support and request queueing.
- Declarative apps defined in YAML/XML (UI, `dbschema.xml` and manifest), with automatic schema synchronization.
- Per-record versioning with a hash chain to detect tampering, and access logging.
- SQLite and MySQL/MariaDB as deployment targets; PostgreSQL and MSSQL drivers for integrations.
- Built-in apps: CRM, sales, purchases, HR, emails, company, certificates, dashboard and users.
- PDF generation from XML templates, full-text search indexing and Excel import/export.
- Multi-language support (English, Spanish and Catalan) with a gettext-style API.
- PHPUnit and Jest test suites, and documentation generated as PDFs.
- Docker profiles: `devel` (SQLite + PHP built-in server), `server` (Apache + MariaDB) and `test` (MSSQL + PostgreSQL + GreenMail).

[4.2]: https://github.com/josepsanzcamp/SaltOS4/releases/tag/v4.2.2790
[4.1]: https://github.com/josepsanzcamp/SaltOS4/releases/tag/v4.1.2674
[4.0]: https://github.com/josepsanzcamp/SaltOS4/releases/tag/v4.0.2302
