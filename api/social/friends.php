<?php
/**
 * API Kết bạn: Tìm người dùng, gửi lời mời, chấp nhận, từ chối / hủy kết bạn.
 */
require_once __DIR__ . '/../../core/permission.php';

$user = require_login(true);
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
require_csrf(true);

$pdo = get_db();
$uid = (int) $user['id'];
$action = $body['action'] ?? '';
$targetId = (int) ($body['target_id'] ?? 0);

if ($targetId <= 0 || $targetId === $uid) {
    json_response(['ok' => false, 'message' => 'Người dùng mục tiêu không hợp lệ.'], 400);
}

if ($action === 'send') {
    $chk = $pdo->prepare('SELECT id FROM ket_ban WHERE (nguoi_gui_id = ? AND nguoi_nhan_id = ?) OR (nguoi_gui_id = ? AND nguoi_nhan_id = ?)');
    $chk->execute([$uid, $targetId, $targetId, $uid]);
    if ($chk->fetch()) {
        json_response(['ok' => false, 'message' => 'Đã tồn tại lời mời hoặc quan hệ kết bạn.'], 400);
    }
    $pdo->prepare('INSERT INTO ket_ban (nguoi_gui_id, nguoi_nhan_id, trang_thai) VALUES (?, ?, "cho_duyet")')
        ->execute([$uid, $targetId]);
    tao_thong_bao($pdo, $targetId, 'ket_ban', 'Lời mời kết bạn mới', $user['ho_ten'] . ' muốn kết bạn học tập cùng bạn.', 'pages/thanh_tich/index.php');
    json_response(['ok' => true, 'message' => 'Đã gửi lời mời kết bạn!']);
}

if ($action === 'accept') {
    $pdo->prepare('UPDATE ket_ban SET trang_thai = "da_ket_ban", phan_hoi_luc = NOW() WHERE nguoi_gui_id = ? AND nguoi_nhan_id = ?')
        ->execute([$targetId, $uid]);
    tao_thong_bao($pdo, $targetId, 'ket_ban', 'Đã chấp nhận kết bạn', $user['ho_ten'] . ' đã chấp nhận lời mời kết bạn của bạn.', 'pages/thanh_tich/index.php');
    json_response(['ok' => true, 'message' => 'Đã trở thành bạn bè!']);
}

if ($action === 'remove') {
    $pdo->prepare('DELETE FROM ket_ban WHERE (nguoi_gui_id = ? AND nguoi_nhan_id = ?) OR (nguoi_gui_id = ? AND nguoi_nhan_id = ?)')
        ->execute([$uid, $targetId, $targetId, $uid]);
    json_response(['ok' => true, 'message' => 'Đã xóa lời mời / hủy kết bạn.']);
}

json_response(['ok' => false, 'message' => 'Hành động không hợp lệ.'], 400);
