<?php
/**
 * Sandbox Code Runner Adapter cho ALGO CODING ARENA.
 * Gửi mã nguồn + stdin tới API Sandbox tách biệt (Piston hoặc Judge0),
 * KHÔNG bao giờ chạy mã người dùng trực tiếp bằng PHP/shell trên server web.
 */

require_once __DIR__ . '/../config/runner.php';

/** Kiểm tra đã cấu hình đường dẫn Sandbox Runner API (Piston/Judge0) hay chưa. */
function runner_san_sang(): bool
{
    return RUNNER_API_URL !== '';
}

/** Điều phối chạy mã nguồn và đầu vào stdin qua Sandbox Runner được cấu hình (Judge0 hoặc Piston). */
function chay_code_qua_sandbox(string $ngonNgu, string $maNguon, string $stdin, int $timeLimitMs = 2000): array
{
    if (!runner_san_sang()) {
        return [
            'ok' => false,
            'configured' => false,
            'status' => 'chua_cau_hinh_runner',
            'stdout' => '',
            'stderr' => 'Chưa cấu hình RUNNER_API_URL (Judge0/Piston Sandbox) trong config/env.local.php.',
            'time_ms' => 0,
        ];
    }

    if (!function_exists('curl_init')) {
        return [
            'ok' => false,
            'configured' => true,
            'status' => 'loi_bien_dich',
            'stdout' => '',
            'stderr' => 'PHP cURL chưa được bật.',
            'time_ms' => 0,
        ];
    }

    if (RUNNER_PROVIDER === 'judge0') {
        return chay_qua_judge0($ngonNgu, $maNguon, $stdin, $timeLimitMs);
    }

    return chay_qua_piston($ngonNgu, $maNguon, $stdin, $timeLimitMs);
}

/** Gửi mã nguồn C++/Python/Java tới API Piston để biên dịch, thực thi và thu kết quả stdout/stderr. */
function chay_qua_piston(string $ngonNgu, string $maNguon, string $stdin, int $timeLimitMs): array
{
    $langMap = [
        'cpp' => ['language' => 'c++', 'version' => '10.2.0', 'file' => 'main.cpp'],
        'python' => ['language' => 'python', 'version' => '3.10.0', 'file' => 'main.py'],
        'java' => ['language' => 'java', 'version' => '15.0.2', 'file' => 'Main.java'],
    ];
    $cfg = $langMap[$ngonNgu] ?? $langMap['cpp'];

    $payload = [
        'language' => $cfg['language'],
        'version' => $cfg['version'],
        'files' => [['name' => $cfg['file'], 'content' => $maNguon]],
        'stdin' => $stdin,
        'run_timeout' => max(1000, min(5000, $timeLimitMs)),
    ];

    $headers = ['Content-Type: application/json'];
    if (RUNNER_API_KEY !== '') {
        $headers[] = 'Authorization: Bearer ' . RUNNER_API_KEY;
    }

    $t0 = microtime(true);
    $ch = curl_init(RUNNER_API_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT => 15,
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $elapsed = (int) round((microtime(true) - $t0) * 1000);

    if ($raw === false || $err !== '' || $code >= 400) {
        return [
            'ok' => false,
            'configured' => true,
            'status' => 'loi_bien_dich',
            'stdout' => '',
            'stderr' => 'Lỗi gọi Sandbox Runner: ' . ($err ?: "HTTP $code"),
            'time_ms' => $elapsed,
        ];
    }

    $data = json_decode($raw, true) ?: [];
    if (!empty($data['compile']) && ((int) ($data['compile']['code'] ?? 0)) !== 0) {
        return [
            'ok' => false,
            'configured' => true,
            'status' => 'loi_bien_dich',
            'stdout' => '',
            'stderr' => (string) ($data['compile']['stderr'] ?: $data['compile']['output'] ?: 'Lỗi biên dịch'),
            'time_ms' => $elapsed,
        ];
    }

    $run = $data['run'] ?? [];
    $signal = (string) ($run['signal'] ?? '');
    if ($signal === 'SIGKILL') {
        return [
            'ok' => false,
            'configured' => true,
            'status' => 'loi_thoi_gian',
            'stdout' => (string) ($run['stdout'] ?? ''),
            'stderr' => 'Vượt quá giới hạn thời gian thực thi (TLE).',
            'time_ms' => $elapsed,
        ];
    }

    return [
        'ok' => ((int) ($run['code'] ?? 0)) === 0,
        'configured' => true,
        'status' => ((int) ($run['code'] ?? 0)) === 0 ? 'chay_xong' : 'loi_bien_dich',
        'stdout' => (string) ($run['stdout'] ?? ''),
        'stderr' => (string) ($run['stderr'] ?? ''),
        'time_ms' => $elapsed,
    ];
}

/** Gửi mã nguồn C++/Python/Java tới API Judge0 (chế độ wait=true) và ánh xạ trạng thái biên dịch/chạy. */
function chay_qua_judge0(string $ngonNgu, string $maNguon, string $stdin, int $timeLimitMs): array
{
    $langIds = ['cpp' => 54, 'python' => 71, 'java' => 62];
    $url = rtrim(RUNNER_API_URL, '/') . '/submissions?base64_encoded=false&wait=true';

    $payload = [
        'language_id' => $langIds[$ngonNgu] ?? 54,
        'source_code' => $maNguon,
        'stdin' => $stdin,
        'cpu_time_limit' => round($timeLimitMs / 1000, 2),
    ];

    $headers = ['Content-Type: application/json'];
    if (RUNNER_API_KEY !== '') {
        $headers[] = 'X-RapidAPI-Key: ' . RUNNER_API_KEY;
        $headers[] = 'X-Auth-Token: ' . RUNNER_API_KEY;
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT => 20,
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false || $err !== '' || $code >= 400) {
        return [
            'ok' => false,
            'configured' => true,
            'status' => 'loi_bien_dich',
            'stdout' => '',
            'stderr' => 'Lỗi gọi Judge0 API: ' . ($err ?: "HTTP $code"),
            'time_ms' => 0,
        ];
    }

    $data = json_decode($raw, true) ?: [];
    $statusId = (int) ($data['status']['id'] ?? 0);
    $timeMs = (int) round(((float) ($data['time'] ?? 0)) * 1000);

    if ($statusId === 6) {
        return ['ok' => false, 'configured' => true, 'status' => 'loi_bien_dich', 'stdout' => '', 'stderr' => (string) ($data['compile_output'] ?? 'Lỗi biên dịch'), 'time_ms' => $timeMs];
    }
    if ($statusId === 5) {
        return ['ok' => false, 'configured' => true, 'status' => 'loi_thoi_gian', 'stdout' => '', 'stderr' => 'Time Limit Exceeded', 'time_ms' => $timeMs];
    }

    return [
        'ok' => $statusId === 3,
        'configured' => true,
        'status' => $statusId === 3 ? 'chay_xong' : 'loi_bien_dich',
        'stdout' => (string) ($data['stdout'] ?? ''),
        'stderr' => (string) ($data['stderr'] ?? $data['message'] ?? ''),
        'time_ms' => $timeMs,
    ];
}

/** Chuẩn hóa kết quả stdout (cắt khoảng trắng thừa cuối dòng và đầu/cuối chuỗi) để so sánh Test Case chính xác. */
function chuan_hoa_output(string $out): string
{
    $lines = preg_split('/\R/', trim($out)) ?: [];
    $lines = array_map(static fn($l) => rtrim($l), $lines);
    return implode("\n", $lines);
}
