<?php
/**
 * API Trợ lý AI Gemini theo ngữ cảnh bài học, chương, câu hỏi và mã nguồn người dùng.
 */
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/../../core/ai_client.php';

$user = require_login(true);
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
require_csrf(true);

$pdo = get_db();
$uid = (int) $user['id'];
$message = trim((string) ($body['message'] ?? ''));

if ($message === '' || mb_strlen($message) > 3000) {
    json_response(['ok' => false, 'message' => 'Tin nhắn không hợp lệ (tối đa 3000 ký tự).'], 400);
}

$quota = kiem_tra_gioi_han_ai($pdo, $uid);
if (!$quota['allowed']) {
    json_response(['ok' => false, 'message' => "Bạn đã đạt giới hạn {$quota['limit']} lượt hỏi AI hôm nay. Hãy quay lại vào ngày mai nhé!"], 429);
}

// Thu thập ngữ cảnh học tập thực tế từ DB
$contextParts = [];
$contextParts[] = 'Học viên: ' . $user['ho_ten'] . ' (Cấp ' . $user['cap_do'] . ', ' . $user['tong_xp'] . ' XP)';
if (!empty($body['ngu_canh_trang'])) {
    $contextParts[] = 'Đang xem trang: ' . $body['ngu_canh_trang'];
}

$chuongId = !empty($body['chuong_id']) ? (int) $body['chuong_id'] : null;
$baiHocId = !empty($body['bai_hoc_id']) ? (int) $body['bai_hoc_id'] : null;
$baiTapId = !empty($body['bai_tap_id']) ? (int) $body['bai_tap_id'] : null;

if ($chuongId) {
    $st = $pdo->prepare('SELECT ma_chuong, ten_chuong FROM chuong_hoc WHERE id = ?');
    $st->execute([$chuongId]);
    if ($ch = $st->fetch()) {
        $contextParts[] = "Chương hiện tại: {$ch['ma_chuong']} - {$ch['ten_chuong']}";
    }
}
if ($baiHocId) {
    $st = $pdo->prepare('SELECT tieu_de, tom_tat, do_phuc_tap_thoi_gian FROM bai_hoc WHERE id = ?');
    $st->execute([$baiHocId]);
    if ($bh = $st->fetch()) {
        $contextParts[] = "Bài học hiện tại: {$bh['tieu_de']} ({$bh['tom_tat']}). Big-O: {$bh['do_phuc_tap_thoi_gian']}";
    }
}
if (!empty($body['code_hien_tai'])) {
    $contextParts[] = "Mã nguồn học viên đang viết:\n" . substr((string) $body['code_hien_tai'], 0, 2000);
}

// Tìm chương học yếu nhất của học viên
$weakStmt = $pdo->prepare('
    SELECT ch.ten_chuong, AVG(kq.thang_diem_10) AS tb
    FROM ket_qua_thi kq INNER JOIN chuong_hoc ch ON ch.id = kq.chuong_id
    WHERE kq.nguoi_dung_id = ? GROUP BY ch.id, ch.ten_chuong HAVING tb < 8 ORDER BY tb ASC LIMIT 2
');
$weakStmt->execute([$uid]);
$weakList = $weakStmt->fetchAll();
if ($weakList) {
    $names = array_map(static fn($w) => $w['ten_chuong'] . ' (' . round((float) $w['tb'], 1) . '/10)', $weakList);
    $contextParts[] = 'Kiến thức học viên cần củng cố: ' . implode(', ', $names);
}

$systemPrompt = "Bạn là AlgoAI — trợ lý học tập chuyên sâu môn Cấu trúc dữ liệu và Giải thuật dành cho sinh viên Việt Nam trên nền tảng AlgoQuest.\n"
    . "Quy tắc:\n"
    . "- Luôn trả lời bằng tiếng Việt rõ ràng, dễ hiểu, có ví dụ minh họa và phân tích độ phức tạp Big-O khi liên quan.\n"
    . "- Nếu học viên đang ở bài thi trực tiếp thì KHÔNG được đưa đáp án trực tiếp.\n"
    . "Ngữ cảnh hiện tại của học viên:\n" . implode("\n", $contextParts);

$sessionChat = session_id();
$aiRes = goi_gemini_api($systemPrompt, [['role' => 'user', 'parts' => [['text' => $message]]]], 0.45, 2048);

if (!$aiRes['ok']) {
    ghi_nhat_ky($pdo, $uid, 'loi_gemini_api', 'ai', null, $aiRes['message'], 'error');
    json_response(['ok' => false, 'message' => $aiRes['message']], 400);
}

// Lưu lịch sử chat vào CSDL
$ins = $pdo->prepare('
    INSERT INTO lich_su_ai (nguoi_dung_id, phien_chat, ngu_canh_trang, chuong_id, bai_hoc_id, bai_tap_id, vai_tro_tin_nhan, noi_dung, model_su_dung)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
');
$ins->execute([$uid, $sessionChat, $body['ngu_canh_trang'] ?? null, $chuongId, $baiHocId, $baiTapId, 'user', $message, $aiRes['model']]);
$ins->execute([$uid, $sessionChat, $body['ngu_canh_trang'] ?? null, $chuongId, $baiHocId, $baiTapId, 'assistant', $aiRes['text'], $aiRes['model']]);

json_response(['ok' => true, 'reply' => $aiRes['text'], 'model' => $aiRes['model']]);
