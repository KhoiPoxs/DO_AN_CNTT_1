<?php
require_once __DIR__ . '/../../core/permission.php';

$user = require_login();
require_csrf();

$pdo = get_db();
$uid = (int) $user['id'];

$tenPhong = trim((string) ($_POST['ten_phong'] ?? 'Phòng thi đấu'));
$chuongId = !empty($_POST['chuong_id']) ? (int) $_POST['chuong_id'] : null;
$mucDo = in_array($_POST['muc_do'] ?? '', ['de', 'trung_binh', 'kho', 'hon_hop'], true) ? $_POST['muc_do'] : 'hon_hop';
$soCau = max(3, min(20, (int) ($_POST['so_cau_hoi'] ?? 10)));
$thoiGian = max(3, min(45, (int) ($_POST['thoi_gian_phut'] ?? 10)));

$where = ['trang_thai_duyet = "da_duyet"'];
$params = [];
if ($chuongId) {
    $where[] = 'chuong_id = ?';
    $params[] = $chuongId;
}
if ($mucDo !== 'hon_hop') {
    $where[] = 'muc_do = ?';
    $params[] = $mucDo;
}

$qStmt = $pdo->prepare('SELECT id FROM cau_hoi WHERE ' . implode(' AND ', $where) . ' ORDER BY RAND() LIMIT ' . $soCau);
$qStmt->execute($params);
$qIds = $qStmt->fetchAll(PDO::FETCH_COLUMN);

if (!$qIds) {
    set_flash('error', 'Không đủ câu hỏi trong ngân hàng cho cấu hình phòng thi này.');
    redirect('pages/phong_thi/index.php');
}

$maPhong = 'AQ' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
$maDe = 'ROOM-' . $maPhong;

$pdo->beginTransaction();
try {
    $insDe = $pdo->prepare('
        INSERT INTO de_thi (ma_de, ten_de_thi, chuong_id, muc_do, so_cau_hoi, thoi_gian_phut, loai_de, che_do_cong_khai, trang_thai_duyet, nguoi_tao_id)
        VALUES (?, ?, ?, ?, ?, ?, "phong_thi", 0, "da_duyet", ?)
    ');
    $insDe->execute([$maDe, 'Đề phòng thi: ' . $tenPhong, $chuongId, $mucDo, count($qIds), $thoiGian, $uid]);
    $deId = (int) $pdo->lastInsertId();

    $insQ = $pdo->prepare('INSERT INTO de_thi_cau_hoi (de_thi_id, cau_hoi_id, thu_tu) VALUES (?, ?, ?)');
    foreach ($qIds as $i => $qid) {
        $insQ->execute([$deId, (int) $qid, $i + 1]);
    }

    $insRoom = $pdo->prepare('
        INSERT INTO phong_thi (ma_phong, ten_phong, chu_phong_id, de_thi_id, chuong_id, muc_do, so_cau_hoi, thoi_gian_phut, trang_thai)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, "cho")
    ');
    $insRoom->execute([$maPhong, $tenPhong, $uid, $deId, $chuongId, $mucDo, count($qIds), $thoiGian]);
    $roomId = (int) $pdo->lastInsertId();

    $pdo->prepare('INSERT INTO thanh_vien_phong (phong_thi_id, nguoi_dung_id, trang_thai_nguoi_choi) VALUES (?, ?, "san_sang")')
        ->execute([$roomId, $uid]);

    $pdo->commit();
    redirect('pages/phong_thi/phong.php?ma=' . urlencode($maPhong));
} catch (Throwable $e) {
    $pdo->rollBack();
    set_flash('error', 'Không thể tạo phòng thi: ' . $e->getMessage());
    redirect('pages/phong_thi/index.php');
}
