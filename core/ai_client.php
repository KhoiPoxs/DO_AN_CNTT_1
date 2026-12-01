<?php
/**
 * Giao tiếp Google Gemini API thực tế phía máy chủ.
 * Không giả lập câu trả lời khi thiếu API Key; luôn báo rõ trạng thái cấu hình.
 */

require_once __DIR__ . '/../config/ai.php';
require_once __DIR__ . '/functions.php';

/** Kiểm tra Gemini API Key và tên model đã được cấu hình hợp lệ hay chưa. */
function gemini_san_sang(): bool
{
    return GEMINI_API_KEY !== '' && GEMINI_API_KEY !== 'YOUR_GEMINI_API_KEY' && GEMINI_MODEL !== '';
}

/** Kiểm tra số lượt hỏi AI trong ngày của học viên so với giới hạn cấu hình hệ thống. */
function kiem_tra_gioi_han_ai(PDO $pdo, int $userId): array
{
    $limit = (int) get_cau_hinh($pdo, 'gioi_han_ai_ngay', (string) GEMINI_DAILY_LIMIT_DEFAULT);
    $stmt = $pdo->prepare('
        SELECT COUNT(*) FROM lich_su_ai
        WHERE nguoi_dung_id = ? AND vai_tro_tin_nhan = "user" AND DATE(created_at) = CURDATE()
    ');
    $stmt->execute([$userId]);
    $used = (int) $stmt->fetchColumn();
    return [
        'allowed' => $used < $limit,
        'used' => $used,
        'limit' => $limit,
    ];
}

/** Gửi yêu cầu POST tới Google Gemini API (kèm system instruction và lịch sử hội thoại) và trả về nội dung phản hồi. */
function goi_gemini_api(string $systemInstruction, array $contents, float $temperature = 0.4, int $maxTokens = 2048): array
{
    if (!gemini_san_sang()) {
        return [
            'ok' => false,
            'configured' => false,
            'message' => 'Chưa cấu hình GEMINI_API_KEY hoặc GEMINI_MODEL trong config/env.local.php (hoặc config/ai.php). Vui lòng liên hệ quản trị viên để điền API Key thực tế.',
        ];
    }

    if (!function_exists('curl_init')) {
        return [
            'ok' => false,
            'configured' => true,
            'message' => 'Tiện ích PHP cURL chưa được bật trên máy chủ.',
        ];
    }

    $url = GEMINI_API_ENDPOINT . rawurlencode(GEMINI_MODEL) . ':generateContent?key=' . urlencode(GEMINI_API_KEY);

    $payload = [
        'systemInstruction' => [
            'parts' => [['text' => $systemInstruction]],
        ],
        'contents' => $contents,
        'generationConfig' => [
            'temperature' => $temperature,
            'maxOutputTokens' => $maxTokens,
        ],
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);

    $responseBody = curl_exec($ch);
    $curlErr = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($responseBody === false || $curlErr !== '') {
        return [
            'ok' => false,
            'configured' => true,
            'message' => 'Không thể kết nối tới Google Gemini API: ' . ($curlErr ?: 'Lỗi mạng'),
        ];
    }

    $decoded = json_decode($responseBody, true);
    if ($httpCode < 200 || $httpCode >= 300) {
        $apiMsg = $decoded['error']['message'] ?? ("HTTP $httpCode");
        return [
            'ok' => false,
            'configured' => true,
            'message' => 'Gemini API trả về lỗi: ' . $apiMsg,
        ];
    }

    $parts = $decoded['candidates'][0]['content']['parts'] ?? [];
    $textOut = '';
    foreach ($parts as $p) {
        if (isset($p['text'])) {
            $textOut .= $p['text'];
        }
    }

    if (trim($textOut) === '') {
        return [
            'ok' => false,
            'configured' => true,
            'message' => 'Gemini không trả về nội dung phản hồi hợp lệ.',
        ];
    }

    return [
        'ok' => true,
        'configured' => true,
        'text' => trim($textOut),
        'model' => GEMINI_MODEL,
    ];
}
