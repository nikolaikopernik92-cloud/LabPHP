<?php
declare(strict_types=1);
namespace Tests\Integration;

use PDO;

final class TestConnection
{
    private const ALLOWED_DBS = ['php_lab15_test']; // allow-list

    public static function create(): PDO
    {
        if (getenv('APP_ENV') !== 'test') {
            throw new \RuntimeException('Refusing to run: APP_ENV must be "test"');
        }
        $dsn  = getenv('TEST_DB_DSN') ?: '';
        $user = getenv('TEST_DB_USER') ?: '';
        $pass = getenv('TEST_DB_PASSWORD') ?: '';

        if (!preg_match('/(?:^|;)dbname=([^;]+)/', $dsn, $m) || !in_array($m[1], self::ALLOWED_DBS, true)) {
            throw new \RuntimeException('Refusing to run: DB name is not in the test allow-list');
        }
        return new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}
