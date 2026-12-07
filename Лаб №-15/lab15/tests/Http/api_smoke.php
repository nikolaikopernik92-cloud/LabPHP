<?php
declare(strict_types=1);
/**
 * HTTP-контракт H1-H8 + финальный smoke. Запуск:
 *   BASE_URL=http://127.0.0.1:8080 php tests/Http/api_smoke.php
 * Ненулевой код при любой ошибке. Адаптируйте путь/форму ошибок под контракт лабораторной 14.
 */
$base = rtrim(getenv('BASE_URL') ?: 'http://127.0.0.1:8080', '/');
$path = '/api/projects';
$failures = [];
$createdIds = [];

function call(string $method, string $url, ?string $body = null, array $headers = []): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 5, CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    $raw = curl_exec($ch);
    if ($raw === false) { $e = curl_error($ch); curl_close($ch); throw new RuntimeException("cURL: $e"); }
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $hs = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    $hdr = strtolower(substr($raw, 0, $hs));
    return [$status, $hdr, substr($raw, $hs)];
}

function check(string $id, bool $cond, string $msg = ''): void
{
    global $failures;
    echo ($cond ? "[PASS] " : "[FAIL] ") . $id . ($cond || $msg === '' ? '' : " — $msg") . PHP_EOL;
    if (!$cond) $failures[] = $id;
}

const JSON_H = ['Content-Type: application/json'];
$unique = 'H' . substr(bin2hex(random_bytes(4)), 0, 8) ;

try {
    // H1
    [$s, $h, $b] = call('GET', "$base$path");
    $j = json_decode($b, true);
    check('H1', $s === 200 && str_contains($h, 'application/json') && is_array($j['data'] ?? null), "status=$s");

    // H2
    [$s, $h, $b] = call('POST', "$base$path", json_encode(['code' => $unique, 'title' => 'Smoke', 'team_size' => 5]), JSON_H);
    $j = json_decode($b, true);
    $id = $j['data']['id'] ?? ($j['id'] ?? null);
    if (is_int($id)) $createdIds[] = $id;
    check('H2', $s === 201 && str_contains($h, "\nlocation:") && is_int($id), "status=$s");

    // H3
    [$s, , $b] = call('GET', "$base$path/" . (int)$id);
    $j = json_decode($b, true);
    $d = $j['data'] ?? $j;
    check('H3', $s === 200 && ($d['code'] ?? null) === $unique && ($d['team_size'] ?? null) === 5, "status=$s");

    // H4 (вне диапазона)
    [$s, , $b] = call('POST', "$base$path", json_encode(['code' => $unique . 'X', 'title' => 'Bad', 'team_size' => 21]), JSON_H);
    $j = json_decode($b, true);
    [$sl, , $bl] = call('GET', "$base$path?limit=100");
    $leaked = str_contains($bl, $unique . 'X');
    check('H4', $s === 422 && is_array($j) && !$leaked, "status=$s leaked=" . var_export($leaked, true));

    // H5 (сломанный JSON)
    [$s, , $b] = call('POST', "$base$path", '{"code": ', JSON_H);
    check('H5', $s === 400 && json_decode($b, true) !== null, "status=$s");

    // H6 (text/plain)
    [$s] = call('POST', "$base$path", 'x', ['Content-Type: text/plain']);
    check('H6', $s === 415, "status=$s");

    // H7
    [$s, , $b] = call('DELETE', "$base$path/" . (int)$id);
    check('H7', $s === 204 && $b === '', "status=$s");
    if ($s === 204) $createdIds = array_diff($createdIds, [$id]);

    // H8
    [$s, , $b] = call('GET', "$base$path/" . (int)$id);
    check('H8', $s === 404 && !preg_match('/stack|trace|PDO|SQLSTATE|\.php/i', $b), "status=$s");

    // Финальный smoke: 404 неизвестного пути, нет секретов/stack trace
    [$s, , $b] = call('GET', "$base/no/such/path");
    check('S4', $s === 404, "status=$s");
    [, , $all] = call('GET', "$base$path");
    check('S5', !preg_match('/password|DB_DSN|Stack trace|SQLSTATE/i', $all . $b));
} catch (Throwable $e) {
    $failures[] = 'EXCEPTION: ' . $e->getMessage();
    fwrite(STDERR, 'Fatal: ' . $e->getMessage() . PHP_EOL);
} finally {
    foreach ($createdIds as $cid) {          // очистка по сохранённым ID
        try { call('DELETE', "$base$path/$cid"); }
        catch (Throwable $e) { fwrite(STDERR, "cleanup $cid failed: {$e->getMessage()}\n"); }
    }
}
exit($failures ? 1 : 0);
