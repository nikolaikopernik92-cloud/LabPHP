<?php
declare(strict_types=1);
namespace App;

/** Единое место правил для HTML- и JSON-контроллеров (без дублирования). */
final class ProjectValidator
{
    /**
     * @param array<string,mixed> $input декодированный JSON / данные формы
     * @return array{code:string,title:string,team_size:int}
     */
    public function validate(array $input): array
    {
        $errors = [];

        $code = $input['code'] ?? null;
        if (!is_string($code) || !preg_match('/^[A-Z0-9-]{3,20}$/', trim($code))) {
            $errors['code'] = 'Required: 3-20 chars A-Z, 0-9, hyphen';
        }

        $title = $input['title'] ?? null;
        $title = is_string($title) ? trim($title) : null;
        if ($title === null || $title === '' || mb_strlen($title) > 100) {
            $errors['title'] = 'Required: 1-100 chars';
        }

        // JSON-граница: "5", null, true, 5.0, [] отклоняются ДО типизированного метода
        $size = $input['team_size'] ?? null;
        if (!is_int($size)) {
            $errors['team_size'] = 'Must be an integer';
        } else {
            try {
                TeamSize::validate($size);
            } catch (\InvalidArgumentException) {
                $errors['team_size'] = 'Must be between ' . TeamSize::MIN . ' and ' . TeamSize::MAX;
            }
        }

        if ($errors) {
            throw new ValidationException($errors);
        }
        return ['code' => trim($code), 'title' => $title, 'team_size' => $size];
    }
}
