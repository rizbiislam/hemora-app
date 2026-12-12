# RoktoDesk

RoktoDesk is a privacy-first blood donation coordination MVP built with Laravel 13. It is designed for PHP shared hosting with MySQL/MariaDB and an Apache `public/` document root.

> **রক্তের বন্ধনে জীবনের সেতু — এক ফোঁটায় জাগে নতুন ভোর**

## What is in this MVP

- Three roles: public donor/requester, coordinator, and administrator.
- Every registration is pending until administrator approval. The public form cannot create administrators.
- Donor directory restricted to coordinators and administrators; donors must opt in.
- Availability counts use a configurable date interval (`DONATION_INTERVAL_DAYS`, default 90) and temporary-unavailability date. This is an administrative reminder, **not medical eligibility advice**.
- Blood requests need administrator approval. Requesters and their assigned coordinator can message in a private request thread.
- Coordinators can claim an open request and record a donor's donation date; subsequent counts use that date.
- Admin review queue, audit history, and a streamed JSON data export. The export excludes password hashes; it is not a replacement for a complete SQL backup.
- Passwords are hashed by Laravel; require at least 15 characters and no more than 72 bytes for bcrypt compatibility.
- Security headers include a same-origin Content Security Policy, anti-framing, and no-sniff; authenticated responses use private no-store caching.
- Laravel migrations in `database/migrations/`; use Laravel's versioned migration workflow for schema changes.
- Server-rendered interface, responsive CSS, no third-party JS, remote fonts, or runtime asset build.

RoktoDesk is a coordination aid, not a medical, transfusion-compatibility, emergency-dispatch, or donor-eligibility decision system. A qualified blood bank/clinician must confirm all clinical decisions and current donor availability. Do not enter patient names or unnecessary clinical data.

## Requirements

- PHP **8.3+** (Laravel 13 requirement), with PDO MySQL, OpenSSL, Mbstring, Ctype, Fileinfo, Tokenizer, XML, and Session extensions.
- Composer 2 for local dependency installation and deployment packaging.
- MySQL 8.0+ or a compatible MariaDB release.
- Apache with `mod_rewrite` and HTTPS.

ProFreeHost's public feature page currently advertises PHP versions up to 8.4, MySQL 8.0/MariaDB 11.4, Apache, `.htaccess`, and cron jobs. Confirm actual versions, cron access, database host/name, PHP extensions, and upload limits in your own account/control panel before deploying. ProFreeHost's published page also lists 5 GB storage and a 10 MB maximum file size; if the ZIP exceeds the file-manager limit, extract locally and upload via FTP or upload files in smaller batches.

## Local setup

1. Use PHP 8.3 or newer and install Composer.
2. Copy `.env.example` to `.env`; configure a local MySQL database and set `APP_DEBUG=true` only on a local development machine.
3. Generate an application key and migrate:

   ```sh
   composer install
   php artisan key:generate
   php artisan migrate
   ```

4. Start the local server with `php artisan serve`.
5. To test, run `php artisan test`.

The UI uses the checked-in `public/css/app.css`; there is no npm/Vite build required for this MVP.

## CI/CD with GitHub Actions

The included `../.github/workflows/ci.yml` runs on pushes to `main`, pull requests, or manual dispatch. It validates Composer, installs PHP 8.3, runs the test suite with SQLite, installs production-only dependencies, then uploads a clean `Hemora-Blood-Donation-MVP.zip` as a GitHub Actions artifact for 14 days.

This is **continuous integration plus a release-ready package**, not an unattended production upload. For this free-host deployment, download the artifact from the successful Actions run and upload/extract it in the ProFreeHost control panel over HTTPS. The archive is currently below the provider's published 10 MB per-file limit. No FTP credentials are required for this workflow.

Do not add production database credentials or `.env` to the repository or CI workflow. ProFreeHost's public feature list mentions FTP, but confirm FTPS/TLS support and your account's exact document-root/target paths before considering automated deployment. Do not send credentials in chat or use plain FTP for real donor data; if secure file transfer is unavailable, keep deployment as a manual HTTPS control-panel operation or move to a host with SSH/SFTP.

## First production run: database tables and administrator

1. In ProFreeHost's control panel, create an empty MySQL database and user, and grant the user privileges on that database. Record the displayed host, database name, and username exactly; shared hosts often add account prefixes.
2. Upload/extract the release using the private-app/public-root layout in the deployment section. Keep `.env`, `vendor/`, and all Laravel source outside the public web root. Confirm HTTPS works first.
3. In the **private application directory**, copy `.env.example` to `.env`. Set the production URL, timezone, MySQL host/name/user/password, and a one-time `INSTALL_KEY` generated locally. Generate `APP_KEY` with `php artisan key:generate` in a PHP 8.3+ local copy, or through a private PHP CLI if available. Never commit or share either key.
4. Create the tables using Laravel's migration runner from the private application directory:

   ```sh
   php artisan migrate:status
   php artisan migrate --force
   ```

   Preferred options are the host's PHP CLI/terminal or a one-time Cron Job that runs the PHP CLI against the private `artisan` file. Confirm the exact PHP executable and absolute path with the hosting control panel/support; cron features and command access can vary by account. Remove the one-time cron entry after it succeeds. **Do not create a public web URL that runs migrations.**

   If there is no CLI or usable cron, ask ProFreeHost support whether they provide a safe migration procedure. For a fresh, empty database only, an alternative is to migrate a clean local MySQL database using the same engine family/version, export its structure **including Laravel's `migrations` table** through phpMyAdmin, then import that SQL into the empty host database. Do not import a local database containing test users or real data. For later schema changes on a live database, take a full SQL backup first and get a supported CLI/cron migration path; do not overwrite production data with a local dump.
5. In phpMyAdmin, verify that Laravel's `migrations` table and the RoktoDesk tables (`users`, `blood_requests`, `request_messages`, `donation_records`, and `audit_events`) exist. Laravel's default cache/queue/session migrations may create additional framework tables.
6. With the database ready, visit `/setup` over HTTPS and enter the one-time `INSTALL_KEY` to create the first administrator. This form is disabled after an admin exists. Immediately remove `INSTALL_KEY` from the server `.env`, then verify `/setup` no longer offers setup.
7. Sign in as the admin, approve a test coordinator and public account, and test a request/conversation using synthetic data. Export a full SQL backup from phpMyAdmin and store it off-host before adding real donor details.

If `php artisan migrate` reports a connection error, stop and check the database host, prefixed database/user names, password, selected PHP version, and PDO MySQL extension. Do not paste credentials into chat or public issue trackers.

## ProFreeHost deployment

1. In the control panel, create a MySQL database and database user. Record the exact database host, name, username, and password.
2. Select PHP 8.3+ and confirm required extensions are enabled. Enable HTTPS before allowing sign-in.
3. On a local machine with PHP 8.3+ and Composer, install **production** dependencies:

   ```sh
   composer install --no-dev --optimize-autoloader
   ```

4. Copy `.env.example` to `.env` and set:
   - a unique `APP_KEY` generated by `php artisan key:generate`;
   - `APP_ENV=production`, `APP_DEBUG=false`, and the HTTPS `APP_URL`;
   - the control-panel MySQL credentials;
   - `SESSION_SECURE_COOKIE=true`;
   - `APP_TIMEZONE` to the service area's timezone;
   - a randomly generated, one-time `INSTALL_KEY` (at least 32 random characters).
5. Keep `.env`, `vendor/`, `app/`, `bootstrap/`, `config/`, `database/`, `resources/`, and `storage/` **outside the public web root**. Point the domain's document root to the Laravel `public/` folder if the control panel supports it. If it does not, place the application in a private sibling directory and put only the contents of Laravel's `public/` folder in the host web root; update that public `index.php` to require `../private-app/vendor/autoload.php` and `../private-app/bootstrap/app.php`. Never upload the full Laravel project into a publicly served directory.
6. Create an initial database snapshot in phpMyAdmin before the first migration. Run `php artisan migrate --force` from a PHP 8.3+ CLI in the deployment environment if available. If the account does not provide a CLI, run migrations against a staging/local copy and import the resulting schema/data using phpMyAdmin; do not expose an unauthenticated web migration URL.
7. Open `/setup` over HTTPS. The one-time key from `INSTALL_KEY` is required to create the first administrator. Use a unique password of at least 15 characters. Immediately remove `INSTALL_KEY` from `.env` (or disable it in the hosting control panel), then sign out and verify that `/setup` no longer creates an account.
8. Use phpMyAdmin **Export → SQL** to save a full database backup before each migration and on a regular schedule. Store a copy off the hosting account. The in-app admin “Export” is a JSON data export for portability, not a full SQL restore workflow.
9. Verify login, approvals, request visibility, private conversation access, export, and HTTPS on the production URL. Keep `APP_DEBUG=false`.

### Public-root fallback

Some shared-hosting accounts do not allow changing the document root. In that case, keep the Laravel code and `.env` in a directory that is a sibling of (not inside) `htdocs`/`public_html`; copy only `public/` contents to the web root and adjust `index.php` include paths to the private directory. Test direct requests to `.env`, `composer.json`, and `/vendor/` return 403/404 before entering real donor details.

## Schema changes and backups

- Add a new reversible Laravel migration for each schema change; do not edit an already-applied migration.
- Review the migration, take and download a full SQL backup, test the change against a copy, then run `php artisan migrate --force`.
- To roll back the latest batch where appropriate, use `php artisan migrate:rollback --step=1` after assessing data-loss implications. A migration rollback is not a backup restore.
- Download the admin JSON export regularly, and use phpMyAdmin for a complete SQL export/import. Store copies off-host; backups left only under the same free-host account are not disaster recovery.
- No automatic backup scheduler is enabled by default. ProFreeHost advertises cron jobs, but availability/limits can depend on the account; configure a tested external schedule only after confirming its policy and PHP CLI path.

## Known MVP limits

- No SMS, email delivery, medical-record collection, live GPS, real-time chat, automated donor outreach, or automated restore.
- Conversations refresh on page load; no WebSocket service is required.
- Donor counts are a coordination aid, not a clinical match. Clinical confirmation remains outside the software.
- There is no password-reset flow in this first package. Admins must use a secure, documented account recovery procedure; never share temporary passwords in chat.
- The app has not been independently security-audited or clinically validated. Use synthetic data for testing and obtain a professional review before processing real personal/health-adjacent data.
