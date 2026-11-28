<?php
require_once __DIR__ . '/../../core/permission.php';

$user = require_login(true);
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
require_csrf(true);

$pdo = get_db();
$uid = (int) $user['id'];
$roomId = (int) ($body['room_id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM phong_thi WHERE id = ? LIMIT 1');
$stmt->execute([$roomId]);
$room = $stmt->fetch();

if (!$room || (int) $room['chu_phong_id'] !== $uid) {
    json_response(['ok' => false, 'message' => 'Chỉ chủ phòng mới có quyền bắt đầu trận đấu.'], 403);
}
if ($room['trang_thai'] !== 'cho') {
    json_response(['ok' => false, 'message' => 'Phòng đã bắt đầu hoặc kết thúc.'], 400);
}

$mins = (int) $room['thoi_gian_phut'];
$pdo->prepare("UPDATE phong_thi SET trang_thai = 'dang_thi', bat_dau_luc = NOW(), ket_thuc_luc = DATE_ADD(NOW(), INTERVAL $mins MINUTE) WHERE id = ?")
    ->execute([$roomId]);
$pdo->prepare('UPDATE thanh_vien_phong SET trang_thai_nguoi_choi = "dang_lam" WHERE phong_thi_id = ?')->execute([$roomId]);

json_response(['ok' => true]);
