<?php
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/../../core/ai_client.php';

$user = require_login(true);
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
require_csrf(true);

$code = trim((string) ($body['ma_nguon'] ?? ''));
if ($code === '') {
    json_response(['ok' => false, 'message' => 'Chưa có mã nguồn để phân tích.'], 400);
}

$sys = 'Bạn là chuyên gia thuật toán C++/Python/Java. Hãy phân tích lỗi logic (nếu có), độ phức tạp thời gian/bộ nhớ và gợi ý tối ưu bằng tiếng Việt.';
$ai = goi_gemini_api($sys, [['role' => 'user', 'parts' => [['text' => $code]]]], 0.3, 1500);
if (!$ai['ok']) {
    json_response(['ok' => false, 'message' => $ai['message']], 400);
}
json_response(['ok' => true, 'analysis' => $ai['text']]);
