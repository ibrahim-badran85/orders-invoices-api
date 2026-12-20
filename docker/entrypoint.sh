#!/bin/sh
set -e

cd /app

if [ ! -f .env ]; then
    cp .env.example .env
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force
fi

echo "Waiting for the database at ${DB_HOST:-mysql}:${DB_PORT:-3306} ..."
php -r '
$host = getenv("DB_HOST") ?: "mysql";
$port = getenv("DB_PORT") ?: "3306";
$user = getenv("DB_USERNAME") ?: "orders";
$pass = getenv("DB_PASSWORD") ?: "secret";
for ($i = 0; $i < 60; $i++) {
    try {
        new PDO("mysql:host={$host};port={$port}", $user, $pass);
        exit(0);
    } catch (PDOException $e) {
        sleep(2);
    }
}
fwrite(STDERR, "Database did not become reachable in time.\n");
exit(1);
'

php artisan migrate --force
php /usr/local/bin/seed-if-empty.php

exec "$@"
