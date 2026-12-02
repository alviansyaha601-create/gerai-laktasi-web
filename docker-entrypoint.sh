#!/bin/sh
set -e
# Port dari hosting (Render memberi $PORT)
PORT="${PORT:-80}"
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
# Bentuk config/config.php dari environment variable (password tidak ikut GitHub)
php -r '
$c = [
  "host"   => getenv("DB_HOST") ?: "localhost",
  "port"   => getenv("DB_PORT") ?: "5432",
  "dbname" => getenv("DB_NAME") ?: "postgres",
  "user"   => getenv("DB_USER") ?: "postgres",
  "pass"   => getenv("DB_PASS") ?: "",
  "admin_user" => getenv("ADMIN_USER") ?: "admin",
  "admin_pass" => getenv("ADMIN_PASS") ?: "admin123",
];
file_put_contents("/var/www/html/config/config.php", "<?php\nreturn " . var_export($c, true) . ";\n");
'
exec docker-php-entrypoint "$@"
