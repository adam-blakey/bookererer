# Bookererer

Ensembles request bookings with Keiron Anderson, who accepts or declines them. A small [Laravel](https://laravel.com) app with no JavaScript and no asset build.

A booking goes draft (0) → submitted (1) → declined (2) or accepted (3) → confirmed (4) → cancelled (5). Each change adds a row to `bookings` with the same `booking_ID`; the row with the highest status is the current one.

| `logins.user_level` | Can |
| --- | --- |
| 1, ensemble | Create, submit, confirm and cancel its own bookings |
| 2, Keiron | Accept and decline bookings, create drafts for ensembles, and make his own (confirmed straight away) |
| 3, administrator | All of the above, for anyone |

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

The demo logins are `admin`, `keiron` and `ensemble`, all with the password `password`. Run the tests with `php artisan test` and fix the code style with `vendor/bin/pint`.

## Emails

Booking emails are sent by a command, which cron must run every minute on the server. A failed email is tried again on the next run.

```bash
* * * * * php ~/domains/<domain>/current/artisan bookings:send-emails --isolated
```

## Deployment

`.github/workflows/ci.yml` tests every pull request. On `main` it then moves the `release` branch to the tested commit and has cPanel's Git Version Control deploy it, as [readererer](https://github.com/adam-blakey/readererer) does. `.cpanel.yml` builds a new folder under `releases/`, migrates, and points `current` at it. The last three releases are kept.

The deploy job is skipped until these are set in GitHub:

- repository variables `CPANEL_HOST`, `CPANEL_USER` and `APP_DOMAIN`;
- secret `CPANEL_TOKEN`, a cPanel API token (best kept in the `production` environment, limited to `main`).

On the server, once:

1. In cPanel's Git Version Control, clone this repository to `~/domains/<domain>`.
2. Create `~/domains/<domain>/shared/.env` from `.env.example`, with `APP_ENV=production`, `APP_DEBUG=false`, the `https://` address as `APP_URL`, and an `APP_KEY` (`php artisan key:generate --show` on any copy).
3. Set the domain's PHP version to 8.5. After the first deploy, set its document root to `~/domains/<domain>/current/public`.

### Moving from the old PHP app

The app uses the old app's `logins` and `bookings` tables as they are, and existing passwords keep working. **Back up the database first.** The first `php artisan migrate` adds a `password_resets` table and turns the HTML entities the old app stored in names and locations back into plain text. Once it has run, do not serve the old app from the same database: it prints that text unescaped.

| Old `config.php` | `.env` |
| --- | --- |
| `base_url` | `APP_URL` |
| `software_name`, `logo_url` | `APP_NAME`, `APP_LOGO_URL` |
| `software_owner`, `home_url` | `APP_OWNER`, `APP_OWNER_URL` |
| `db_host`, `db_name`, `db_username`, `db_password` | `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, with `DB_CONNECTION=mysql` |
| `smtp_host`, `smtp_port`, `smtp_username`, `smtp_password` | `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, with `MAIL_MAILER=smtp` and `MAIL_SCHEME=smtps` |
| `email_from` | `MAIL_FROM_ADDRESS` |

Replace the cron entry for `cron.php` with the one above, and delete the old app's files from the server. Its `logins_sessions` and `password_reset_tokens` tables are no longer used and can be dropped.
