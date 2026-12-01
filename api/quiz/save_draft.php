<?php
/**
 * API tự động lưu hoặc xóa bản nháp các lựa chọn khi làm bài trắc nghiệm (đồng bộ đa thiết bị).
 */
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/_draft_helper.php';

$user = require_login(true);
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
require_csrf(true);

$pdo = get_db();
$uid = (int) $user['id'];
$action = (string) ($body['action'] ?? 'save');

if ($action === 'delete') {
    aq_ensure_quiz_draft_table($pdo);
    $draftId = (int) ($body['draft_id'] ?? 0);
    $draftKey = trim((string) ($body['draft_key'] ?? ''));
    if ($draftId > 0) {
        $pdo->prepare('DELETE FROM bai_lam_nhap WHERE id = ? AND nguoi_dung_id = ?')->execute([$draftId, $uid]);
    } elseif ($draftKey !== '') {
        aq_xoa_nhap_bai_lam($pdo, $uid, $draftKey);
    }
    json_response(['ok' => true, 'message' => 'Đã xóa bản nháp bài làm.']);
}

$token = (string) ($body['attempt_token'] ?? '');
$attempt = $_SESSION['quiz_attempts'][$token] ?? null;

if (!$attempt || (int) $attempt['user_id'] !== $uid || !empty($attempt['submitted'])) {
    json_response(['ok' => false, 'message' => 'Phiên làm bài không hợp lệ hoặc đã nộp.'], 400);
}

$qIds = array_map('intval', (array) ($attempt['question_ids'] ?? []));
$rawAnswers = is_array($body['answers'] ?? null) ? $body['answers'] : [];
$cleanAnswers = aq_chuan_hoa_lua_chon($rawAnswers, $qIds);

aq_luu_nhap_bai_lam(
    $pdo,
    $uid,
    (string) $attempt['draft_key'],
    $attempt['de_thi_id'] ? (int) $attempt['de_thi_id'] : null,
    $attempt['chuong_id'] ? (int) $attempt['chuong_id'] : null,
    (string) $attempt['che_do'],
    (string) ($attempt['title'] ?? 'Bài trắc nghiệm'),
    $qIds,
    $cleanAnswers,
    (int) ($attempt['time_minutes'] ?? 15),
    (int) $attempt['started_at'],
    $attempt['deadline'] ? (int) $attempt['deadline'] : null
);

json_response([
    'ok' => true,
    'answered_count' => count($cleanAnswers),
    'saved_at' => date('H:i:s'),
]);
