<?php
/**
 * Kiểm tra phân quyền truy cập trang, API và cơ chế mở khóa chương.
 */

require_once __DIR__ . '/session.php';

/** Bắt buộc người dùng đã đăng nhập; nếu chưa sẽ trả HTTP 401 (API) hoặc lưu URL hiện tại rồi chuyển về trang đăng nhập. */
function require_login(bool $isJsonApi = false): array
{
    $user = current_user();
    if (!$user) {
        if ($isJsonApi) {
            json_response(['ok' => false, 'message' => 'Bạn cần đăng nhập để thực hiện thao tác này.'], 401);
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !empty($_SERVER['REQUEST_URI'])) {
            $uri = (string) $_SERVER['REQUEST_URI'];
            $base = BASE_URL;
            $rel = ($base !== '' && str_starts_with($uri, $base)) ? substr($uri, strlen($base)) : $uri;
            $rel = ltrim($rel, '/');
            if ($rel !== '' && !str_starts_with($rel, 'login.php') && !str_contains($rel, '://')) {
                $_SESSION['login_redirect'] = $rel;
            }
        }
        set_flash('warning', 'Vui lòng đăng nhập để tiếp tục.');
        redirect('login.php');
    }
    return $user;
}

/** Kiểm tra người dùng hiện tại có vai trò Quản trị viên (quan_tri_vien) hay không. */
function is_admin(?array $user = null): bool
{
    $u = $user ?? current_user();
    return $u !== null && ($u['ma_vai_tro'] ?? '') === 'quan_tri_vien';
}

/** Bắt buộc quyền Quản trị viên; ghi nhật ký bảo mật và trả HTTP 403 nếu tài khoản không đủ quyền. */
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
