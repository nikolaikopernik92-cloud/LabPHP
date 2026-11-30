<?php
declare(strict_types=1);

namespace App\Http\Json;

final class Validator
{
    public const FIELDS = ['code', 'title', 'copies'];
    public const COPIES_MIN = 1;
    public const COPIES_MAX = 100;

    /** @return array{0: array, 1: array} [данные, ошибки] */
    public static function validate(array $input, bool $partial = false): array
    {
        $errors = [];
        $data = [];

        foreach (array_diff(array_keys($input), self::FIELDS) as $key) {
            $errors[(string)$key][] = 'Неизвестное поле';
        }

        foreach (self::FIELDS as $key) {
            if (!array_key_exists($key, $input)) {
                if (!$partial) {
                    $errors[$key][] = 'Обязательное поле';
                }
                continue;
            }
            $v = $input[$key];

            if ($key === 'copies') {
                if (!is_int($v) || $v < self::COPIES_MIN || $v > self::COPIES_MAX) {
                    $errors[$key][] = sprintf('Ожидается integer от %d до %d', self::COPIES_MIN, self::COPIES_MAX);
                } else {
                    $data[$key] = $v;
                }
                continue;
            }

            if (!is_string($v)) {
                $errors[$key][] = 'Ожидается строка';
                continue;
            }
            $v = trim($v);
            $ok = $key === 'code'
                ? preg_match('/^[A-Z]{2,6}[0-9]{2,4}$/', $v) === 1
                : ($v !== '' && mb_strlen($v) <= 150);
            if (!$ok) {
                $errors[$key][] = 'Недопустимое значение';
            } else {
                $data[$key] = $v;
            }
        }

        if ($partial && $input === []) {
            $errors['_body'][] = 'Нет полей для изменения';
        }
        return [$data, $errors];
    }
}
