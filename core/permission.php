<?php
/**
 * Kiểm tra phân quyền truy cập trang, API và cơ chế mở khóa chương.
 */

require_once __DIR__ . '/session.php';

function require_login(bool $isJsonApi = false): array
{
    $user = current_user();
    if (!$user) {
        if ($isJsonApi) {
            json_response(['ok' => false, 'message' => 'Bạn cần đăng nhập để thực hiện thao tác này.'], 401);
        }
        set_flash('warning', 'Vui lòng đăng nhập để tiếp tục.');
        redirect('login.php');
    }
    return $user;
}

function is_admin(?array $user = null): bool
{
    $u = $user ?? current_user();
    return $u !== null && ($u['ma_vai_tro'] ?? '') === 'quan_tri_vien';
}

function require_admin(bool $isJsonApi = false): array
{
    $user = require_login($isJsonApi);
    if (!is_admin($user)) {
        try {
            ghi_nhat_ky(get_db(), (int) $user['id'], 'truy_cap_trai_phep_admin', 'admin', null, 'Cố gắng truy cập khu vực quản trị', 'security');
        } catch (Throwable $e) {
        }
        if ($isJsonApi) {
            json_response(['ok' => false, 'message' => 'Bạn không có quyền Quản trị viên (Admin).'], 403);
        }
        http_response_code(403);
        set_flash('error', 'Truy cập bị từ chối: Chỉ tài khoản Quản trị viên mới được vào khu vực này.');
        redirect('dashboard.php');
    }
    return $user;
}

/**
 * Đảm bảo chương đầu tiên luôn mở khóa cho học viên và kiểm tra trạng thái mở khóa các chương.
 */
function lay_trang_thai_chuong_nguoi_dung(PDO $pdo, int $userId, bool $isAdmin = false): array
{
    $chapters = $pdo->query('SELECT * FROM chuong_hoc WHERE is_active = 1 ORDER BY thu_tu ASC')->fetchAll();
    if (!$chapters) {
        return [];
    }

    // Đảm bảo chương 1 luôn có bản ghi mở khóa
    $firstId = (int) $chapters[0]['id'];
    $pdo->prepare('
        INSERT IGNORE INTO mo_khoa_chuong (nguoi_dung_id, chuong_id, da_mo_khoa, mo_khoa_luc)
        VALUES (?, ?, 1, NOW())
    ')->execute([$userId, $firstId]);

    $stmt = $pdo->prepare('SELECT * FROM mo_khoa_chuong WHERE nguoi_dung_id = ?');
    $stmt->execute([$userId]);
    $unlockMap = [];
    foreach ($stmt->fetchAll() as $row) {
        $unlockMap[(int) $row['chuong_id']] = $row;
    }

    // Đếm tổng bài & bài đã hoàn thành theo chương
    $lessonCountsStmt = $pdo->query('SELECT chuong_id, COUNT(*) AS tong FROM bai_hoc WHERE is_active = 1 GROUP BY chuong_id');
    $lessonCounts = [];
    foreach ($lessonCountsStmt->fetchAll() as $r) {
        $lessonCounts[(int) $r['chuong_id']] = (int) $r['tong'];
    }

    $doneCountsStmt = $pdo->prepare('SELECT chuong_id, COUNT(*) AS xong FROM tien_do_hoc WHERE nguoi_dung_id = ? AND da_hoan_thanh = 1 GROUP BY chuong_id');
    $doneCountsStmt->execute([$userId]);
    $doneCounts = [];
    foreach ($doneCountsStmt->fetchAll() as $r) {
        $doneCounts[(int) $r['chuong_id']] = (int) $r['xong'];
    }

    foreach ($chapters as &$ch) {
        $cid = (int) $ch['id'];
        $u = $unlockMap[$cid] ?? null;
        $ch['da_mo_khoa'] = $isAdmin || ((int) $ch['thu_tu'] === 1) || ($u && (int) $u['da_mo_khoa'] === 1);
        $ch['da_vuot_qua'] = $u ? ((int) $u['da_vuot_qua'] === 1) : false;
        $ch['diem_cao_nhat'] = $u ? (float) $u['diem_cao_nhat'] : 0.0;
        $ch['tong_bai_hoc'] = $lessonCounts[$cid] ?? 0;
        $ch['so_bai_da_hoc'] = $doneCounts[$cid] ?? 0;
    }
    unset($ch);

    return $chapters;
}
