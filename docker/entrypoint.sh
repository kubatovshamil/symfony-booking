#!/bin/sh
set -e

mkdir -p var
touch var/data.db

php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
php bin/console messenger:setup-transports --no-interaction || true
php bin/console app:seed-demo --no-interaction

exec "$@"
