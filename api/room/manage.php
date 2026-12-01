<?php
/**
 * API Quản lý phòng thi dành cho Chủ phòng:
 * - GET  action=search_users : Tìm người dùng / bạn bè để thêm vào phòng
 * - POST action=add_member   : Thêm người chơi trực tiếp vào phòng (khi đang chờ)
 * - POST action=kick_member  : Đuổi người chơi khỏi phòng
 * - POST action=close_room   : Đóng phòng thi đấu
 */
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/_helper.php';

$user = require_login(true);
$pdo = get_db();
$uid = (int) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = (string) ($_GET['action'] ?? '');
    $roomId = (int) ($_GET['room_id'] ?? 0);

    $stmt = $pdo->prepare('SELECT * FROM phong_thi WHERE id = ? LIMIT 1');
    $stmt->execute([$roomId]);
    $room = $stmt->fetch();
    if (!$room || (int) $room['chu_phong_id'] !== $uid) {
        json_response(['ok' => false, 'message' => 'Chỉ chủ phòng mới có quyền thực hiện thao tác này.'], 403);
    }

    if ($action === 'search_users') {
        $q = trim((string) ($_GET['q'] ?? ''));
        $params = [$roomId, $uid, $uid, $uid];
        $whereQ = '';
        if ($q !== '') {
            $like = '%' . $q . '%';
            $whereQ = ' AND (nd.ten_tai_khoan LIKE ? OR nd.ho_ten LIKE ? OR nd.email LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "
            SELECT nd.id, nd.ten_tai_khoan, nd.ho_ten, nd.anh_dai_dien, nd.cap_do,
                   EXISTS(SELECT 1 FROM thanh_vien_phong tv WHERE tv.phong_thi_id = ? AND tv.nguoi_dung_id = nd.id) AS in_room,
                   EXISTS(
                       SELECT 1 FROM ket_ban kb
                       WHERE kb.trang_thai = 'da_ket_ban'
                         AND ((kb.nguoi_gui_id = ? AND kb.nguoi_nhan_id = nd.id) OR (kb.nguoi_nhan_id = ? AND kb.nguoi_gui_id = nd.id))
                   ) AS is_friend
            FROM nguoi_dung nd
            WHERE nd.trang_thai = 'hoat_dong' AND nd.id != ? $whereQ
            ORDER BY is_friend DESC, in_room ASC, nd.tong_xp DESC
            LIMIT 12
        ";
        $uStmt = $pdo->prepare($sql);
        $uStmt->execute($params);
        $rows = $uStmt->fetchAll();
        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['cap_do'] = (int) $r['cap_do'];
            $r['in_room'] = (bool) $r['in_room'];
            $r['is_friend'] = (bool) $r['is_friend'];
        }
        unset($r);
        json_response(['ok' => true, 'users' => $rows]);
    }

    json_response(['ok' => false, 'message' => 'Hành động không hợp lệ.'], 400);
}

$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
require_csrf(true);

$action = (string) ($body['action'] ?? '');
$roomId = (int) ($body['room_id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM phong_thi WHERE id = ? LIMIT 1');
$stmt->execute([$roomId]);
$room = $stmt->fetch();

if (!$room || (int) $room['chu_phong_id'] !== $uid) {
    json_response(['ok' => false, 'message' => 'Chỉ chủ phòng mới có quyền quản lý phòng thi đấu này.'], 403);
}

if ($action === 'add_member') {
    if ($room['trang_thai'] !== 'cho') {
        json_response(['ok' => false, 'message' => 'Chỉ có thể thêm người chơi khi phòng đang ở trạng thái chờ.'], 400);
    }
    $targetId = (int) ($body['target_user_id'] ?? 0);
    if ($targetId <= 0 || $targetId === $uid) {
        json_response(['ok' => false, 'message' => 'Người dùng được chọn không hợp lệ.'], 400);
    }

    $uStmt = $pdo->prepare("SELECT id, ho_ten FROM nguoi_dung WHERE id = ? AND trang_thai = 'hoat_dong' LIMIT 1");
    $uStmt->execute([$targetId]);
    $targetUser = $uStmt->fetch();
    if (!$targetUser) {
        json_response(['ok' => false, 'message' => 'Không tìm thấy tài khoản người dùng đang hoạt động.'], 404);
    }

    $chk = $pdo->prepare('SELECT id FROM thanh_vien_phong WHERE phong_thi_id = ? AND nguoi_dung_id = ? LIMIT 1');
    $chk->execute([$roomId, $targetId]);
    if ($chk->fetch()) {
        json_response(['ok' => false, 'message' => $targetUser['ho_ten'] . ' đã ở trong phòng.'], 400);
    }

    $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM thanh_vien_phong WHERE phong_thi_id = ?');
    $cntStmt->execute([$roomId]);
    if ((int) $cntStmt->fetchColumn() >= (int) $room['so_nguoi_toi_da']) {
        json_response(['ok' => false, 'message' => 'Phòng thi đã đạt số lượng người chơi tối đa.'], 400);
    }

    $pdo->prepare('INSERT INTO thanh_vien_phong (phong_thi_id, nguoi_dung_id, trang_thai_nguoi_choi) VALUES (?, ?, "san_sang")')
        ->execute([$roomId, $targetId]);

    tao_thong_bao(
        $pdo,
        $targetId,
        'thi_dau',
        'Bạn được thêm vào phòng thi đấu ' . $room['ma_phong'],
        $user['ho_ten'] . ' đã thêm bạn vào phòng "' . $room['ten_phong'] . '". Nhấn để vào phòng ngay!',
        'pages/phong_thi/phong.php?ma=' . urlencode($room['ma_phong'])
    );

    $players = aq_room_lay_va_cap_nhat_hang($pdo, $roomId, false);
    json_response(['ok' => true, 'message' => 'Đã thêm ' . $targetUser['ho_ten'] . ' vào phòng.', 'players' => $players]);
}

if ($action === 'kick_member') {
    if (!in_array($room['trang_thai'], ['cho', 'dang_thi'], true)) {
        json_response(['ok' => false, 'message' => 'Không thể đuổi người chơi sau khi trận đấu đã kết thúc hoặc đóng.'], 400);
    }
    $targetId = (int) ($body['target_user_id'] ?? 0);
    if ($targetId <= 0 || $targetId === $uid) {
        json_response(['ok' => false, 'message' => 'Không thể đuổi chính chủ phòng.'], 400);
    }

    $del = $pdo->prepare('DELETE FROM thanh_vien_phong WHERE phong_thi_id = ? AND nguoi_dung_id = ?');
    $del->execute([$roomId, $targetId]);
    if ($del->rowCount() === 0) {
        json_response(['ok' => false, 'message' => 'Người chơi không có trong phòng.'], 404);
    }

    tao_thong_bao(
        $pdo,
        $targetId,
        'thi_dau',
        'Bạn đã bị mời khỏi phòng ' . $room['ma_phong'],
        'Chủ phòng ' . $user['ho_ten'] . ' đã đưa bạn ra khỏi phòng thi đấu "' . $room['ten_phong'] . '".',
        'pages/phong_thi/index.php'
    );

    $players = aq_room_lay_va_cap_nhat_hang($pdo, $roomId, false);
    json_response(['ok' => true, 'message' => 'Đã đuổi người chơi khỏi phòng.', 'players' => $players]);
}

if ($action === 'close_room') {
    if (!in_array($room['trang_thai'], ['cho', 'dang_thi'], true)) {
        json_response(['ok' => false, 'message' => 'Phòng này đã kết thúc hoặc đã được đóng trước đó.'], 400);
    }

    aq_ensure_room_schema($pdo);
    $pdo->prepare("UPDATE phong_thi SET trang_thai = 'da_dong', ket_thuc_luc = COALESCE(ket_thuc_luc, NOW()) WHERE id = ?")
        ->execute([$roomId]);

    aq_room_lay_va_cap_nhat_hang($pdo, $roomId, true);
    ghi_nhat_ky($pdo, $uid, 'dong_phong_thi', 'phong_thi', $roomId, 'Chủ phòng đóng phòng ' . $room['ma_phong']);

    json_response(['ok' => true, 'message' => 'Đã đóng phòng thi đấu.']);
}

json_response(['ok' => false, 'message' => 'Hành động không hợp lệ.'], 400);
