<?php
declare(strict_types=1);

namespace App\Repository;

use PDO;
use PDOException;

final class PdoBookRepository implements BookRepositoryInterface
{
    private const FIELDS = ['code', 'title', 'copies']; // allow-list для UPDATE

    public function __construct(private PDO $pdo) {}

    public function list(int $limit, int $offset): array
    {
        $stmt = $this->pdo->prepare('SELECT id, code, title, copies FROM books ORDER BY id LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return array_map($this->normalize(...), $stmt->fetchAll());
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, code, title, copies FROM books WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $this->normalize($row);
    }

    public function create(array $data): array
    {
        try {
            $stmt = $this->pdo->prepare('INSERT INTO books (code, title, copies) VALUES (:code, :title, :copies)');
            $stmt->execute($data);
        } catch (PDOException $e) {
            throw $this->isDuplicate($e) ? new DuplicateCodeException() : $e;
        }
        return $this->find((int)$this->pdo->lastInsertId());
    }

    public function update(int $id, array $data): ?array
    {
        $set = [];
        $params = ['id' => $id];
        foreach (self::FIELDS as $field) {
            if (array_key_exists($field, $data)) {
                $set[] = $field . ' = :' . $field;
                $params[$field] = $data[$field];
            }
        }
        if ($set === []) {
            return $this->find($id);
        }
        try {
            $this->pdo->prepare('UPDATE books SET ' . implode(', ', $set) . ' WHERE id = :id')->execute($params);
        } catch (PDOException $e) {
            throw $this->isDuplicate($e) ? new DuplicateCodeException() : $e;
        }
        return $this->find($id); // rowCount() не используем: 0 строк при тех же значениях
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM books WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0; // для DELETE это надёжный признак
    }

    /** Только duplicate key MySQL: SQLSTATE 23000 + код драйвера 1062. */
    private function isDuplicate(PDOException $e): bool
    {
        return $e->getCode() === '23000' && (int)($e->errorInfo[1] ?? 0) === 1062;
    }

    private function normalize(array $row): array
    {
        return [
            'id' => (int)$row['id'],
            'code' => (string)$row['code'],
            'title' => (string)$row['title'],
            'copies' => (int)$row['copies'],
        ];
    }
}
