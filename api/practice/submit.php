<?php
/**
 * API nộp bài Coding Arena: Chấm điểm 100% qua Test Case Sandbox, sau đó nhờ Gemini AI nhận xét chất lượng lời giải.
 */
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/../../core/code_runner.php';
require_once __DIR__ . '/../../core/ai_client.php';
require_once __DIR__ . '/../../core/xp_engine.php';

$user = require_login(true);
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
require_csrf(true);

$pdo = get_db();
$uid = (int) $user['id'];
$baiTapId = (int) ($body['bai_tap_id'] ?? 0);
$ngonNgu = in_array($body['ngon_ngu'] ?? '', ['cpp', 'python', 'java'], true) ? $body['ngon_ngu'] : 'cpp';
$maNguon = (string) ($body['ma_nguon'] ?? '');

if (trim($maNguon) === '') {
    json_response(['ok' => false, 'message' => 'Mã nguồn không được để trống.'], 400);
}

$pStmt = $pdo->prepare('SELECT * FROM bai_tap WHERE id = ? AND is_active = 1 LIMIT 1');
$pStmt->execute([$baiTapId]);
$problem = $pStmt->fetch();
if (!$problem) {
    json_response(['ok' => false, 'message' => 'Bài tập không tồn tại.'], 404);
}

$tcStmt = $pdo->prepare('SELECT * FROM test_case WHERE bai_tap_id = ? ORDER BY thu_tu ASC');
$tcStmt->execute([$baiTapId]);
$testCases = $tcStmt->fetchAll();
if (!$testCases) {
    json_response(['ok' => false, 'message' => 'Bài tập chưa có test case.'], 500);
}

$tongTest = count($testCases);
$soTestDat = 0;
$maxTimeMs = 0;
$testResults = [];
$trangThai = 'dat';
$runnerWarning = '';

if (!runner_san_sang()) {
    $trangThai = 'chua_cau_hinh_runner';
    $runnerWarning = 'Chưa cấu hình RUNNER_API_URL (Piston/Judge0) trong config/env.local.php nên không thể biên dịch/chạy test case thực tế. Hệ thống tuyệt đối không giả lập kết quả test case.';
} else {
    foreach ($testCases as $tc) {
        $run = chay_code_qua_sandbox($ngonNgu, $maNguon, (string) $tc['dau_vao'], (int) $problem['gioi_han_thoi_gian_ms']);
        $maxTimeMs = max($maxTimeMs, (int) $run['time_ms']);

        $expected = chuan_hoa_output((string) $tc['dau_ra_mong_doi']);
        $actual = chuan_hoa_output((string) $run['stdout']);
        $pass = $run['ok'] && ($actual === $expected);

        if ($pass) {
            $soTestDat++;
        } else {
            if ($run['status'] === 'loi_bien_dich') $trangThai = 'loi_bien_dich';
            elseif ($run['status'] === 'loi_thoi_gian') $trangThai = 'loi_thoi_gian';
            elseif ($trangThai === 'dat') $trangThai = 'khong_dat';
        }

        $testResults[] = [
            'pass' => $pass,
            'time_ms' => (int) $run['time_ms'],
            'error' => $pass ? '' : ($run['stderr'] ?: 'Kết quả đầu ra không khớp với Test Case.'),
        ];
    }
    if ($soTestDat === $tongTest) {
        $trangThai = 'dat';
    } elseif ($trangThai === 'dat') {
        $trangThai = 'khong_dat';
    }
}

$diemSo = ($trangThai === 'chua_cau_hinh_runner') ? 0 : round(($soTestDat / $tongTest) * (float) $problem['diem_toi_da'], 2);

// Gemini AI chỉ nhận xét code (không chấm điểm thay test case)
$aiFeedback = '';
if (gemini_san_sang()) {
    $sys = 'Bạn là mentor lập trình CTDL&GT. Hãy nhận xét ngắn gọn bằng tiếng Việt về mã nguồn của sinh viên: (1) Cách giải & phát hiện lỗi logic/biên dịch nếu có, (2) Đánh giá độ phức tạp thời gian & bộ nhớ (Big-O), (3) Gợi ý tối ưu.';
    $prompt = "Bài tập: {$problem['ten_bai_tap']}\nMô tả: {$problem['mo_ta']}\nNgôn ngữ: $ngonNgu\nKết quả test case thực tế: $soTestDat/$tongTest ($trangThai)\nMã nguồn:\n$maNguon";
    $ai = goi_gemini_api($sys, [['role' => 'user', 'parts' => [['text' => $prompt]]]], 0.3, 1200);
    if ($ai['ok']) {
        $aiFeedback = $ai['text'];
    } else {
        $aiFeedback = 'Không thể lấy nhận xét AI: ' . $ai['message'];
    }
}

$pdo->beginTransaction();
try {
    $ins = $pdo->prepare('
        INSERT INTO bai_nop (nguoi_dung_id, bai_tap_id, ngon_ngu, ma_nguon, trang_thai, diem_so, so_test_dat, tong_test, thoi_gian_chay_ms, chi_tiet_test_json, nhan_xet_ai)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $ins->execute([
        $uid, $baiTapId, $ngonNgu, $maNguon, $trangThai, $diemSo, $soTestDat, $tongTest, $maxTimeMs,
        json_encode($testResults, JSON_UNESCAPED_UNICODE), $aiFeedback
    ]);
    $subId = (int) $pdo->lastInsertId();

    $xpAdded = 0;
    if ($trangThai === 'dat') {
        $xpAdded = cong_xp_an_toan($pdo, $uid, 'bai_tap', $baiTapId, 'CODE_' . $baiTapId, (int) $problem['xp_thuong'], 'Giải thành công Coding Arena: ' . $problem['ten_bai_tap']);
        $pdo->prepare('UPDATE bai_nop SET xp_nhan_duoc = ? WHERE id = ?')->execute([$xpAdded, $subId]);
        cap_nhat_nhiem_vu($pdo, $uid, 'coding', 1);
    }
    cap_nhat_streak($pdo, $uid);
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    json_response(['ok' => false, 'message' => 'Lỗi lưu bài nộp: ' . $e->getMessage()], 500);
}

kiem_tra_thanh_tich($pdo, $uid);

json_response([
    'ok' => true,
    'trang_thai' => $trangThai,
    'diem_so' => $diemSo,
    'so_test_dat' => $soTestDat,
    'tong_test' => $tongTest,
    'tests' => $testResults,
    'runner_warning' => $runnerWarning,
    'ai_feedback' => $aiFeedback,
    'xp_added' => $xpAdded,
]);
