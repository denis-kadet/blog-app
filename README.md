# Blog App

Учебный проект: **Laravel 13 + Vue 3 (SPA)**, API на `/api_v1`, аутентификация через **Laravel Sanctum**, PostgreSQL, Redis, очереди, MailHog, Swagger.

## Стек

| Слой | Технологии |
|---|---|
| Backend | PHP 8.5, Laravel 13.45 |
| Frontend | Vue 3.5, Vue Router 4, Bootstrap 5.3, Vite 6, axios |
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
./vendor/bin/sail npm install && ./vendor/bin/sail npm run build
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan storage:link
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail artisan serve --host=0.0.0.0 --port=80
```

Остановить: `./vendor/bin/sail down`.

### Вариант 3. Локальный PHP (без Docker)

Нужны PHP 8.3+ (проект проверен на 8.5) с расширениями `pdo_pgsql`, `redis`, `gd`, Node.js 20+ и доступный PostgreSQL/Redis.

```bash
cp .env.example .env
composer install
npm install && npm run build
php artisan key:generate
php artisan storage:link
php artisan migrate --seed
php artisan serve
```

## Фронтенд (Vue)

Vue-приложение собирается **Vite 6** из `resources/js/` и `resources/sass/` в `public/build/`. Laravel подключает бандл через директиву `@vite(...)` в `resources/views/index.blade.php`; SPA раздаётся catch-all'ом в `routes/web.php`.

Все команды выполняются **внутри контейнера** (терминал devcontainer или `./vendor/bin/sail shell`), потому что `node_modules` установлены там:

```bash
npm run dev        # dev-сервер Vite с HMR на http://localhost:5173
npm run build      # production-сборка в public/build/
npm run preview    # локальный предпросмотр собранного бандла
```

С хоста — те же команды через Sail:

```bash
./vendor/bin/sail npm run dev
./vendor/bin/sail npm run build
```

**Два режима работы:**

1. **Разработка (HMR).** Запустите `npm run dev` и `php artisan serve` в разных терминалах. Vite поднимает dev-сервер на порту `5173` и проксирует запросы к API на Laravel; изменения `.vue`-компонентов подхватываются без перезагрузки страницы. Порт проброшен в `docker-compose.yml` (`VITE_PORT`).

   ```bash
   npm run dev                                     # терминал 1 — Vite (5173)
   php artisan serve --host=0.0.0.0 --port=80      # терминал 2 — Laravel (8000)
   ```

2. **Без dev-сервера.** Выполните `npm run build` — ассеты появятся в `public/build/`, и приложение будет раздаваться обычным Laravel по <http://localhost:8000>. Этот режим использует `.devcontainer/setup.sh`.

**Где что лежит:**

| Путь | Назначение |
|---|---|
| `vite.config.js` | конфигурация Vite (плагины Laravel и Vue) |
| `resources/js/app.js` | точка входа: `createApp(App).use(router).mount('#app')` |
| `resources/js/bootstrap.js` | axios, `api_token` из localStorage, перехватчик 401/419 |
| `resources/js/router.js` | маршруты SPA (`/`, `/blog`, `/blog/:slug`, `/login`, `/singup`, `/users`, `/contacts`, `/about`, `/team`, 404) |
| `resources/js/components/` | Vue 3 SFC (`PageHome`, `PageBlog`, `PagePost`, `PostCard`, `PageContacts` и др.) |
| `resources/js/api/blog.js` | клиент API блога: `fetchPosts`, `fetchPost`, `fetchTags`, `errorMessage` |
| `resources/js/markdown.js` | рендер Markdown (`marked`) + санитизация (`DOMPurify`) |
| `resources/js/routes.json` | URL API для фронта, генерируется `php artisan route:json` |
| `resources/sass/app.scss` | стили (Bootstrap 5 + `_variables.scss`) |

**Важно:** после изменения маршрутов в `routes/*.php` выполните `php artisan route:json` — иначе фронт будет обращаться к старым URL из `resources/js/routes.json`.

> Каталог `public/build/` в git не попадает: перед деплоем нужен `npm run build`.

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

Плюс 6 демо-статей блога (Markdown, с тегами и осмысленными слагами) и 2 черновика.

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
| GET | `/api_v1/posts` | Лента статей: `q`, `tag`, `page`, `per_page` | все |
| GET | `/api_v1/posts/{slug}` | Статья по слагу (+ счётчик просмотров) | все / черновик — автор или admin |
| GET | `/api_v1/tags` | Теги с числом опубликованных статей | все |
| POST | `/api_v1/posts` | Создать статью (`multipart` если с обложкой) | auth |
| PUT/PATCH | `/api_v1/posts/{slug}` | Редактировать статью | автор / admin |
| POST | `/api_v1/posts/{slug}/publish` | Переключить черновик ⇄ публикация | автор / admin |
| DELETE | `/api_v1/posts/{slug}` | Мягкое удаление + удаление обложки | автор / admin |

Авторизация: `Authorization: Bearer <token>`. Для SPA токен кладётся в `localStorage` под ключом `api_token` и подставляется в `resources/js/bootstrap.js`.

**Блог**

- Текст статей хранится в **Markdown** и рендерится на клиенте через `marked` + санитизация `DOMPurify` (`resources/js/markdown.js`). Свободный HTML из текста не может стать XSS.
- Слаг генерируется транслитом из заголовка (`Str::slug`), дубли получают суффикс `-2`, `-3`.
- `status`: `draft` | `published`. У черновиков `published_at = null`; при публикации без явной даты ставится текущее время.
- Обложка — файл до 4 МБ (`png/jpg/webp`) в `storage/app/public/uploads/covers`, отдаётся через `/storage/...`.
- Счётчик просмотров растёт не чаще раза в час на посетителя (ключ в кэше, Redis).
- В списке статей полный `content` не отдаётся — только `excerpt`; `content` приходит в `GET /posts/{slug}`.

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

# Статьи про Laravel
curl 'http://localhost:8000/api_v1/posts?tag=laravel&per_page=5' -H 'Accept: application/json'

# Одна статья
curl http://localhost:8000/api_v1/posts/kak-ia-perevel-laravel-9-na-laravel-13-i-ne-sosel-s-uma \
  -H 'Accept: application/json'

# Создать опубликованную статью с обложкой и тегами
curl -X POST http://localhost:8000/api_v1/posts \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN" \
  -F 'title=Моя статья' \
  -F 'content=Текст в **Markdown**' \
  -F 'status=published' \
  -F 'tags[]=Laravel' -F 'tags[]=PHP' \
  -F 'cover=@cover.jpg'
```

## Права доступа

| Действие | Гость | Пользователь | Admin |
|---|---|---|---|
| Список пользователей | ✗ | ✗ | ✓ |
| Просмотр профиля | ✗ | свой | любой |
| Редактирование профиля | ✗ | своего | любого |
| Удаление пользователя | ✗ | ✗ | ✓ (кроме себя) |
| Чтение опубликованных статей | ✓ | ✓ | ✓ |
| Чтение черновика | ✗ | свой | любой |
| Создание статьи | ✗ | ✓ | ✓ |
| Редактирование / удаление статьи | ✗ | своей | любой |

Права описаны в `app/Policies/UserPolicy.php` и `app/Policies/PostPolicy.php`. Поля `admin` и `active` не входят в `$fillable` — эскалация прав через `PUT /users/{id}` невозможна.

## Структура

```
bootstrap/app.php            конфигурация приложения (маршруты, middleware, исключения)
bootstrap/providers.php      список провайдеров
app/
  Http/Controllers/API/V1/   AuthController, UserController, PostController, ContactController, UpdateAvatar
  Http/Requests/API/V1/      валидация запросов (Store/UpdatePostRequest и др.)
  Http/Resources/            UserResource, PostResource, PostCollection, TagResource, LoginResource
  Models/                    User, Post, Tag, Contact
  Policies/                  UserPolicy, PostPolicy
  Services/                  UserService, PostService (слаги, обложки, теги, просмотры)
  Jobs/Email/SendEmailJob    письмо о регистрации через очередь
  Notifications/             уведомление о заявке с формы обратной связи
  Rules/                     Phone, FileSizeAvatar
routes/api_v1.php            API
routes/web.php               SPA catch-all
resources/js/                Vue 3 SPA, routes.json генерируется `php artisan route:json`
  api/blog.js                тонкий клиент API блога
  markdown.js                рендер Markdown + DOMPurify
  components/                PageHome, PageBlog, PagePost, PostCard, PageAbout, PageContacts, ...
vite.config.js               сборка фронтенда
database/migrations          схема БД
tests/Feature                AuthTest, UserAccessTest, ContactTest, PostTest
```

## Тесты

```bash
./vendor/bin/sail test        # или: php artisan test
```

Тесты используют отдельную БД `testing` (её создаёт Sail при первом старте; параметры заданы в `phpunit.xml`), плюс `RefreshDatabase` — локальная база разработки не затрагивается.

Текущее состояние: **47 тестов / 138 утверждений**, все проходят на PHP 8.5 + Laravel 13.45. Покрыто: авторизация, права пользователей, форма обратной связи, весь блог — доступ к черновикам, CRUD постов, публикация, уникальность слагов, фильтры и поиск, счётчик просмотров, теги.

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
| `VITE_PORT` | порт dev-сервера Vite (`5173`) |
| `L5_SWAGGER_GENERATOR_MODE` | режим генерации Swagger (`classic` для `@OA`-аннотаций) |

## Лицензия

MIT (фреймворк Laravel).
