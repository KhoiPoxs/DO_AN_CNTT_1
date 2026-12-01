<?php
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/../../core/xp_engine.php';
require_once __DIR__ . '/_helper.php';

$user = require_login(true);
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
require_csrf(true);

$pdo = get_db();
$uid = (int) $user['id'];
$roomId = (int) ($body['room_id'] ?? 0);
$answers = $body['answers'] ?? [];

$stmt = $pdo->prepare('SELECT *, UNIX_TIMESTAMP(bat_dau_luc) AS start_ts FROM phong_thi WHERE id = ? LIMIT 1');
$stmt->execute([$roomId]);
$room = $stmt->fetch();

if (!$room || $room['trang_thai'] === 'cho' || $room['trang_thai'] === 'da_dong') {
    json_response(['ok' => false, 'message' => 'Phòng thi chưa bắt đầu, đã đóng hoặc không tồn tại.'], 400);
}

$memStmt = $pdo->prepare('SELECT * FROM thanh_vien_phong WHERE phong_thi_id = ? AND nguoi_dung_id = ? LIMIT 1');
$memStmt->execute([$roomId, $uid]);
$member = $memStmt->fetch();
if (!$member) {
    json_response(['ok' => false, 'message' => 'Bạn không phải thành viên phòng này.'], 403);
}
if ((int) $member['da_nop_bai'] === 1) {
    json_response(['ok' => false, 'message' => 'Không được phép nộp bài nhiều lần trong cùng phòng thi.'], 400);
}

$qStmt = $pdo->prepare('SELECT cau_hoi_id FROM de_thi_cau_hoi WHERE de_thi_id = ?');
$qStmt->execute([(int) $room['de_thi_id']]);
$qIds = array_map('intval', $qStmt->fetchAll(PDO::FETCH_COLUMN));
$inMarks = implode(',', array_fill(0, count($qIds), '?'));

$aStmt = $pdo->prepare("SELECT id, cau_hoi_id, la_dap_an_dung FROM dap_an WHERE cau_hoi_id IN ($inMarks)");
$aStmt->execute($qIds);
$correctMap = [];
foreach ($aStmt->fetchAll() as $a) {
    if ((int) $a['la_dap_an_dung'] === 1) {
        $correctMap[(int) $a['cau_hoi_id']][] = (int) $a['id'];
    }
}

$soDung = 0;
foreach ($qIds as $qid) {
    $uSel = array_map('intval', (array) ($answers[$qid] ?? []));
    $uSel = array_values(array_unique(array_filter($uSel)));
    sort($uSel);
    $exp = $correctMap[$qid] ?? [];
    sort($exp);
    if ($exp !== [] && $uSel === $exp) $soDung++;
}

$tong = count($qIds);
$soSai = $tong - $soDung;
$diem = $tong > 0 ? round(($soDung / $tong) * 100, 2) : 0.0;
$elapsed = max(1, time() - (int) $room['start_ts']);

$pdo->beginTransaction();
try {
    $pdo->prepare('
        UPDATE thanh_vien_phong
        SET trang_thai_nguoi_choi = "da_nop", diem_so = ?, so_cau_dung = ?, so_cau_sai = ?, thoi_gian_hoan_thanh_giay = ?, chi_tiet_tra_loi_json = ?, da_nop_bai = 1, nop_bai_luc = NOW()
        WHERE id = ? AND da_nop_bai = 0
    ')->execute([$diem, $soDung, $soSai, $elapsed, json_encode($answers), (int) $member['id']]);

    cong_xp_an_toan($pdo, $uid, 'phong_thi', $roomId, 'ROOM_' . $roomId, 30 + $soDung * 4, 'Tham gia thi đấu phòng ' . $room['ma_phong']);
    cap_nhat_nhiem_vu($pdo, $uid, 'thi_dau', 1);
    cap_nhat_streak($pdo, $uid);

    // Nếu tất cả thành viên đã nộp bài -> chốt kết thúc trận đấu & lưu thứ hạng ngay
    $remStmt = $pdo->prepare('SELECT COUNT(*) FROM thanh_vien_phong WHERE phong_thi_id = ? AND da_nop_bai = 0');
    $remStmt->execute([$roomId]);
    if ((int) $remStmt->fetchColumn() === 0 && $room['trang_thai'] === 'dang_thi') {
        $pdo->prepare('UPDATE phong_thi SET trang_thai = "ket_thuc", ket_thuc_luc = NOW() WHERE id = ?')->execute([$roomId]);
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    json_response(['ok' => false, 'message' => 'Lỗi lưu kết quả phòng thi: ' . $e->getMessage()], 500);
}

aq_room_lay_va_cap_nhat_hang($pdo, $roomId, true);
kiem_tra_thanh_tich($pdo, $uid);
json_response(['ok' => true, 'diem_so' => $diem, 'so_cau_dung' => $soDung, 'so_cau_sai' => $soSai]);
