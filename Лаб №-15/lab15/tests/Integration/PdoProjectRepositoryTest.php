<?php
declare(strict_types=1);
namespace Tests\Integration;

use App\DuplicateCodeException;
use App\PdoProjectRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class PdoProjectRepositoryTest extends TestCase
{
    private PDO $pdo;
    private PdoProjectRepository $repository;

    protected function setUp(): void
    {
        $this->pdo = TestConnection::create();
        $this->pdo->beginTransaction();
        $this->repository = new PdoProjectRepository($this->pdo);
    }

    protected function tearDown(): void
    {
        if (isset($this->pdo) && $this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    /** I1 */
    public function testCreateAndReadById(): void
    {
        $created = $this->repository->create('I1-CODE', 'Integration', 7);
        $found = $this->repository->find($created['id']);
        self::assertSame($created, $found);
        self::assertIsInt($found['id']);
        self::assertIsInt($found['team_size']);
        self::assertSame(7, $found['team_size']);
    }

    /** I2 */
    public function testDuplicateCodeIsDomainConflict(): void
    {
        $this->repository->create('I2-CODE', 'First', 3);
        try {
            $this->repository->create('I2-CODE', 'Second', 4);
            self::fail('DuplicateCodeException expected');
        } catch (DuplicateCodeException) {
            $st = $this->pdo->prepare('SELECT COUNT(*) FROM projects WHERE code = ?');
            $st->execute(['I2-CODE']);
            self::assertSame(1, (int)$st->fetchColumn());
        }
    }

    /** I3 */
    public function testUpdateWithSameValuesIsNotFalse404(): void
    {
        $c = $this->repository->create('I3-CODE', 'Same', 10);
        $u = $this->repository->update($c['id'], 'I3-CODE', 'Same', 10);
        self::assertNotNull($u);
        self::assertSame($c, $u);
    }
}
