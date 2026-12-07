<?php
declare(strict_types=1);
namespace App;

use PDO;
use PDOException;

/** Адаптируйте под Repository из лабораторной 14, если он уже есть. */
final class PdoProjectRepository
{
    private const COLUMNS = 'id, code, title, team_size'; // без SELECT *

    public function __construct(private PDO $pdo) {}

    /** @return array{id:int,code:string,title:string,team_size:int} */
    public function create(string $code, string $title, int $teamSize): array
    {
        try {
            $st = $this->pdo->prepare('INSERT INTO projects (code, title, team_size) VALUES (:c, :t, :s)');
            $st->execute([':c' => $code, ':t' => $title, ':s' => $teamSize]);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new DuplicateCodeException('Project code already exists', 0, $e);
            }
            throw $e;
        }
        return $this->find((int)$this->pdo->lastInsertId()) ?? throw new \LogicException('Row vanished');
    }

    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM projects WHERE id = :id');
        $st->execute([':id' => $id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->normalize($row) : null;
    }

    /** null = ресурса нет. Одинаковые значения НЕ дают ложный 404 (rowCount в MySQL = 0). */
    public function update(int $id, string $code, string $title, int $teamSize): ?array
    {
        try {
            $st = $this->pdo->prepare('UPDATE projects SET code=:c, title=:t, team_size=:s WHERE id=:id');
            $st->execute([':c' => $code, ':t' => $title, ':s' => $teamSize, ':id' => $id]);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new DuplicateCodeException('Project code already exists', 0, $e);
            }
            throw $e;
        }
        return $this->find($id);
    }

    public function delete(int $id): bool
    {
        $st = $this->pdo->prepare('DELETE FROM projects WHERE id = :id');
        $st->execute([':id' => $id]);
        return $st->rowCount() === 1;
    }

    /** @return list<array> */
    public function list(int $limit = 20, int $offset = 0): array
    {
        $limit = max(1, min(100, $limit));
        $st = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM projects ORDER BY id LIMIT :l OFFSET :o');
        $st->bindValue(':l', $limit, PDO::PARAM_INT);
        $st->bindValue(':o', max(0, $offset), PDO::PARAM_INT);
        $st->execute();
        return array_map($this->normalize(...), $st->fetchAll(PDO::FETCH_ASSOC));
    }

    private function normalize(array $r): array
    {
        return ['id' => (int)$r['id'], 'code' => (string)$r['code'],
                'title' => (string)$r['title'], 'team_size' => (int)$r['team_size']];
    }
}
