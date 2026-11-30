<?php
declare(strict_types=1);

// Отдельный клиент: проверяет реальный HTTP. Запуск: php tests/api_smoke.php
// Адреса зафиксированы локальными; из внешних источников не принимаются.
const BASE = 'http://127.0.0.1:8000';
const FAIL_BASE = 'http://127.0.0.1:8001'; // сервер с fake-репозиторием (только для T17)

function callApi(string $base, string $method, string $path, ?string $rawBody = null, ?string $contentType = 'application/json'): array
{
    $ch = curl_init($base . $path);
    $headers = ['Accept: application/json'];
    $respHeaders = [];
    $options = [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$respHeaders): int {
            $parts = explode(':', $line, 2);
            if (count($parts) === 2) {
                $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
            }
            return strlen($line);
        },
    ];
    if ($rawBody !== null) {
        if ($contentType !== null) {
            $headers[] = 'Content-Type: ' . $contentType;
        }
        $options[CURLOPT_POSTFIELDS] = $rawBody;
    }
    $options[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $options);
    $raw = curl_exec($ch);
    if ($raw === false) {
        $err = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('curl: ' . $err);
    }
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return ['status' => $status, 'body' => (string)$raw, 'headers' => $respHeaders,
            'type' => $respHeaders['content-type'] ?? ''];
}

function j(array $b): string
{
    return json_encode($b, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
}

function body(array $r): array
{
    $d = json_decode($r['body'], true);
    return is_array($d) ? $d : [];
}

$failed = false;
$created = [];

function check(string $id, string $label, bool $ok, array $r): void
{
    global $failed;
    if (!$ok) {
        $failed = true;
    }
    printf("%s %s %s | status=%d | type=%s | location=%s | x-request-id=%s | body=%s\n",
        $ok ? 'PASS' : 'FAIL', $id, $label, $r['status'], $r['type'],
        $r['headers']['location'] ?? '-', $r['headers']['x-request-id'] ?? '-',
        mb_substr($r['body'], 0, 220) ?: '(empty)');
}

function uniq(): string
{
    return 'BK' . random_int(1000, 9999);
}

/** Создаёт запись и запоминает id для очистки в finally. */
function createBook(string $code, string $title = 'Тестовая книга', int $copies = 5): array
{
    global $created;
    $r = callApi(BASE, 'POST', '/api/books', j(['code' => $code, 'title' => $title, 'copies' => $copies]));
    $id = body($r)['data']['id'] ?? 0;
    if (is_int($id) && $id > 0) {
        $created[] = $id;
    }
    return [$r, is_int($id) ? $id : 0];
}

try {
    // T1: пустая БД (перед запуском выполните TRUNCATE TABLE books в тестовой БД)
    $r = callApi(BASE, 'GET', '/api/books');
    check('T1', 'список в пустой БД', $r['status'] === 200 && (body($r)['data'] ?? null) === [], $r);

    // T2: создание
    $code = uniq();
    [$r, $id] = createBook($code, 'Тестовая книга', 5);
    check('T2', 'создание', $r['status'] === 201 && $id > 0
        && ($r['headers']['location'] ?? '') === '/api/books/' . $id
        && str_starts_with($r['type'], 'application/json')
        && isset($r['headers']['x-request-id']), $r);

    // T3: чтение
    $r = callApi(BASE, 'GET', '/api/books/' . $id);
    check('T3', 'чтение созданной', $r['status'] === 200 && (body($r)['data'] ?? null)
        === ['id' => $id, 'code' => $code, 'title' => 'Тестовая книга', 'copies' => 5], $r);

    // T4: PATCH title
    $r = callApi(BASE, 'PATCH', '/api/books/' . $id, j(['title' => 'Новое название']));
    $d = body($r)['data'] ?? [];
    check('T4', 'PATCH title', $r['status'] === 200 && ($d['title'] ?? '') === 'Новое название'
        && ($d['code'] ?? '') === $code && ($d['copies'] ?? 0) === 5, $r);

    // T5: повтор PATCH
    $r = callApi(BASE, 'PATCH', '/api/books/' . $id, j(['title' => 'Новое название']));
    check('T5', 'повтор PATCH тех же значений', $r['status'] === 200, $r);

    // T6: DELETE
    $r = callApi(BASE, 'DELETE', '/api/books/' . $id);
    check('T6', 'удаление', $r['status'] === 204 && $r['body'] === '', $r);
    $created = array_values(array_diff($created, [$id]));

    // T7: чтение удалённой
    $r = callApi(BASE, 'GET', '/api/books/' . $id);
    check('T7', 'чтение удалённой', $r['status'] === 404, $r);

    // T8: сломанный JSON
    $r = callApi(BASE, 'POST', '/api/books', '{"code":');
    check('T8', 'сломанный JSON', $r['status'] === 400 && (body($r)['code'] ?? '') === 'invalid_json', $r);

    // T9: [] и null
    $ok = true;
    foreach (['[]', 'null'] as $raw) {
        $r = callApi(BASE, 'POST', '/api/books', $raw);
        $ok = $ok && $r['status'] === 400 && (body($r)['code'] ?? '') === 'object_required';
    }
    check('T9', 'тело [] и null', $ok, $r);

    // T10: Content-Type text/plain
    $r = callApi(BASE, 'POST', '/api/books', j(['code' => uniq(), 'title' => 'Т', 'copies' => 1]), 'text/plain');
    check('T10', 'text/plain', $r['status'] === 415, $r);

    // T11: copies строкой / вне диапазона / дробное
    $ok = true;
    foreach (['"5"', '0', '101', '5.5'] as $v) {
        $r = callApi(BASE, 'POST', '/api/books', '{"code":"' . uniq() . '","title":"Т","copies":' . $v . '}');
        $ok = $ok && $r['status'] === 422 && isset(body($r)['errors']['copies']);
    }
    check('T11', 'copies строкой/вне диапазона', $ok, $r);

    // T12: POST {}
    $r = callApi(BASE, 'POST', '/api/books', '{}');
    $e = body($r)['errors'] ?? [];
    check('T12', 'POST пустого объекта', $r['status'] === 422
        && isset($e['code'], $e['title'], $e['copies']), $r);

    // T13: PATCH {}
    [, $tid] = createBook(uniq(), 'Для PATCH', 3);
    $r = callApi(BASE, 'PATCH', '/api/books/' . $tid, '{}');
    check('T13', 'PATCH пустого объекта', $r['status'] === 422 && isset(body($r)['errors']['_body']), $r);

    // T14: неизвестное поле и id
    $ok = true;
    $r = callApi(BASE, 'POST', '/api/books', j(['code' => uniq(), 'title' => 'Т', 'copies' => 1, 'extra' => 1]));
    $ok = $ok && $r['status'] === 422 && isset(body($r)['errors']['extra']);
    $r = callApi(BASE, 'POST', '/api/books', j(['id' => 1, 'code' => uniq(), 'title' => 'Т', 'copies' => 1]));
    $ok = $ok && $r['status'] === 422 && isset(body($r)['errors']['id']);
    $r = callApi(BASE, 'PATCH', '/api/books/' . $tid, j(['id' => 1]));
    $ok = $ok && $r['status'] === 422 && isset(body($r)['errors']['id']);
    check('T14', 'неизвестное поле / id', $ok, $r);

    // T15: дубликат code
    $dup = uniq();
    createBook($dup);
    $r = callApi(BASE, 'POST', '/api/books', j(['code' => $dup, 'title' => 'Дубль', 'copies' => 2]));
    check('T15', 'повтор code', $r['status'] === 409, $r);

    // T16: 405 + Allow
    $r = callApi(BASE, 'PUT', '/api/books/' . $tid, j(['title' => 'Т']));
    $allow = $r['headers']['allow'] ?? '';
    $ok = $r['status'] === 405 && str_contains($allow, 'GET') && str_contains($allow, 'PATCH') && str_contains($allow, 'DELETE');
    $r2 = callApi(BASE, 'DELETE', '/api/books');
    $ok = $ok && $r2['status'] === 405 && str_contains($r2['headers']['allow'] ?? '', 'POST');
    check('T16', 'запрещённый метод + Allow', $ok, $r);

    // T17: внутренний сбой (сервер с fake-репозиторием на :8001)
    $r = callApi(FAIL_BASE, 'GET', '/api/books');
    $b = body($r);
    $leak = preg_match('/SELECT|PDO|SQLSTATE|\.php|secret|\/var\//i', $r['body']) === 1;
    check('T17', 'внутренний сбой 500', $r['status'] === 500 && !$leak
        && ($b['request_id'] ?? '') !== ''
        && ($b['request_id'] ?? '') === ($r['headers']['x-request-id'] ?? null), $r);

    // T18: границы copies
    $ok = true;
    foreach ([1, 100] as $c) {
        [$r, $cid] = createBook(uniq(), 'Граница ' . $c, $c);
        $ok = $ok && $r['status'] === 201 && (body($r)['data']['copies'] ?? 0) === $c;
    }
    check('T18', 'границы copies 1 и 100', $ok, $r);

    // Дополнительно: 404 для неизвестного пути и 400 для неверного limit
    $r = callApi(BASE, 'GET', '/api/unknown');
    check('X1', 'неизвестный путь', $r['status'] === 404, $r);
    $r = callApi(BASE, 'GET', '/api/books?limit=abc');
    check('X2', 'неверный limit', $r['status'] === 400, $r);
} catch (Throwable $e) {
    $failed = true;
    fwrite(STDERR, 'ERROR ' . $e->getMessage() . PHP_EOL);
} finally {
    foreach ($created as $cid) { // очищаем только созданные тестом записи
        try {
            callApi(BASE, 'DELETE', '/api/books/' . $cid);
        } catch (Throwable) {
        }
    }
}

echo $failed ? "\nRESULT: FAIL\n" : "\nRESULT: ALL PASS\n";
exit($failed ? 1 : 0);
