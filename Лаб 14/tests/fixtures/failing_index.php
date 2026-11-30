<?php
declare(strict_types=1);

// ТОЛЬКО для теста T17: сервер на порту 8001 с «сломанным» репозиторием.
// Запуск: php -S 127.0.0.1:8001 -t public tests/fixtures/failing_index.php

use App\App;
use App\Http\Request;
use App\Logger;
use App\Repository\BookRepositoryInterface;

$root = require dirname(__DIR__, 2) . '/src/bootstrap.php';

final class FailingRepository implements BookRepositoryInterface
{
    private function fail(): never
    {
        // Сообщение намеренно содержит «секреты»: клиент не должен их увидеть.
        throw new PDOException('SQLSTATE[HY000]: SELECT * FROM books /var/www/secret/Repo.php');
    }
    public function list(int $limit, int $offset): array { $this->fail(); }
    public function find(int $id): ?array { $this->fail(); }
    public function create(array $data): array { $this->fail(); }
    public function update(int $id, array $data): ?array { $this->fail(); }
    public function delete(int $id): bool { $this->fail(); }
}

(new App(
    static fn () => new FailingRepository(),
    new Logger($root . '/storage/app.log'),
))->run(Request::fromGlobals());
