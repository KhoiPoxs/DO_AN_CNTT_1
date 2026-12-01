<?php
require_once __DIR__ . '/../../core/permission.php';

$user = require_login();
require_csrf();

$pdo = get_db();
$uid = (int) $user['id'];
$maPhong = strtoupper(trim((string) ($_POST['ma_phong'] ?? '')));

$stmt = $pdo->prepare('SELECT * FROM phong_thi WHERE ma_phong = ? LIMIT 1');
$stmt->execute([$maPhong]);
$room = $stmt->fetch();

if (!$room) {
    set_flash('error', "Mã phòng $maPhong không tồn tại.");
    redirect('pages/phong_thi/index.php');
}

$roomId = (int) $room['id'];
$already = $pdo->prepare('SELECT id FROM thanh_vien_phong WHERE phong_thi_id = ? AND nguoi_dung_id = ?');
$already->execute([$roomId, $uid]);

if (!$already->fetch()) {
    if ($room['trang_thai'] === 'da_dong') {
        set_flash('error', 'Phòng thi đấu này đã bị chủ phòng đóng.');
        redirect('pages/phong_thi/index.php');
    }
    if ($room['trang_thai'] !== 'cho') {
        set_flash('error', 'Phòng thi đấu đã bắt đầu hoặc đã kết thúc — không thể tham gia muộn.');
        redirect('pages/phong_thi/index.php');
    }

    $cnt = (int) $pdo->query("SELECT COUNT(*) FROM thanh_vien_phong WHERE phong_thi_id = $roomId")->fetchColumn();
    if ($cnt >= (int) $room['so_nguoi_toi_da']) {
        set_flash('error', 'Phòng thi đã đạt số lượng người chơi tối đa.');
        redirect('pages/phong_thi/index.php');
    }

    $pdo->prepare('INSERT INTO thanh_vien_phong (phong_thi_id, nguoi_dung_id, trang_thai_nguoi_choi) VALUES (?, ?, "san_sang")')
        ->execute([$roomId, $uid]);
}

redirect('pages/phong_thi/phong.php?ma=' . urlencode($maPhong));
