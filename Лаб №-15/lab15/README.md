# Лабораторная 15 — вариант 6: «Проекты» (team_size 1–20)

Учебный проект. Все команды — только для локальной/учебной среды.

## Требования
PHP ≥ 8.2, Composer 2.x, расширения pdo_mysql, mbstring, curl; MySQL 8.x. (Укажите свои фактические версии.)

## Подготовка БД
```sql
CREATE DATABASE php_lab15_test CHARACTER SET utf8mb4;
CREATE USER 'lab15_test'@'localhost' IDENTIFIED BY 'CHANGE_LOCALLY';
GRANT ALL ON php_lab15_test.* TO 'lab15_test'@'localhost';  -- только на тестовую схему
```
```bash
mysql -u lab15_test -p php_lab15_test < migrations/001_create_projects.sql
```
Аналогично для `php_lab15_stage` (staging).

## Тесты
```bash
composer validate --strict
composer install --prefer-dist --no-interaction
APP_ENV=test TEST_DB_DSN="mysql:host=127.0.0.1;dbname=php_lab15_test;charset=utf8mb4" \
  TEST_DB_USER=lab15_test TEST_DB_PASSWORD=... \
  vendor/bin/phpunit --bootstrap vendor/autoload.php tests/Unit tests/Integration
composer audit
```
HTTP: запустите приложение с тестовыми APP_ENV/DSN, затем `BASE_URL=http://127.0.0.1:8080 php tests/Http/api_smoke.php`.

## Производительность
`php tests/perf/seed.php` → `php tests/perf/bench.php before` → одно обоснованное изменение → `php tests/perf/bench.php after`.
