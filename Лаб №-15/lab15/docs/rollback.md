# Миграция и откат A ↔ B

1. Резервная копия **только учебной БД**: `mysqldump -u USER -p php_lab15_stage > /safe/path/backup.sql` (не в репозиторий!).
2. Проверка восстановления: `CREATE DATABASE php_lab15_restore;` → `mysql ... php_lab15_restore < backup.sql` → сравнить `SELECT COUNT(*)`.
3. Релиз A запущен, smoke пройден (commit ID A записан).
4. `mysql ... php_lab15_stage < migrations/002_add_description.sql`; убедиться, что существующие строки на месте.
5. Релиз B (commit ID B) на 127.0.0.1:8081, smoke пройден, ошибки не выросли.
6. Откат: остановить B, запустить A на той же схеме (поле `description` НЕ удалять), smoke + проверка старых данных.

**Важно:** возврат кода не отменяет внешние эффекты и не восстанавливает удалённые данные — для этого нужен backup.
