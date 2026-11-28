<?php
/**
 * API đánh dấu hoàn thành bài học, cộng XP chống trùng lặp, cập nhật Streak, Nhiệm vụ & Thành tích.
 */
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/../../core/xp_engine.php';

$user = require_login(true);
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
require_csrf(true);

$baiId = (int) ($body['bai_hoc_id'] ?? 0);
$pdo = get_db();
$uid = (int) $user['id'];

$stmt = $pdo->prepare('SELECT id, chuong_id, tieu_de, xp_thuong FROM bai_hoc WHERE id = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$baiId]);
$lesson = $stmt->fetch();

if (!$lesson) {
    json_response(['ok' => false, 'message' => 'Bài học không tồn tại.'], 404);
}

$pdo->beginTransaction();
try {
    $pdo->prepare('
        INSERT INTO tien_do_hoc (nguoi_dung_id, chuong_id, bai_hoc_id, da_hoan_thanh, hoan_thanh_luc, lan_cuoi_truy_cap)
        VALUES (?, ?, ?, 1, NOW(), NOW())
        ON DUPLICATE KEY UPDATE da_hoan_thanh = 1, hoan_thanh_luc = COALESCE(hoan_thanh_luc, NOW()), lan_cuoi_truy_cap = NOW()
    ')->execute([$uid, (int) $lesson['chuong_id'], $baiId]);

    $xpAdded = cong_xp_an_toan(
        $pdo,
        $uid,
        'bai_hoc',
        $baiId,
        'LESSON_' . $baiId,
        (int) $lesson['xp_thuong'],
        'Hoàn thành bài học: ' . $lesson['tieu_de']
    );

    if ($xpAdded > 0) {
        cap_nhat_nhiem_vu($pdo, $uid, 'hoc_bai', 1);
    }
    cap_nhat_streak($pdo, $uid);
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    json_response(['ok' => false, 'message' => 'Lỗi lưu tiến trình: ' . $e->getMessage()], 500);
}

kiem_tra_thanh_tich($pdo, $uid);

$msg = $xpAdded > 0
    ? "Chúc mừng! Bạn đã hoàn thành bài học và nhận +{$xpAdded} XP."
    : 'Bài học này đã được ghi nhận hoàn thành trước đó (XP không cộng lặp).';

json_response(['ok' => true, 'xp_added' => $xpAdded, 'message' => $msg]);
