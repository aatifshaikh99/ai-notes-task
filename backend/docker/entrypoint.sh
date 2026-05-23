#!/bin/sh
set -e

cd /var/www/html

if [ ! -f .env ]; then
    echo "Creating .env from .env.example..."
    cp .env.example .env
fi

echo "Installing Composer dependencies..."
composer install --no-interaction --prefer-dist

if ! grep -q "APP_KEY=base64:" .env 2>/dev/null; then
    echo "Generating application key..."
    php artisan key:generate --force --no-interaction
fi

echo "Waiting for database and running migrations..."
until php artisan migrate --force --no-interaction 2>/dev/null; do
    echo "Database not ready yet, retrying in 3s..."
    sleep 3
done

echo "Generating OpenAPI documentation..."
php artisan l5-swagger:generate --no-interaction 2>/dev/null || true

echo "Starting Laravel development server on http://0.0.0.0:8000"
exec php artisan serve --host=0.0.0.0 --port=8000
