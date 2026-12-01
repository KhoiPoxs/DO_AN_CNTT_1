<?php
/**
 * API chấm điểm bài thi trắc nghiệm phía máy chủ, mở khóa chương 8/10 & cộng XP chống trùng lặp.
 */
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/../../core/xp_engine.php';
require_once __DIR__ . '/_draft_helper.php';

$user = require_login();
require_csrf();

$pdo = get_db();
$uid = (int) $user['id'];
$token = (string) ($_POST['attempt_token'] ?? '');
$attempt = $_SESSION['quiz_attempts'][$token] ?? null;

if (!$attempt || (int) $attempt['user_id'] !== $uid || !empty($attempt['submitted'])) {
    set_flash('error', 'Phiên làm bài không hợp lệ hoặc đã được nộp trước đó.');
    redirect('pages/tu_hoc/index.php');
}

$_SESSION['quiz_attempts'][$token]['submitted'] = true;

$qIds = array_map('intval', $attempt['question_ids']);
$submittedAnswers = $_POST['answers'] ?? [];
$inMarks = implode(',', array_fill(0, count($qIds), '?'));

$qStmt = $pdo->prepare("SELECT id, loai_cau_hoi FROM cau_hoi WHERE id IN ($inMarks)");
$qStmt->execute($qIds);
$qTypes = [];
foreach ($qStmt->fetchAll() as $row) {
    $qTypes[(int) $row['id']] = $row['loai_cau_hoi'];
}

$aStmt = $pdo->prepare("SELECT id, cau_hoi_id, la_dap_an_dung FROM dap_an WHERE cau_hoi_id IN ($inMarks)");
$aStmt->execute($qIds);
$correctMap = [];
foreach ($aStmt->fetchAll() as $a) {
    if ((int) $a['la_dap_an_dung'] === 1) {
        $correctMap[(int) $a['cau_hoi_id']][] = (int) $a['id'];
    }
}

$tongCau = count($qIds);
$soDung = 0;
$detailLog = [];

foreach ($qIds as $qid) {
    $userRaw = $submittedAnswers[$qid] ?? [];
    $userSel = is_array($userRaw) ? array_map('intval', $userRaw) : [(int) $userRaw];
    $userSel = array_values(array_unique(array_filter($userSel)));
    sort($userSel);

    $expected = $correctMap[$qid] ?? [];
    sort($expected);

    $isCorrect = ($expected !== [] && $userSel === $expected);
    if ($isCorrect) {
        $soDung++;
    }
    $detailLog[] = [
        'cau_hoi_id' => $qid,
        'chon' => $userSel,
        'dung' => $expected,
        'ket_qua' => $isCorrect,
    ];
}

$soSai = $tongCau - $soDung;
$thang10 = $tongCau > 0 ? round(($soDung / $tongCau) * 10, 2) : 0.0;
$diemPass = (float) get_cau_hinh($pdo, 'diem_mo_khoa_chuong', '8');
$daDat = ($thang10 >= $diemPass) ? 1 : 0;
$durationSec = max(1, time() - (int) $attempt['started_at']);

$pdo->beginTransaction();
try {
    $ins = $pdo->prepare('
        INSERT INTO ket_qua_thi (nguoi_dung_id, de_thi_id, chuong_id, che_do_thi, tong_cau, so_cau_dung, so_cau_sai, diem_so, thang_diem_10, thoi_gian_lam_giay, da_dat, chi_tiet_tra_loi_json, bat_dau_luc, nop_bai_luc)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, FROM_UNIXTIME(?), NOW())
    ');
    $ins->execute([
        $uid,
        $attempt['de_thi_id'],
        $attempt['chuong_id'],
        $attempt['che_do'],
        $tongCau,
        $soDung,
        $soSai,
        $soDung,
        $thang10,
        $durationSec,
        $daDat,
        json_encode($detailLog, JSON_UNESCAPED_UNICODE),
        (int) $attempt['started_at'],
    ]);
    $resultId = (int) $pdo->lastInsertId();

    // Cộng XP (chống trùng theo lượt thi)
    $xpEarned = max(10, $soDung * 5 + ($daDat ? 30 : 0));
    $xpAdded = cong_xp_an_toan($pdo, $uid, 'ket_qua_thi', $resultId, 'QUIZ_' . $resultId, $xpEarned, 'Hoàn thành bài kiểm tra đạt ' . $thang10 . '/10');
    $pdo->prepare('UPDATE ket_qua_thi SET xp_nhan_duoc = ? WHERE id = ?')->execute([$xpAdded, $resultId]);

    cap_nhat_nhiem_vu($pdo, $uid, 'lam_quiz', 1);
    cap_nhat_streak($pdo, $uid);

    // Cơ chế mở khóa chương tiếp theo nếu là bài thi cuối chương & đạt >= 8/10
    if ($attempt['che_do'] === 'cuoi_chuong' && !empty($attempt['chuong_id'])) {
        $cid = (int) $attempt['chuong_id'];
        $pdo->prepare('
            INSERT INTO mo_khoa_chuong (nguoi_dung_id, chuong_id, da_mo_khoa, diem_cao_nhat, da_vuot_qua, mo_khoa_luc)
            VALUES (?, ?, 1, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                diem_cao_nhat = GREATEST(diem_cao_nhat, ?),
                da_vuot_qua = GREATEST(da_vuot_qua, ?)
        ')->execute([$uid, $cid, $thang10, $daDat, $thang10, $daDat]);

        if ($daDat === 1) {
            $curOrderStmt = $pdo->prepare('SELECT thu_tu FROM chuong_hoc WHERE id = ?');
            $curOrderStmt->execute([$cid]);
            $curOrder = (int) $curOrderStmt->fetchColumn();

            $nextChStmt = $pdo->prepare('SELECT id, ten_chuong FROM chuong_hoc WHERE thu_tu > ? AND is_active = 1 ORDER BY thu_tu ASC LIMIT 1');
            $nextChStmt->execute([$curOrder]);
            $nextCh = $nextChStmt->fetch();
            if ($nextCh) {
                $pdo->prepare('
                    INSERT IGNORE INTO mo_khoa_chuong (nguoi_dung_id, chuong_id, da_mo_khoa, mo_khoa_luc)
                    VALUES (?, ?, 1, NOW())
                ')->execute([$uid, (int) $nextCh['id']]);
                tao_thong_bao($pdo, $uid, 'hoc_tap', 'Đã mở khóa chương mới!', 'Chúc mừng bạn vượt qua bài kiểm tra và mở khóa: ' . $nextCh['ten_chuong'], 'pages/ly_thuyet/chuong.php?id=' . (int) $nextCh['id']);
            }
        }
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    set_flash('error', 'Lỗi khi chấm bài: ' . $e->getMessage());
    redirect('pages/tu_hoc/index.php');
}

if (!empty($attempt['draft_key'])) {
    aq_xoa_nhap_bai_lam($pdo, $uid, (string) $attempt['draft_key']);
}

kiem_tra_thanh_tich($pdo, $uid);
kiem_tra_va_cap_chung_chi($pdo, $uid);

redirect('pages/tu_hoc/ket_qua.php?id=' . $resultId);
