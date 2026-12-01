<?php
/**
 * API tự động lưu các lựa chọn đang làm trong phòng thi đấu nhiều người (đồng bộ đa thiết bị).
 */
require_once __DIR__ . '/../../core/permission.php';

$user = require_login(true);
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
require_csrf(true);

$pdo = get_db();
$uid = (int) $user['id'];
$roomId = (int) ($body['room_id'] ?? 0);

$rStmt = $pdo->prepare('SELECT id, de_thi_id, trang_thai FROM phong_thi WHERE id = ? LIMIT 1');
$rStmt->execute([$roomId]);
$room = $rStmt->fetch();

if (!$room || $room['trang_thai'] !== 'dang_thi') {
    json_response(['ok' => false, 'message' => 'Phòng thi không ở trạng thái đang làm bài.'], 400);
}

$mStmt = $pdo->prepare('SELECT id, da_nop_bai FROM thanh_vien_phong WHERE phong_thi_id = ? AND nguoi_dung_id = ? LIMIT 1');
$mStmt->execute([$roomId, $uid]);
$member = $mStmt->fetch();

if (!$member || (int) $member['da_nop_bai'] === 1) {
    json_response(['ok' => false, 'message' => 'Bạn không thể lưu nháp cho phòng thi này.'], 403);
}

$qStmt = $pdo->prepare('SELECT cau_hoi_id FROM de_thi_cau_hoi WHERE de_thi_id = ?');
$qStmt->execute([(int) $room['de_thi_id']]);
$validSet = array_flip(array_map('intval', $qStmt->fetchAll(PDO::FETCH_COLUMN)));

$rawAnswers = is_array($body['answers'] ?? null) ? $body['answers'] : [];
$clean = [];
foreach ($rawAnswers as $qidRaw => $vals) {
    $qid = (int) $qidRaw;
    if (!isset($validSet[$qid])) {
        continue;
    }
    $arr = is_array($vals) ? array_map('intval', $vals) : [(int) $vals];
    $arr = array_values(array_unique(array_filter($arr, static fn($v) => $v > 0)));
    if ($arr !== []) {
        $clean[$qid] = $arr;
    }
}

$pdo->prepare('UPDATE thanh_vien_phong SET chi_tiet_tra_loi_json = ? WHERE id = ? AND da_nop_bai = 0')
    ->execute([json_encode($clean, JSON_UNESCAPED_UNICODE), (int) $member['id']]);

json_response([
    'ok' => true,
    'answered_count' => count($clean),
    'saved_at' => date('H:i:s'),
]);
