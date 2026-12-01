<?php
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/_helper.php';

$user = require_login(true);
$pdo = get_db();
$uid = (int) $user['id'];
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

$players = aq_room_lay_va_cap_nhat_hang($pdo, $roomId, false);

// Kiểm tra người dùng hiện tại còn là thành viên phòng không (tránh bị đuổi mà vẫn ngồi trong phòng)
$isMember = false;
$allSubmitted = count($players) > 0;
foreach ($players as $p) {
    if ((int) $p['nguoi_dung_id'] === $uid) {
        $isMember = true;
    }
    if (!(int) $p['da_nop_bai']) {
        $allSubmitted = false;
    }
}

if (!$isMember) {
    json_response([
        'ok' => true,
        'kicked' => true,
        'room' => [
            'id' => (int) $room['id'],
            'trang_thai' => $room['trang_thai'],
            'seconds_left' => $secondsLeft,
        ],
        'players' => [],
    ]);
}

if ($room['trang_thai'] === 'dang_thi' && $allSubmitted) {
    $pdo->prepare('UPDATE phong_thi SET trang_thai = "ket_thuc", ket_thuc_luc = NOW() WHERE id = ?')->execute([$roomId]);
    $room['trang_thai'] = 'ket_thuc';
    $players = aq_room_lay_va_cap_nhat_hang($pdo, $roomId, true);
} elseif ($room['trang_thai'] === 'ket_thuc') {
    $players = aq_room_lay_va_cap_nhat_hang($pdo, $roomId, true);
}

json_response([
    'ok' => true,
    'kicked' => false,
    'room' => [
        'id' => (int) $room['id'],
        'chu_phong_id' => (int) $room['chu_phong_id'],
        'trang_thai' => $room['trang_thai'],
        'seconds_left' => $secondsLeft,
    ],
    'players' => $players,
]);
