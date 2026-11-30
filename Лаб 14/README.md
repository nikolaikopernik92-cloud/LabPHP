# Лабораторная работа 14 — JSON API для каталога книг (вариант 2)

Ресурс `books`: `code` (2–6 заглавных латинских букв + 2–4 цифры, уникален), `title` (1–150 символов после trim), `copies` (integer 1–100).

## Требования
PHP 8.2+, расширения pdo_mysql, mbstring, curl; MySQL/MariaDB; Composer 2.

## Подготовка (только тестовая БД)
```bash
composer dump-autoload
mysql -u root -p -e "CREATE DATABASE php_lab14 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p php_lab14 < sql/schema.sql

export DB_DSN='mysql:host=127.0.0.1;dbname=php_lab14;charset=utf8mb4'
export DB_USER='...'
export DB_PASSWORD='...'      # не коммитить
```

## Запуск (только 127.0.0.1, учебная среда)
```bash
# терминал 1 — основной API
php -S 127.0.0.1:8000 -t public public/index.php

# терминал 2 — сервер с fake-репозиторием, только для T17
php -S 127.0.0.1:8001 -t public tests/fixtures/failing_index.php

# терминал 3 — клиент (код возврата 1 при любом FAIL)
php tests/api_smoke.php
```

## Очистка тестовых данных
```bash
mysql -u root -p php_lab14 -e "TRUNCATE TABLE books"
```
Перед запуском клиента таблица должна быть пустой (сценарий T1). Клиент сам удаляет созданные записи в `finally`.

## Журнал
`storage/app.log` (JSON lines: время UTC, уровень, request_id, метод, маршрут, статус, длительность). Каталог `storage` вне `public`, `*.log` в `.gitignore`.

## Структура
- `public/index.php` — единственная публичная точка входа
- `src/App.php` — маршруты, обработка исключений, request_id, журнал
- `src/Http/` — Request, Response, Router, BookController
- `src/Http/Json/` — ApiException, JsonBody (чтение JSON), Validator
- `src/Repository/` — интерфейс, PDO-реализация, DuplicateCodeException
- `tests/api_smoke.php` — HTTP-клиент (T1–T18), `tests/fixtures/failing_index.php` — fake для T17
- `docs/api.md` — контракт API

## Ограничения
Нет аутентификации и авторизации — API нельзя публиковать. Нет транзакций и версий записей при параллельных PATCH.
