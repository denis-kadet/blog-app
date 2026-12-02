# Blog App

Учебный проект: **Laravel 9 + Vue 2 (SPA)**, API на `/api_v1`, аутентификация через **Laravel Sanctum**, PostgreSQL, Redis, очереди, MailHog, Swagger.

## Стек

| Слой | Технологии |
|---|---|
| Backend | PHP 8.0/8.1, Laravel 9.52 |
| Frontend | Vue 2.6, Vue Router, Bootstrap 5, Laravel Mix, axios |
| БД | PostgreSQL 15 |
| Кеш / очереди | Redis + Horizon |
| Почта | MailHog (локально) |
| Документация API | l5-swagger (`/api_v1/documentation`), API-to-Postman |
| Окружение | Docker Compose / Laravel Sail / devcontainer |

## Быстрый старт

### Вариант 1. VS Code Dev Container (рекомендуется)

1. Установите расширение **Dev Containers** и Docker.
2. Откройте папку проекта → `F1` → **Dev Containers: Reopen in Container**.
3. Контейнер сам выполнит `.devcontainer/setup.sh`: скопирует `.env`, сгенерирует ключ, поставит зависимости, соберёт фронт, создаст симлинк хранилища, накатит миграции и сиды.
4. В терминале контейнера:
   ```bash
   php artisan serve --host=0.0.0.0 --port=80
   ```

Приложение: <http://localhost:8000> · MailHog: <http://localhost:8025>

> **Если контейнер не открывается** (`Not supported URL scheme http+docker` или
> `Unable to locate package php8.0-*`) — см. [`.devcontainer/docker-compose-fix/README.md`](.devcontainer/docker-compose-fix/README.md).
> Кратко: VS Code нужно переключить на compose v2 —
> `dev.containers.dockerComposePath` уже прописан в `devcontainer.json`, осталось скачать бинарник.

### Вариант 2. Laravel Sail (с хоста)

```bash
cp .env.example .env
./vendor/bin/sail up -d
./vendor/bin/sail composer install
./vendor/bin/sail npm install && ./vendor/bin/sail npm run dev
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan storage:link
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail artisan serve --host=0.0.0.0 --port=80
```

Остановить: `./vendor/bin/sail down`.

### Вариант 3. Локальный PHP (без Docker)

Нужны PHP 8.0/8.1 с расширениями `pdo_pgsql`, `redis`, `gd`, Node.js и доступный PostgreSQL/Redis.

```bash
cp .env.example .env
composer install
npm install && npm run dev
php artisan key:generate
php artisan storage:link
php artisan migrate --seed
php artisan serve
```

## Фронтенд (Vue)

Vue-приложение собирается **Laravel Mix** из `resources/js/` и `resources/sass/` в `public/js/app.js` и `public/css/app.css`. Отдельного dev-сервера Vue нет: SPA раздаётся Laravel из `resources/views/index.blade.php` (catch-all в `routes/web.php`), поэтому Vue «живёт» внутри приложения — сначала должен быть поднят бэкенд.

Все команды выполняются **внутри контейнера** (терминал devcontainer или `./vendor/bin/sail shell`), потому что `node_modules` установлены там:

```bash
npm run dev        # разовая сборка (development)
npm run watch      # пересборка при изменении .vue / .js / .scss
npm run prod       # production-сборка (минификация)
```

Если работаете с хоста — те же команды через Sail:

```bash
./vendor/bin/sail npm run dev
./vendor/bin/sail npm run watch
```

**Порядок запуска:**

```bash
npm run watch                                   # терминал 1 — сборка фронта
php artisan serve --host=0.0.0.0 --port=80      # терминал 2 — бэкенд
```

Открыть <http://localhost:8000>. После изменения `.vue`-компонента Mix пересоберёт бандл — обновите страницу (без HMR-режима перезагрузка ручная).

**Где что лежит:**

| Путь | Назначение |
|---|---|
| `resources/js/app.js` | точка входа: Vue + Vue Router + `bootstrap.js` |
| `resources/js/router.js` | маршруты SPA (`/`, `/login`, `/singup`, `/users`, `/contacts`, `/about`, `/team`) |
| `resources/js/components/` | Vue-компоненты (`PageHome`, `AuthLogin`, `Users`, `PageContacts` и др.) |
| `resources/js/routes.json` | URL API для фронта, генерируется `php artisan route:json` |
| `resources/sass/app.scss` | стили (Bootstrap 5) |

**Важно:** после изменения маршрутов в `routes/*.php` выполните `php artisan route:json` — иначе фронт будет обращаться к старым URL из `resources/js/routes.json`.

## Порты

| Сервис | Адрес |
|---|---|
| Приложение | <http://localhost:8000> (`APP_PORT`) |
| MailHog UI | <http://localhost:8025> |
| PostgreSQL | `localhost:5432` |
| Redis | `localhost:6379` |

## Тестовый доступ

После `migrate --seed` создаётся администратор:

- **email:** `admin@example.com`
- **пароль:** `Password1!`

Плюс 50 случайных пользователей и постов.

## API

Базовый префикс — `/api_v1`. Документация: `/api_v1/documentation` (после `php artisan l5-swagger:generate`).

| Метод | URI | Описание | Доступ |
|---|---|---|---|
| POST | `/api_v1/signup` | Регистрация, возвращает Bearer-токен | все |
| POST | `/api_v1/login` | Вход, возвращает Bearer-токен | все |
| POST | `/api_v1/logout` | Отзыв всех токенов пользователя | auth |
| GET | `/api_v1/users` | Список пользователей (пагинация, `data.items`) | admin |
| GET | `/api_v1/users/{user}` | Профиль | владелец / admin |
| PUT/PATCH | `/api_v1/users/{user}` | Обновление профиля | владелец / admin |
| DELETE | `/api_v1/users/{user}` | Мягкое удаление | admin |
| POST | `/api_v1/users/avatar` | Загрузка аватарки текущего пользователя | auth |
| POST | `/api_v1/contacts` | Форма обратной связи | все |

Авторизация: `Authorization: Bearer <token>`. Для SPA токен кладётся в `localStorage` под ключом `api_token` и подставляется в `resources/js/bootstrap.js`.

### Примеры

```bash
# Регистрация
curl -X POST http://localhost:8000/api_v1/signup \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"nickname":"JohnDoe1","email":"john@example.com","telephone":"79998887766",
       "password":"Vlad210(SD)","password_confirm":"Vlad210(SD)"}'

# Вход
curl -X POST http://localhost:8000/api_v1/login \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"email":"john@example.com","password":"Vlad210(SD)"}'

# Список пользователей (только admin)
curl http://localhost:8000/api_v1/users -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN"

# Заявка с формы обратной связи
curl -X POST http://localhost:8000/api_v1/contacts \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d '{"firstname":"Ivan","email":"ivan@example.com","telephone":"79998887766","descr":"Нужен сайт"}'
```

## Права доступа

| Действие | Гость | Пользователь | Admin |
|---|---|---|---|
| Список пользователей | ✗ | ✗ | ✓ |
| Просмотр профиля | ✗ | свой | любой |
| Редактирование профиля | ✗ | своего | любого |
| Удаление пользователя | ✗ | ✗ | ✓ (кроме себя) |

Права описаны в `app/Policies/UserPolicy.php`. Поля `admin` и `active` не входят в `$fillable` — эскалация прав через `PUT /users/{id}` невозможна.

## Структура

```
app/
  Http/Controllers/API/V1/   AuthController, UserController, ContactController, UpdateAvatar
  Http/Requests/API/V1/      валидация запросов
  Http/Resources/            UserResource, LoginResource, UserCollection, PostResource
  Policies/                  UserPolicy
  Services/                  UserService (регистрация, профиль, аватарки)
  Jobs/Email/SendEmailJob    письмо о регистрации через очередь
  Notifications/             уведомление о заявке с формы обратной связи
  Rules/                     Phone, FileSizeAvatar
routes/api_v1.php            API
routes/web.php               SPA catch-all
resources/js/                Vue-приложение, routes.json генерируется `php artisan route:json`
database/migrations          схема БД
tests/Feature                AuthTest, UserAccessTest, ContactTest
```

## Тесты

```bash
./vendor/bin/sail test        # или: php artisan test
```

Тесты используют отдельную БД (`laravel_test`, создаётся скриптом из Sail) и `RefreshDatabase`.

## Очереди

```bash
./vendor/bin/sail artisan horizon     # воркеры
./vendor/bin/sail artisan queue:work  # без Horizon
```

Письма о регистрации отправляются через `SendEmailJob`; троттлинг — Redis (`2/сек`), без расширения Redis джоб отправит письмо без ограничения.

## Полезные команды

```bash
php artisan route:json           # экспорт маршрутов в resources/js/routes.json
php artisan make:action Foo      # генератор Action (app/Actions)
php artisan make:service Foo     # генератор Service (app/Services)
php artisan l5-swagger:generate  # перегенерация Swagger
php artisan make:postman         # коллекция Postman
php artisan migrate:fresh --seed # пересоздать БД
```

## Файлы и аватарки

Аватарки хранятся на диске `public` в `storage/app/public/uploads/avatar`, в БД пишется относительный путь. Симлинк `public/storage` относительный — пересоздайте командой `php artisan storage:link`, если он битый.

## Переменные окружения

Ключевые (см. `.env.example`):

| Переменная | Назначение |
|---|---|
| `APP_PORT` | порт приложения в Sail/devcontainer |
| `DB_*` | подключение к PostgreSQL |
| `CACHE_DRIVER`, `QUEUE_CONNECTION` | Redis |
| `MAIL_HOST` | `mailhog` локально |
| `MAIL_CONTACT_ADDRESS` | получатель заявок с формы обратной связи |
| `REDIS_PORT` | внутренний порт Redis (`6379`) |
| `FORWARD_REDIS_PORT` | порт Redis на хосте |

## Лицензия

MIT (фреймворк Laravel).
