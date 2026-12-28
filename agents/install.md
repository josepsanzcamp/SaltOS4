# Quick Setup with Debian 13

This section explains how to install SaltOS4 from scratch using a minimal Debian 13 (netinst) environment and SQLite3 as the backend. It also includes optional steps to configure MariaDB and enable Mroonga for full-text search support.

## Install Debian 13 (netinst)

During the installation, do **not** select any graphical environment. Only select the **SSH server** and **Web server** task options.

After the system is installed and you log in, install some minimal utilities:

```
sudo apt install net-tools sudo vim
```

This ensures you have access to `ifconfig`, `sudo` (configure it for your user), and `vim`.

## Install PHP and required packages

Install PHP with the required dependencies and the web server that you prefer,
nginx with PHP-FPM:

```
sudo apt install php-fpm php-mbstring php-xml php-gd php-mysql php-sqlite3 php-curl php-zip nginx
sudo systemctl restart php*-fpm nginx
```

Or apache with the PHP module:

```
sudo apt install php php-mbstring php-xml php-gd php-mysql php-sqlite3 php-curl php-zip
sudo systemctl restart apache2
```

In both cases, configure the web server with the recipe of `scripts/` that
matches it (`server.nginx.conf` or `server.apache.conf`). The apache recipe
needs the headers module (`sudo a2enmod headers`). Both recipes send the
headers that prevent the sniffing of the contents and the frames of other
sites, the api sends them by itself.

To enable the digital signature feature in SaltOS4, install the following packages:

```
sudo apt install poppler-utils libnss3-tools
```

**Note:** this packages provide commands like pdfsig and certutil.

## Download and extract SaltOS4

Download the SaltOS4 code outside of the default document root, only the
`public/` directory must be published:

```
cd /var/www
sudo wget -L --content-disposition https://download.saltos.org/
sudo tar xvzf SaltOS4-master.tar.gz
cd SaltOS4-master/code
chmod ugo+rwx data/*
```

Then use `/var/www/SaltOS4-master/code/public` as the path of the public
directory in the recipe of your web server.

## Configure SQLite3 database access

If you are using the Makefile (recommended), no manual configuration is required.
The target `make setupsqlite` automatically creates the correct database configuration file.

If you prefer manual configuration instead of using Make, create the following file:

```
echo '<root><db><type>pdo_sqlite</type></db></root>' > data/files/config.xml
```

## Run the initial setup

If you are using the Makefile (recommended), make sure the project root contains the Makefile and required symbolic links.
You can verify the environment with:

```
make check
```

Then initialize the system with SQLite:

```
make setupsqlite
make setupdemo
```

If you prefer MariaDB/MySQL:

```
make setupmysql
make setupdemo
```

Use `make setuponly` instead of `make setupdemo` to install only the core
schema and static data, without demo data.

`make setupall` is a full reset, not an alternative install: it drops the
`saltos` MariaDB database, empties `data/*`, installs demo data on both
MySQL and SQLite, and finally removes `config.xml` (back to the default
engine, MySQL). It ignores any engine selected before, and it destroys
existing data.

If you prefer manual CLI execution instead of Make:

```
php api/index.php setup
```

To create the admin with its password expired, so the first login asks for a new one, set
`auth/forcenewpass` to `1` in `data/files/config.xml` before the first setup, as the
`saltos4server` image does. The same file can set `auth/forcetwofactor` to `1` to require the
two-factor authentication to all the users:

```
<root>
    <auth>
        <forcenewpass>1</forcenewpass>
        <forcetwofactor>1</forcetwofactor>
    </auth>
</root>
```

To install demo data manually:

```
user=admin php api/index.php setup/common
user=admin php api/index.php setup/users
user=admin php api/index.php setup/certs
user=admin php api/index.php setup/company
user=admin php api/index.php setup/emails
user=admin php api/index.php setup/crm
user=admin php api/index.php setup/hr
user=admin php api/index.php setup/purchases
user=admin php api/index.php setup/sales
```

## Encrypt the password fields

The fields marked with `password="true"` in the dbschema, as the passwords of the email
accounts, are stored encrypted when `data/files/config.xml` sets a key:

```
<root><server><cryptkey>a long random text</cryptkey></server></root>
```

Use a long random text, as `head -c 32 /dev/urandom | base64`, because a short word can be found
by trying words against a copy of the database. The key protects the dumps and the backups of
the database, not a server that is already compromised. Keep a copy of the key apart from the
backups of the database, without it the passwords must be typed again. The `saltos4server` image
creates a random key in its first start.

The `setup/cryptkey` action changes the key of all the password fields: it decrypts each value
with the old key and encrypts it with the new key. The old key must be the key of the config,
an empty old key encrypts the passwords stored without key, and an empty new key removes the
encryption. It can be repeated, and it does not change the versions. Pass the keys in a file,
so they are not kept in the history of the shell:

```
echo '{"old": "", "new": "a long random text"}' > keys.json
php api/index.php setup/cryptkey < keys.json
rm keys.json
```

Then set the new key in `data/files/config.xml` at once: until then the server uses the old key
and can not decrypt the passwords, so the email accounts fail to connect. Use it too to replace
a key that may be compromised.

## Optional: use MariaDB or MySQL instead of SQLite3

If you prefer MariaDB/MySQL, the easiest way to get a ready-to-use instance
with Mroonga (full-text search) support, without compiling anything by
hand, is the `db` Docker profile. It builds a MariaDB + Mroonga image from
`scripts/Dockerfile.db` and runs it like a native system service - host
networking, bind-mounted onto the real `/var/lib/mysql` and `/run/mysqld`,
so it behaves the same as an `apt`-installed MariaDB reachable at
`localhost:3306`:

```
make dbbuild
make dbstart
```

On first boot this seeds `/var/lib/mysql`, installs the Mroonga plugin, and
creates the `saltos` database plus a `saltos` user (password `saltos`).
Manage it with `make dbstatus`, `make dblogs`, `make dbbash`, and
`make dbstop`.

If you prefer installing MariaDB directly on the host instead:

```
sudo apt install mariadb-server
sudo systemctl restart mariadb
sudo mariadb -uroot <<EOF
CREATE DATABASE saltos;
CREATE USER 'saltos'@'localhost' IDENTIFIED BY 'saltos';
GRANT ALL PRIVILEGES ON saltos.* TO 'saltos'@'localhost';
FLUSH PRIVILEGES;
EOF
```

Optionally, you may enable the `mroonga` engine to get full-text support -
check whether your distribution ships `mariadb-plugin-mroonga`. If it
doesn't, `scripts/Dockerfile.db` is a ready-made recipe for building
Mroonga from source against a matching MariaDB version, so you don't have
to work out the build steps yourself.

Then configure the database like this:

```
echo '<root><db><type>pdo_mysql</type><pdo_mysql host="localhost" port="3306" name="saltos" user="saltos" pass="saltos"/></db></root>' > data/files/config.xml
```

**Note:** replace `host`, `port`, `name`, `user` and `pass` with your actual database settings.

## Pitfalls

- **Only `code/public/` is published** by the web server, `api/`, `apps/`, `data/` and `web/` stay outside of the document root. `code/public/` is generated by `scripts/makepublic.php`: `make web` fills it with the bundles of the client and the ping page, with their content security policy, `api/index.php` (a link to the real `api/index.php`, that finds the API next to `public/`) and links to the public files of the web (the images and the js, mjs, css, woff2 and gif files of the libraries that are not in the bundles) and of the apps (js, mjs, js.map, css, html and `tester/files`, skipping the composer `vendor` directories), and `make devel` fills it with links to the full `web/` and `apps/` and the same `api/index.php`, never `data/`. Never publish a new kind of file by adding web server rules: the web server recipes (`scripts/server.nginx.conf`, `server.apache.conf`, `server.htaccess`) have no access rules, and the `.htaccess` files of `api/`, `apps/` and `data/` only contain `Require all denied` as a safety net. After touching any of this, `php api/index.php setup/server <api url>` must return `count` 0 (`check_server()` in `code/api/php/lib/server.php`).
- **One origin per instance** (scheme, host and port): the browser isolates the `localStorage`, where the token is stored, and the cache of the service worker by origin, not by path. The keys of `saltos.storage` contain the path only to avoid collisions, so the instances published in several paths of the same host can read the data of each other, and a script injected in one of them could use the sessions of the others. Use a subdomain or a port for each instance.
