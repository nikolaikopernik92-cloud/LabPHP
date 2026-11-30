<?php
declare(strict_types=1);

namespace App;

/** JSON-lines журнал. Тела запросов, SQL и сообщения исключений не пишем. */
final class Logger
{
    public function __construct(private string $file) {}

    public function log(string $level, array $context): void
    {
        $line = json_encode(
            ['ts' => gmdate('Y-m-d\TH:i:s\Z'), 'level' => $level] + $context,
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
        if ($line === false) {
            return;
        }
        $dir = dirname($this->file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($this->file, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
