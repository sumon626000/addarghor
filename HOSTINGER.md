# Addar Ghor on Hostinger VPS

This repository includes the Filament admin and Laravel API under `api/`, the Flutter Android source under `app/`, and optional synthetic demo assets under `api/database/seeders/media/`. The full stack needs VPS access for PostgreSQL, Redis, workers, Reverb and streaming. [Hostinger database support](https://www.hostinger.com/support/which-databases-and-data-tools-are-supported-at-hostinger/) · [Hostinger server capabilities](https://www.hostinger.com/support/which-server-capabilities-are-supported-at-hostinger/)

## Production setup

1. Point the API domain at your VPS. Provision Nginx with TLS, PHP 8.5 and Composer, PostgreSQL 17 and Redis, plus Poppler and PostgreSQL client binaries. Enable PHP extensions required by Composer and the app, including PDO PostgreSQL, GD, sodium, Intl, ZIP, XML and Mbstring. Use a restricted Linux service user and keep database and Redis ports private.
2. Clone the repository and set the site document root to `api/public`. Keep project files, the environment file, private media and backups outside the public document root. Give the PHP service user write access to `api/storage` and `api/bootstrap/cache`.
3. From `api/`, copy `.env.hostinger.example` to `.env` on a fresh installation, restrict its filesystem permissions and fill the domain, database credentials, Reverb credentials and mail details. Keep any established `APP_KEY` when updating an existing installation.
4. Install and initialize from `api/`.

   ```sh
   composer install --no-dev --prefer-dist --optimize-autoloader
   composer check-platform-reqs --no-dev
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force
   php artisan filament:assets
   php artisan admin:create-user
   php artisan config:cache
   php artisan view:cache
   ```

5. Select `super_admin` when creating the first staff account and enroll in authenticator 2FA. Run `php artisan queue:work redis --sleep=2 --tries=3` and `php artisan reverb:start` under a service supervisor. Proxy secure WebSockets to localhost port 8081 on a dedicated realtime hostname and configure `php artisan schedule:run` once a minute. See the [deployment and recovery guide](DEPLOY.md).
6. Verify `https://YOUR_DOMAIN/api/v1/health` and `https://YOUR_DOMAIN/admin/login`. Configure backups and independently test a restore. CLIENT mobile OTP requires a real SMS provider integration. For FULL email authentication, configure SMTP, launch profile and queue, then verify real delivery. Enable live payments and push only after supplying and testing provider credentials.

## Demo content

Use a separate private preview environment and database with `APP_ENV=local` and `APP_DEBUG=false`. With the core migrations already applied, run `php artisan db:seed --class=DemoShowcaseSeeder` from `api/`. The seeder refuses production and creates synthetic members, group conversations, a two-page book, two original audio samples, an upcoming Adda, an announcement and draft package data. For the isolated preview only, publish the sample packages you want in the panel. Create a staff account yourself using the same interactive command as above. No shared administrator password is supplied.

## APK

The separate test APK uses USB forwarding to the local API on port 8080. After assigning the VPS domain, rebuild from the Flutter source with the new HTTPS API origin and configured WSS endpoint. Use the signed Direct/Play procedures in [DEPLOY.md](DEPLOY.md) for distribution.

Adapt the [Nginx](infra/hostinger/nginx.conf.example) and [Supervisor](infra/hostinger/supervisor.conf.example) examples to your VPS paths, TLS site settings and service user before enabling them.

## File upload over FTPS or SFTP

Upload the extracted project directory to a private path on the VPS. Set the domain document root to the uploaded project's `api/public` directory. Keep `.env`, `vendor`, the private storage directory and backups outside the public document root. In hPanel or the FTP client, use FTPS or SFTP with the host and username supplied by Hostinger.

After uploading, initialize the database and Laravel key and create the first Super Admin through the server terminal. If the upload includes `api/vendor`, run `composer check-platform-reqs --no-dev` on the server to confirm its PHP runtime can load the bundled dependencies. Configure PostgreSQL, Redis, worker, scheduler, realtime proxy and HTTPS on the VPS. File upload copies the application files. Initialization and process management need server access.