<?php
/**
 * API gọi Google Gemini sinh đề thi trắc nghiệm theo chương/chủ đề/độ khó.
 * Câu hỏi & đề thi do AI tạo luôn lưu ở trạng thái 'cho_duyet' chờ Admin phê duyệt.
 */
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/../../core/ai_client.php';

$user = require_login(true);
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
require_csrf(true);

$pdo = get_db();
$uid = (int) $user['id'];

$tenDe = trim((string) ($body['ten_de_thi'] ?? 'Đề ôn tập AI'));
$chuongId = (int) ($body['chuong_id'] ?? 1);
$chuDe = trim((string) ($body['chu_de'] ?? 'CTDL&GT'));
$mucDo = in_array($body['muc_do'] ?? '', ['de', 'trung_binh', 'kho'], true) ? $body['muc_do'] : 'trung_binh';
$soCau = max(3, min(10, (int) ($body['so_cau'] ?? 5)));
$thoiGian = max(5, min(60, (int) ($body['thoi_gian'] ?? 10)));

$chStmt = $pdo->prepare('SELECT ten_chuong FROM chuong_hoc WHERE id = ?');
$chStmt->execute([$chuongId]);
$tenChuong = $chStmt->fetchColumn() ?: 'Cấu trúc dữ liệu & Giải thuật';

$sysPrompt = 'Bạn là giảng viên môn Cấu trúc dữ liệu và Giải thuật. Hãy trả về DUY NHẤT JSON hợp lệ (không bọc markdown ```json), dạng mảng các object: [{"noi_dung":"...","giai_thich":"...","dap_an":[{"text":"...","dung":true},{"text":"...","dung":false},{"text":"...","dung":false},{"text":"...","dung":false}]}]. Mỗi câu chỉ có đúng 1 đáp án "dung": true.';
$userPrompt = "Hãy tạo chính xác $soCau câu hỏi trắc nghiệm tiếng Việt thuộc Chương '$tenChuong', chủ đề '$chuDe', mức độ '$mucDo'.";

$aiRes = goi_gemini_api($sysPrompt, [['role' => 'user', 'parts' => [['text' => $userPrompt]]]], 0.3, 3000);
if (!$aiRes['ok']) {
    json_response(['ok' => false, 'message' => $aiRes['message']], 400);
}

$raw = preg_replace('/^```(?:json)?|```$/m', '', trim($aiRes['text']));
$items = json_decode($raw, true);
if (!is_array($items) || count($items) === 0) {
    json_response(['ok' => false, 'message' => 'Gemini trả về định dạng không phải JSON câu hỏi hợp lệ. Vui lòng thử lại.'], 500);
}

$maDe = 'AI-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
$pdo->beginTransaction();
try {
    $insDe = $pdo->prepare('
        INSERT INTO de_thi (ma_de, ten_de_thi, chuong_id, chu_de, muc_do, so_cau_hoi, thoi_gian_phut, loai_de, che_do_cong_khai, do_ai_tao, trang_thai_duyet, nguoi_tao_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, "nguoi_dung_tao", 1, 1, "cho_duyet", ?)
    ');
    $insDe->execute([$maDe, $tenDe, $chuongId, $chuDe, $mucDo, count($items), $thoiGian, $uid]);
    $deId = (int) $pdo->lastInsertId();

    $insQ = $pdo->prepare('
        INSERT INTO cau_hoi (chuong_id, chu_de, loai_cau_hoi, muc_do, noi_dung, giai_thich, nguon_tao, trang_thai_duyet, nguoi_tao_id)
        VALUES (?, ?, "mot_dap_an", ?, ?, ?, "ai_gemini", "cho_duyet", ?)
    ');
    $insA = $pdo->prepare('INSERT INTO dap_an (cau_hoi_id, noi_dung, la_dap_an_dung, thu_tu) VALUES (?, ?, ?, ?)');
    $insLink = $pdo->prepare('INSERT INTO de_thi_cau_hoi (de_thi_id, cau_hoi_id, thu_tu) VALUES (?, ?, ?)');

    foreach ($items as $idx => $item) {
        $nd = trim((string) ($item['noi_dung'] ?? ''));
        $gt = trim((string) ($item['giai_thich'] ?? 'Giải thích bởi AI Gemini.'));
        $opts = $item['dap_an'] ?? [];
        if ($nd === '' || count($opts) < 2) continue;

        $insQ->execute([$chuongId, $chuDe, $mucDo, $nd, $gt, $uid]);
        $qid = (int) $pdo->lastInsertId();
        foreach ($opts as $oIdx => $opt) {
            $insA->execute([$qid, trim((string) ($opt['text'] ?? '')), !empty($opt['dung']) ? 1 : 0, $oIdx + 1]);
        }
        $insLink->execute([$deId, $qid, $idx + 1]);
    }

    $pdo->commit();
    json_response([
        'ok' => true,
        'message' => "AI đã tạo đề thi $maDe thành công! Đề thi đang chờ Admin kiểm tra đáp án và phê duyệt.",
    ]);
} catch (Throwable $e) {
    $pdo->rollBack();
    json_response(['ok' => false, 'message' => 'Lỗi lưu đề AI: ' . $e->getMessage()], 500);
}
