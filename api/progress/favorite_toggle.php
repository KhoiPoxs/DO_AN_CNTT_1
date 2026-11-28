<?php
require_once __DIR__ . '/../../core/permission.php';

$user = require_login(true);
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
require_csrf(true);

$baiId = (int) ($body['bai_hoc_id'] ?? 0);
$pdo = get_db();
$uid = (int) $user['id'];

$stmt = $pdo->prepare('SELECT id, chuong_id FROM bai_hoc WHERE id = ? LIMIT 1');
$stmt->execute([$baiId]);
$lesson = $stmt->fetch();
if (!$lesson) {
    json_response(['ok' => false, 'message' => 'Bài học không tồn tại.'], 404);
}

$cur = $pdo->prepare('SELECT yeu_thich FROM tien_do_hoc WHERE nguoi_dung_id = ? AND bai_hoc_id = ?');
$cur->execute([$uid, $baiId]);
$val = $cur->fetchColumn();
$nextVal = ($val !== false && (int) $val === 1) ? 0 : 1;

$pdo->prepare('
    INSERT INTO tien_do_hoc (nguoi_dung_id, chuong_id, bai_hoc_id, yeu_thich, lan_cuoi_truy_cap)
    VALUES (?, ?, ?, ?, NOW())
    ON DUPLICATE KEY UPDATE yeu_thich = ?
')->execute([$uid, (int) $lesson['chuong_id'], $baiId, $nextVal, $nextVal]);

json_response(['ok' => true, 'yeu_thich' => $nextVal === 1]);
