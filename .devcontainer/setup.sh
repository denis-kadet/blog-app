#!/usr/bin/env bash
#
# Установка и подготовка приложения blog-app.
# Запускать ВНУТРИ контейнера (devcontainer или `sail shell`):
#
#   bash .devcontainer/setup.sh
#
# Скрипт идемпотентен: повторный запуск ничего не сломает.

set -euo pipefail

cd "$(dirname "$0")/.."

echo "==> Проверка PHP-расширений"
php -m | grep -q '^pdo_pgsql$' || { echo "ОШИБКА: нет расширения pdo_pgsql"; exit 1; }
php -m | grep -q '^redis$'     || echo "ПРЕДУПРЕЖДЕНИЕ: нет расширения redis (очереди/кеш будут недоступны)"

echo "==> .env"
if [ ! -f .env ]; then
    cp .env.example .env
    echo "    создан .env из .env.example"
fi

if ! grep -qE '^APP_KEY=base64:' .env; then
    php artisan key:generate --ansi
fi

echo "==> Зависимости"
[ -d vendor ] || composer install --no-interaction --prefer-dist
[ -d node_modules ] || npm install

echo "==> Фронтенд (Vite)"
if [ "${NODE_ENV:-development}" = "production" ]; then
    npm run build
else
    # npm run dev поднимает dev-сервер и блокирует терминал — для setup нужна разовая сборка
    npm run build
fi

echo "==> Симлинк хранилища"
rm -rf public/storage
php artisan storage:link

echo "==> База данных"
php artisan migrate --seed --force

echo "==> Очистка кешей конфигурации"
php artisan optimize:clear

echo
echo "Готово. Приложение: ${APP_URL:-http://localhost}"
echo "  Sail:        ./vendor/bin/sail up -d && ./vendor/bin/sail artisan serve --host=0.0.0.0 --port=80"
echo "  Devcontainer: php artisan serve --host=0.0.0.0 --port=80"
echo "  MailHog:     http://localhost:8025"
