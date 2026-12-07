# Развёртывание

## Учебный локальный релиз (A)
```bash
git rev-parse HEAD                      # записать commit ID релиза A
mkdir ../release-A && git archive HEAD | tar -x -C ../release-A
cd ../release-A
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
export APP_ENV=staging APP_DEBUG=0 DB_DSN=... DB_USER=... DB_PASSWORD=...
php -S 127.0.0.1:8081 -t public public/index.php     # только стенд, не production
```
Проверка: `curl -i http://127.0.0.1:8081/.env` и `/vendor/autoload.php`, `/src/...` → не должны отдавать содержимое (404).
Smoke из исходного дерева: `BASE_URL=http://127.0.0.1:8081 php tests/Http/api_smoke.php`.
Остановка: Ctrl+C / `kill <pid>`.

## План production (не выполняется в работе)
- Nginx/Apache + PHP-FPM, document root = `public/`, HTTPS (TLS), запрет доступа к .env, vendor, src, storage, дампам.
- Секреты — через окружение/секрет-хранилище; отдельные БД и учётные записи для test/staging/production.
- `php.ini`: display_errors=Off, log_errors=On, expose_php=Off; OPcache: после деплоя reset (reload FPM).
- Запись только в `storage/logs` (не chmod 777 на проект); без phpinfo и тестовых маршрутов ошибки.
- Бэкапы по расписанию + проверка восстановления; мониторинг и ротация журналов.
