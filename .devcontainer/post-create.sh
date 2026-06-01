#!/bin/bash
set -e

cd /srv/app

echo "▶ Installing PHP dependencies..."
composer install --no-interaction --prefer-dist --optimize-autoloader

echo "▶ Waiting for database..."
until php bin/console doctrine:query:sql "SELECT 1" > /dev/null 2>&1; do
    sleep 2
done

echo "▶ Creating database schema..."
php bin/console doctrine:schema:update --force

echo "▶ Loading sample data..."
php bin/console doctrine:fixtures:load --no-interaction

echo ""
echo "✓ Demo ready → http://localhost:8080/admin"
echo "  admin@example.com / admin"
