# CRM

Customer and subscription billing for individuals and companies. The ledger is USD. Expired subscriptions stay on record and do not turn off external software access.

## Local setup

Requirements: PHP 8.2+, Composer, Node.js 20+, MySQL or MariaDB.

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Create the database named in `DB_DATABASE`, then:

```bash
php artisan migrate --seed
php artisan storage:link
npm install
npm run dev
php artisan serve
```

Open the `APP_URL` from `.env`. On a local machine with `SEED_DEMO_DATA=true`, the catalog seeder creates:

- Administrator: `ADMIN_EMAIL` / `ADMIN_PASSWORD` from `.env` (local default password is `password` when `ADMIN_PASSWORD` is empty)
- Employee: `employee@example.com` with the same password and a Dari preference

Demo customers are inserted only when `APP_ENV=local` and `SEED_DEMO_DATA=true`, and only if the customers table is empty. Production seeding creates the administrator, roles, plans, and settings. When `ADMIN_PASSWORD` is empty outside local, a random password is printed once.

Reminders and backups use the scheduler:

```bash
php artisan schedule:work
```

On a server, run `php artisan schedule:run` every minute. Password reset mail uses `MAIL_MAILER=log` locally, so the link is written to `storage/logs/laravel.log`. Queue workers are optional; billing reminders run inside the scheduler.

## Production

- Set `APP_ENV=production`, `APP_DEBUG=false`, and a real `APP_URL` with HTTPS.
- Set `SEED_DEMO_DATA=false`.
- Set `ADMIN_EMAIL` and `ADMIN_PASSWORD` before the first seed, or record the generated password.
- Run `npm run build`.
- Point the web root at `public` and force HTTPS at the proxy. The app also redirects to HTTPS when `APP_ENV=production`.
- Run migrations: `php artisan migrate --force`.
- Keep `.env` out of the web root. Do not commit secrets.
- `php artisan storage:link` publishes the public disk. Customer files and backups stay on the private local disk.
- Set `MYSQLDUMP_PATH` and `MYSQL_PATH` if `mysqldump` and `mysql` are not on `PATH`.
- Schedule `php artisan schedule:run` every minute for `billing:sync` (00:10), `notifications:generate` (00:20), and the optional backup.

Backups are SQL files in `storage/app/backups`. Restore replaces the current database and asks for the database name as confirmation.

## Languages

English, Dari, and Pashto. Dari and Pashto use a right-to-left layout and the Noto Naskh Arabic font, including invoice and receipt PDFs.
