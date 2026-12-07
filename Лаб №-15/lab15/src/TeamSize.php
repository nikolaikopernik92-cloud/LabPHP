<?php
declare(strict_types=1);
namespace App;

final class TeamSize
{
    public const MIN = 1;
    public const MAX = 20;

    public static function validate(int $value): int
    {
        if ($value < self::MIN || $value > self::MAX) {
            throw new \InvalidArgumentException('Invalid team_size');
        }
        return $value;
    }
}
