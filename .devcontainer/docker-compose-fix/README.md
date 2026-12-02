# Фикс `docker-compose` для Dev Containers

## Проблема

При запуске «Dev Containers: Reopen in Container» VS Code вызывает системный
`docker-compose`, и сборка падает:

```
docker.errors.DockerException: Error while fetching server API version: Not supported URL scheme http+docker
```

Причина — несовместимость версий Python-стека:

| Компонент | Версия | Проблема |
|---|---|---|
| `docker-compose` | 1.29.2 (`/usr/bin/docker-compose`) | не умеет работать с requests ≥ 2.32 |
| `docker` (docker-py) | 5.0.3 | ждёт `requests.adapters.HTTPAdapter` старого API |
| `requests` | 2.34.2 (в `~/.local`) | `get_connection_with_tls_context` отсутствует в urllib3 1.26 |
| `urllib3` | 1.26.5 (системный) | не поддерживает `http+docker` |

Плюс `~/.docker` на этой машине смонтирован **read-only**, из-за чего BuildKit
не может создать `~/.docker/buildx`.

## Решение

Используем **docker-compose v2** (Go-бинарник) через обёртку
`docker-compose-fix/docker-compose`, которая:

- вызывает настоящий compose v2 из `bin/docker-compose`;
- явно задаёт `DOCKER_HOST=unix:///var/run/docker.sock`;
- включает legacy builder (`DOCKER_BUILDKIT=0`), чтобы не требовался `~/.docker/buildx`.

## Установка

```bash
# 1. Скачать compose v2 в проект
mkdir -p .devcontainer/docker-compose-fix/bin
curl -fsSL https://github.com/docker/compose/releases/download/v2.29.7/docker-compose-linux-x86_64 \
  -o .devcontainer/docker-compose-fix/bin/docker-compose
chmod +x .devcontainer/docker-compose-fix/bin/docker-compose .devcontainer/docker-compose-fix/docker-compose

# 2. Проверить
.devcontainer/docker-compose-fix/docker-compose version
```

Затем в VS Code: **Settings** (`Ctrl+,`) → **Dev Containers: Docker Compose Command** →
`.devcontainer/docker-compose-fix/docker-compose`
(или `"dev.containers.dockerComposePath": "${workspaceFolder}/.devcontainer/docker-compose-fix/docker-compose"` в `settings.json`).

После этого: `F1` → **Dev Containers: Rebuild and Reopen in Container**.

## Альтернатива — обновить системный стек (нужен sudo)

```bash
# самый надёжный вариант: перейти на compose v2 plugin
sudo apt-get install -y docker-compose-plugin   # даёт `docker compose`
# и указать VS Code использовать его:
#   "dev.containers.dockerComposePath": "docker"
```

Либо починить python-стек: `pip3 install --user --upgrade "docker>=7" "docker-compose>=2"`.

## Ещё одна причина падения — PHP 8.0

Исходный `docker-compose.yml` собирал образ из `vendor/laravel/sail/runtimes/8.0`
(Ubuntu 20.04 + PPA ondrej для focal). На 2026 год PHP 8.0 из этого PPA убран:

```
E: Unable to locate package php8.0-redis
E: Unable to locate package php8.0-swoole
...
returned a non-zero code: 100
```

Проект переведён на **Sail 8.1** (`ubuntu:22.04` + `php8.1-*`), что соответствует
требованию `composer.json` (`"php": "^8.0||^8.1"`).
