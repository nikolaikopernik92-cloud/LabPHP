<?php
declare(strict_types=1);
// php tests/perf/bench.php before   |   php tests/perf/bench.php after
$label = $argv[1] ?? 'run';
$base = rtrim(getenv('BASE_URL') ?: 'http://127.0.0.1:8080', '/');
$url = "$base/api/projects?limit=20";
$times = []; $errors = 0;

for ($i = 0; $i < 35; $i++) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5]);
    $start = hrtime(true);
    $raw = curl_exec($ch);
    $ms = (hrtime(true) - $start) / 1_000_000;
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $ok = $raw !== false && $status === 200 && json_decode((string)$raw, true) !== null;
    if ($i < 5) continue;                 // прогрев
    if (!$ok) { $errors++; continue; }    // ошибки считаем отдельно
    $times[] = $ms;
}
$raw30 = $times;
sort($times, SORT_NUMERIC);
$n = count($times);
if ($n === 0) { fwrite(STDERR, "All requests failed\n"); exit(1); }
$p95 = $times[(int)ceil(0.95 * $n) - 1];
$median = $n % 2 ? $times[intdiv($n, 2)] : ($times[$n / 2 - 1] + $times[$n / 2]) / 2;

@mkdir(__DIR__ . '/../../results', 0777, true);
file_put_contents(__DIR__ . "/../../results/bench_$label.json", json_encode([
    'label' => $label, 'commit' => trim((string)shell_exec('git rev-parse HEAD 2>/dev/null')),
    'php' => PHP_VERSION, 'url' => $url, 'measured' => $n, 'errors' => $errors,
    'p50_ms' => round($median, 2), 'p95_ms' => round($p95, 2), 'durations_ms' => array_map(fn($x) => round($x, 3), $raw30),
], JSON_PRETTY_PRINT));
printf("[%s] n=%d errors=%d P50 %.2f ms; P95 %.2f ms\n", $label, $n, $errors, $median, $p95);
