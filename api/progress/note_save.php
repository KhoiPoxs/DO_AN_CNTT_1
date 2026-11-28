<?php
require_once __DIR__ . '/../../core/permission.php';

$user = require_login(true);
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
require_csrf(true);

$baiId = (int) ($body['bai_hoc_id'] ?? 0);
$note = trim((string) ($body['ghi_chu'] ?? ''));
$pdo = get_db();
$uid = (int) $user['id'];

$stmt = $pdo->prepare('SELECT chuong_id FROM bai_hoc WHERE id = ? LIMIT 1');
$stmt->execute([$baiId]);
$chuongId = $stmt->fetchColumn();
if (!$chuongId) {
    json_response(['ok' => false, 'message' => 'Bài học không tồn tại.'], 404);
}

$pdo->prepare('
    INSERT INTO tien_do_hoc (nguoi_dung_id, chuong_id, bai_hoc_id, ghi_chu_ca_nhan, lan_cuoi_truy_cap)
    VALUES (?, ?, ?, ?, NOW())
    ON DUPLICATE KEY UPDATE ghi_chu_ca_nhan = ?
')->execute([$uid, (int) $chuongId, $baiId, $note, $note]);

json_response(['ok' => true]);
