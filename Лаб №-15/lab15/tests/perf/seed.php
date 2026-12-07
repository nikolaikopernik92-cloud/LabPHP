<?php
declare(strict_types=1);
// Только тестовая/учебная БД! php tests/perf/seed.php  (APP_ENV=test или staging, DB_* из окружения)
$pdo = new PDO(getenv('DB_DSN'), getenv('DB_USER'), getenv('DB_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("DELETE FROM projects WHERE code LIKE 'PERF-%'");
$st = $pdo->prepare('INSERT INTO projects (code, title, team_size) VALUES (?, ?, ?)');
$pdo->beginTransaction();
for ($i = 1; $i <= 1000; $i++) $st->execute([sprintf('PERF-%04d', $i), "Synthetic project $i", ($i % 20) + 1]);
$pdo->commit();
echo "Seeded 1000 rows\n";
