<?php
require_once __DIR__ . '/../../core/permission.php';

$user = require_login(true);
$pdo = get_db();
$roomId = (int) ($_GET['room_id'] ?? 0);

$stmt = $pdo->prepare('SELECT *, UNIX_TIMESTAMP(ket_thuc_luc) AS end_ts, UNIX_TIMESTAMP(NOW()) AS now_ts FROM phong_thi WHERE id = ? LIMIT 1');
$stmt->execute([$roomId]);
$room = $stmt->fetch();

if (!$room) {
    json_response(['ok' => false, 'message' => 'Phòng không tồn tại.'], 404);
}

$secondsLeft = null;
if ($room['trang_thai'] === 'dang_thi' && $room['end_ts']) {
    $secondsLeft = max(0, (int) $room['end_ts'] - (int) $room['now_ts']);
    if ($secondsLeft === 0) {
        $pdo->prepare('UPDATE phong_thi SET trang_thai = "ket_thuc" WHERE id = ? AND trang_thai = "dang_thi"')->execute([$roomId]);
        $room['trang_thai'] = 'ket_thuc';
    }
}

$pStmt = $pdo->prepare('
    SELECT tv.*, nd.ho_ten, nd.anh_dai_dien, nd.cap_do
    FROM thanh_vien_phong tv
    INNER JOIN nguoi_dung nd ON nd.id = tv.nguoi_dung_id
    WHERE tv.phong_thi_id = ?
    ORDER BY tv.diem_so DESC, tv.thoi_gian_hoan_thanh_giay ASC, tv.tham_gia_luc ASC
');
$pStmt->execute([$roomId]);
$players = $pStmt->fetchAll();

// Cập nhật thứ hạng nếu phòng đã kết thúc hoặc tất cả đã nộp
$allSubmitted = count($players) > 0;
foreach ($players as $p) {
    if (!(int) $p['da_nop_bai']) $allSubmitted = false;
}
if (($room['trang_thai'] === 'ket_thuc' || ($room['trang_thai'] === 'dang_thi' && $allSubmitted))) {
    if ($allSubmitted && $room['trang_thai'] === 'dang_thi') {
        $pdo->prepare('UPDATE phong_thi SET trang_thai = "ket_thuc" WHERE id = ?')->execute([$roomId]);
        $room['trang_thai'] = 'ket_thuc';
    }
    $updRank = $pdo->prepare('UPDATE thanh_vien_phong SET thu_hang = ? WHERE id = ?');
    foreach ($players as $idx => &$p) {
        $p['thu_hang'] = $idx + 1;
        $updRank->execute([$idx + 1, (int) $p['id']]);
    }
    unset($p);
}

json_response([
    'ok' => true,
    'room' => [
        'id' => (int) $room['id'],
        'trang_thai' => $room['trang_thai'],
        'seconds_left' => $secondsLeft,
    ],
    'players' => $players,
]);
