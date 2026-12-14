# DZ API

Technical services for developers in Algeria: public APIs with data about Algeria
(holidays, wilayas, communes), their documentation, and tools such as GeoJSON maps
of Algeria.

The application uses Symfony 8.2, API Platform, EasyAdmin, Doctrine and MariaDB.

This file explains how to set up a development environment for the first time.

## 1. Requirements

- PHP 8.4 or later, with the `ctype`, `iconv`, `intl` and `pdo_mysql` extensions.
- Composer 2.
- MariaDB (or MySQL 8). You need two databases: one for the site and one for
  the tests.
- Git.
- Optional: the [Symfony CLI](https://symfony.com/download), to run a local web
  server with `symfony serve`.

The front end has no build step: the CSS, the JavaScript and the images are in
`public/`. There is no Node.js, Webpack or AssetMapper.

## 2. Get the code and install the dependencies

```bash
git clone <repository-url> dz-api
cd dz-api
composer install
```

## 3. Configure the environment

`.env` and `.env.test` are committed. They hold default values only, never a
secret. Put your own values in `.env.local` and `.env.test.local`, which git
ignores.

Create `.env.local`:

```dotenv
APP_SECRET=<a random string of 32 characters>
DATABASE_URL="mysql://<user>:<password>@127.0.0.1:3306/<database>?serverVersion=<version>-MariaDB&charset=utf8mb4"

# Optional. Without a real DSN, no email is sent (contact form, newsletter, password reset).
MAILER_DSN=smtp://<user>:<password>@<host>:587

# Optional. The service that finds the country and the provider of an IP address,
# for the statistics. IP_VALUE stands for the address. Empty: no lookup.
API_IP_URL="https://api.ipinfo.io/lite/IP_VALUE?token=<token>"

# The AES-256 key that encrypts the database backups and the two-factor secrets.
# Create it with: php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
# Keep a copy outside the server: without the key, the backups cannot be read.
# Empty: the backups and the secrets are stored in clear text, with a warning.
APP_STORAGE_KEY=<base64 key>

# The address that receives an email for each error 500 in production.
ALERT_EMAIL=<address>
```

Create `.env.test.local` with the URL of the test database. Give the name of the
database **without** `_test`: Doctrine adds the suffix in the test environment
(`dbname_suffix` in `config/packages/doctrine.yaml`).

```dotenv
DATABASE_URL="mysql://<user>:<password>@127.0.0.1:3306/<database>?serverVersion=<version>-MariaDB&charset=utf8mb4"
```

For example, with `<database>` set to `dzapi`, the tests use the `dzapi_test`
database.

To check the version of MariaDB, run `SELECT VERSION();` in the database.

## 4. Create the database

```bash
php bin/console doctrine:database:create   # skip it if the database exists
php bin/console doctrine:migrations:migrate --no-interaction
```

On a shared host, the database user often cannot create a database. Create it in
the control panel of the host, then run the migrations only.

## 5. Load the data

### Development data (fixtures)

The fixtures create fake members, an administrator and API tokens. They delete
everything in the database before they load: **never load them in production**.

```bash
php bin/console doctrine:fixtures:load --no-interaction
```

The fixtures give these accounts (password: `password`):

| Email | Role | API tokens |
|---|---|---|
| `admin@example.com` | Administrator | `dzapi_dev_admin_holidays`, `dzapi_dev_admin_wilayas`, `dzapi_dev_admin_dairas`, `dzapi_dev_admin_communes` |
| `user@example.com` | Member | `dzapi_dev_user_holidays`, and a revoked token for the wilayas |

Two-factor authentication is recommended, not required: until a user turns it
on, every page shows a warning. To test it in dev, turn it on in the account page.

### Real data

Run these commands after the fixtures, because the fixtures empty the database.
In production, run them without the fixtures.

```bash
# The API services (holidays, wilayas, dairas, communes, locate, postal-codes, exchange-rates, school-holidays), which the API tokens belong to.
# Run it again after a new service is added to App\Service\Api\ApiServices: the service then
# appears in the documentation, on the home page and in the account page.
php bin/console app:api:sync-services

# The past versions of the changelog page (/docs/changelog), which only the administrators see.
# The next versions are added in the back office.
php bin/console app:docs:sync-changelog

# The public holidays with a fixed date, for a range of years.
php bin/console app:calendar:sync-holidays 2024 2030

# The wilayas, the daïras and the communes, from the CSV file of https://github.com/othmanus/algeria-cities.
# The file is not in the repository: download it to var/ first. The command can run again:
# it creates what is missing and links the communes without a daïra to their daïra.
mkdir -p var
curl -fL -o var/communes.csv https://raw.githubusercontent.com/othmanus/algeria-cities/master/csv/algeria_cities.csv
php bin/console app:territory:import-communes var/communes.csv

# The postal codes, after the communes.
php bin/console app:territory:import-postal-codes

# The school holidays of each school year.
php bin/console app:calendar:sync-school-holidays

# The exchange rates of the last 5 days.
php bin/console app:finance:fetch-exchange-rates
```

Some French names of the CSV file have no accents (`Setif` instead of `Sétif`).
Correct them in the back office.

### The first administrator

The site has no page to create an administrator. Without the fixtures, create
the first administrator with this command. It asks for the names and the password, and
does not show the password:

```bash
php bin/console app:account:create-admin admin@example.dz
```

When the address belongs to a member, the command gives the administrator role
to the member, and the password does not change.

Then turn on two-factor authentication: the warning on every page leads to the
QR code to scan with an authenticator app (Google Authenticator, Aegis, 2FAS...).

## 6. Run the site

With the Symfony CLI:

```bash
symfony serve -d
```

Then open http://127.0.0.1:8000. The site is at `/fr`, `/en` and `/ar`, and the
back office is at `/admin`.

To call the API with a token of the fixtures:

```bash
curl -H "Authorization: Bearer dzapi_dev_admin_wilayas" http://127.0.0.1:8000/api/v1/wilayas/16
```

## 7. Run the tests

```bash
rm -rf var/cache/test
php bin/phpunit
```

The tests use the test database of `.env.test.local`. Foundry creates its tables
with the migrations before the first test, so the test database can be empty.

GitHub also runs the tests for each push on `main` and `develop`
(`.github/workflows/tests.yml`).

## 8. Development on the server

The project is often edited on a computer without PHP. The code is then copied to
the server, where the commands run. The scripts of `script/` copy the files with
rsync:

```bash
cp script/sync.local.conf.dist script/sync.local.conf   # then fill it in
script/sync-local-to-remote.sh --dry-run                 # see what would be sent
script/sync-local-to-remote.sh                           # send the files
script/sync-remote-to-local.sh                           # get the files of the server
```

The scripts never delete a file, and they do not replace a file that is newer on
the other side.

Some files must be handled by hand:

- The scripts do not copy the `.env*` files. Add each new environment variable
  to the `.env.local` file of the server yourself.
- `make:migration` and `composer require` change files on the server
  (`src/Migrations/`, `composer.json`, `composer.lock`). Copy these files to your
  computer, then commit them. A migration that is missing from the repository
  breaks the test database and every new installation.

## 9. Tasks to schedule in production

```cron
# Deletes the page visits, logins and API calls older than 13 months, the newsletter
# subscriptions and the accounts that were not confirmed within 7 days, and the contact messages
# older than 3 years. The privacy policy promises these periods.
30 3 * * * cd ~/dz-api && php bin/console app:analytics:purge-traces

# Saves the database in files/dump (compressed, encrypted with APP_STORAGE_KEY) and
# deletes the backups older than 15 days. The back office lists them in System > Backups.
0 3 * * * cd ~/dz-api && php bin/console app:backup-database --no-interaction >> var/log/backup.log 2>&1

# Saves the official exchange rates of the Bank of Algeria.
0 12,18 * * * cd ~/dz-api && php bin/console app:finance:fetch-exchange-rates --no-interaction >> var/log/exchange-rates.log 2>&1
```

## 10. Operations

```bash
# Maintenance mode: every page answers 503, and the API answers a JSON error.
# public/index.php reads var/maintenance.flag before Symfony starts.
php bin/console app:maintenance enable --reason="Database update"
php bin/console app:maintenance status
php bin/console app:maintenance disable

# Turns off two-factor authentication for a member or an administrator who lost the phone.
php bin/console app:account:disable-two-factor <email>

# Encrypts the backups that are still in clear text, after APP_STORAGE_KEY is set.
php bin/console app:backup-database --encrypt-only
```

To restore a backup, download it from the back office (the file is decrypted),
then run `gunzip < <file>.sql.gz | mariadb -u <user> -p <database>`.

The technical documentation of the project is in `doc/`. Administrators read it
in the back office: System > Technical documentation (`/admin/documentation/`).

## 11. Before the first production release

- In the `.env.local` file of the server: `APP_ENV=prod`, `APP_DEBUG=0`, a new
  `APP_SECRET`, `DEFAULT_URI=https://<domain>`, a real `MAILER_DSN`,
  `API_IP_URL`, `APP_STORAGE_KEY` and `ALERT_EMAIL`.
- Create the `files/` folder (`mkdir files`). It holds the backups, outside
  `public/`, and git and the sync scripts ignore it.
- Run `composer install --no-dev --optimize-autoloader`, then
  `php bin/console cache:clear`.
- `APP_SECRET` is empty in `.env`: set it in `.env.local`, with a new value
  (`php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'`). The value that was
  committed before must never be used. Make `.env.local` readable by your account
  only: `chmod 600 .env.local`.
- Run `composer audit` after each `composer update`: it lists the installed
  packages with a known security flaw.
- Do not leave an old `.env.local.php` file. `composer dump-env` creates it,
  and when it exists, Symfony ignores all the `.env*` files. If you use
  `composer dump-env prod`, run it again after each change of `.env.local`.
- Fill in the `app.legal` parameter of `config/services.yaml`: the publisher, the
  host, the email provider, the IP location service and the number of the ANPDP
  declaration. The legal pages show `[to complete]` for each empty value.
- Never load the fixtures. Create the administrator with
  `app:account:create-admin`.
- Only then remove the `Require ip` line of `public/.htaccess`, which limits the
  site to a few IP addresses.

`public/.htaccess` sends HTTP to HTTPS and sets the security headers. The site
must have a valid HTTPS certificate first.
