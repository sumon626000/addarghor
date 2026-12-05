#!/usr/bin/env bash
# Run only in a new isolated staging deployment, never on an existing production database.
set -euo pipefail
cd "$(dirname "$0")/../backend"
backend="$(pwd -P)"
php_bin="${PHP_BIN:-php}"
[[ "$#" == 1 && "$1" == /* && -d "$1" ]] || {
  echo "Usage: bash deployment/ADMIN_STAGE_SETUP.sh /absolute/path/to/empty-web-root"
  exit 1
}
web_root="$(cd "$1" && pwd -P)"
case "$backend/" in
  */public_html/*) echo 'Keep the backend outside all public_html directories.'; exit 1 ;;
esac
case "$backend/" in
  "$web_root/"*) echo 'Keep the backend outside the web root.'; exit 1 ;;
esac
[[ -z "$(find "$web_root" -mindepth 1 -maxdepth 1 -print -quit)" ]] || {
  echo 'The staging web root must be empty. Preserve existing site files separately.'
  exit 1
}
[[ -f .env ]] || { echo 'Copy .env.example to .env and configure staging first.'; exit 1; }
[[ -f composer.lock ]] || { echo 'The package must contain composer.lock.'; exit 1; }
command -v "$php_bin" >/dev/null
if command -v composer2 >/dev/null; then
  composer_bin=composer2
else
  composer_bin=composer
fi
command -v "$composer_bin" >/dev/null
mkdir -p storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
"$composer_bin" install --no-dev --prefer-dist --no-interaction --no-progress
"$composer_bin" check-platform-reqs --no-dev
"$php_bin" artisan config:clear
"$php_bin" -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!$app->environment("staging") || config("app.debug") ||
    !config("adda.admin_enabled") || config("demo.enabled") ||
    parse_url(config("app.url"), PHP_URL_SCHEME) !== "https") {
    fwrite(STDERR, "Set APP_ENV=staging, APP_DEBUG=false, an HTTPS APP_URL, ADDA_ADMIN_ENABLED=true and ADDA_DEMO_ENABLED=false.\n");
    exit(1);
}
$schema = Illuminate\Support\Facades\Schema::getFacadeRoot();
if ($schema->getTables($schema->getConnection()->getDatabaseName()) !== []) {
    fwrite(STDERR, "Use a new empty staging database.\n");
    exit(1);
}
'
if "$php_bin" -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
exit(config("app.key") ? 1 : 0);
'; then
  "$php_bin" artisan key:generate --force
fi
"$php_bin" artisan migrate --force
"$php_bin" artisan filament:assets
"$php_bin" artisan config:cache
"$php_bin" artisan adda:integrity-check
"$php_bin" artisan adda:health-check

cp -R public/. "$web_root/"
"$php_bin" -r '
$backend = var_export(getcwd(), true);
$controller = "<?php\n\$backend = $backend;\n"
    . "require \$backend . \"/vendor/autoload.php\";\n"
    . "\$app = require \$backend . \"/bootstrap/app.php\";\n"
    . "\$app->usePublicPath(__DIR__);\n"
    . "\$app->handleRequest(Illuminate\\Http\\Request::capture());\n";
if (file_put_contents($argv[1] . "/index.php", $controller) === false) exit(1);
' "$web_root"
printf 'Create the owner from an interactive SSH terminal: cd "%s" && %s artisan adda:create-owner\n' "$backend" "$php_bin"
