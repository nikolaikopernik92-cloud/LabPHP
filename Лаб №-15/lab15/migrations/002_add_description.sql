-- Релиз B: безопасное добавление необязательного поля. Выполнять отдельно от тестов, сначала на staging.
ALTER TABLE projects ADD COLUMN description VARCHAR(255) NULL;
-- Релиз A (явный SELECT нужных полей) остаётся совместимым.
