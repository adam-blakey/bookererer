# Bookererer

Ensembles request bookings with Keiron Anderson, who accepts or declines them. A small [Laravel](https://laravel.com) app with no JavaScript and no asset build.

A booking goes draft (0) → submitted (1) → declined (2) or accepted (3) → confirmed (4) → cancelled (5). Each change adds a row to `bookings` with the same `booking_ID`; the row with the highest status is the current one.

| `logins.user_level` | Can |
| --- | --- |
| 1, ensemble | Create, submit, confirm and cancel its own bookings |
| 2, Keiron | Accept and decline bookings, create drafts for ensembles, and make his own (confirmed straight away) |
| 3, administrator | All of the above, for anyone, and send a test email from the settings page (click your name) |

There is no page for adding logins. Insert a row into `logins`, then use "I forgot password" to set its password.

## Development

Needs PHP 8.5 and Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

The demo logins are `admin`, `keiron` and `ensemble`, all with the password `password`. Run the tests with `php artisan test`, fix the code style with `vendor/bin/pint` and check the types with `vendor/bin/phpstan analyse --memory-limit=1G`.

## Emails

Booking emails are sent by a command, which cron must run every minute on the server. A failed email is tried again on the next run.

```bash
* * * * * php ~/domains/<domain>/current/artisan bookings:send-emails --isolated
```

## Deployment

`.github/workflows/ci.yml` checks every pull request and push to `main`: code style, Larastan, the tests on SQLite and MySQL, and the security scans in `security.yml` (`composer audit`, Psalm, Semgrep and CodeQL), which also run weekly. Scan findings are under the repository's Security tab. Commit messages must follow [Conventional Commits](https://www.conventionalcommits.org).

It then has cPanel's Git Version Control deploy each site in turn, as [readererer](https://github.com/adam-blakey/readererer) does. A failure stops the sites after it.

The host's bot protection sometimes blocks GitHub's runners from the cPanel API. The deploy then tries again every minute for 10 minutes. If it still fails, re-run the failed jobs, which uses another runner. The lasting fix is for the host to exempt the cPanel API (port 2083) for the account.

| Environment | Deployed | Branch it pulls | Database |
| --- | --- | --- | --- |
| `dev` | The owner's pull requests, and `main` | The pull request's, or `main` | Wiped and filled with the demo logins each time |
| `qa` | `main`, after `dev` and the security scans | `qa`, moved to the tested commit | Migrated |
| `live` | `main`, after `qa` | `live`, moved to the tested commit | Migrated |

`.cpanel.yml` builds a new folder under `releases/`, migrates, and points `current` at it. The last three releases are kept.

In GitHub, create the environments `dev`, `qa` and `live`. Limit `qa` and `live` to the `main` branch, and add yourself as a required reviewer on `live` to approve each release by hand. Then set:

- on each environment, the variable `APP_DOMAIN` and the secret `CPANEL_TOKEN`, a cPanel API token;
- on the repository, the variable `CPANEL_USER`, or on each environment if they use different cPanel accounts;
- the variable `CPANEL_HOST` on the repository or on each environment if the cPanel hosts differ. Environment-level values are read after the job selects its environment.

Dev runs code that has not been merged, and a cPanel token gives access to the whole account, so dev should have its own cPanel account.

On the server, once for each site:

1. In cPanel's Git Version Control, clone this repository to `~/domains/<domain>`, which must be empty. Then run `chmod 755 ~/domains/<domain>`: cPanel creates the folder closed to the web server, which then answers every address with a 404.
2. Create `~/domains/<domain>/shared/.env` from `.env.example`, with the `https://` address as `APP_URL`, its own database, and its own `APP_KEY` (`php artisan key:generate --show` on any copy). Run `chmod 600` on it. Set `APP_DEBUG=false`, and `APP_ENV` to `dev`, `qa`, or `production` on `live`. On `dev` and `qa`, set `MAIL_MAILER=log` so that no real emails are sent. **`APP_ENV=dev` makes every deploy wipe the database**, and anyone can log in to dev with the demo logins.
3. Set the domain's PHP version to 8.5. After the first deploy, set its document root to `~/domains/<domain>/current/public`.

### Moving from the old PHP app

The app uses the old app's `logins` and `bookings` tables as they are, and existing passwords keep working. The first deploy to `live` adds a `password_resets` table and turns the HTML entities the old app stored in names and locations back into plain text. The old app prints that text unescaped, so it must never run on the database again. In this order:

1. Take the old app offline: remove the cron entry for `cron.php` and move the old files out of the web root (and out of `~/domains/<domain>`, if they are there). Keep `config.php` for its settings.
2. Back up the database.
3. Follow the server steps above for the `live` site, filling in `shared/.env` from the table below, and run its first deploy.
4. Set the document root, check that you can log in, then add the new cron entry from "Emails".
5. Delete the old files. The `logins_sessions` and `password_reset_tokens` tables are no longer used and can be dropped.

| Old `config.php` | `.env` |
| --- | --- |
| `base_url` | `APP_URL` |
| `software_name`, `logo_url` | `APP_NAME`, `APP_LOGO_URL` |
| `software_owner`, `home_url` | `APP_OWNER`, `APP_OWNER_URL` |
| `db_host`, `db_name`, `db_username`, `db_password` | `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, with `DB_CONNECTION=mysql` |
| `smtp_host`, `smtp_port`, `smtp_username`, `smtp_password` | `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, with `MAIL_MAILER=smtp` and `MAIL_SCHEME=smtps` |
| `email_from` | `MAIL_FROM_ADDRESS` |
