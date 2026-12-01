<?php
/**
 * API Chuyển đổi tài khoản & Gỡ tài khoản khỏi danh sách đã đăng nhập trên trình duyệt.
 */
require_once __DIR__ . '/../../core/permission.php';

$user = require_login(true);
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
require_csrf(true);

$pdo = get_db();
$uid = (int) $user['id'];
$action = (string) ($body['action'] ?? '');
$targetId = (int) ($body['target_user_id'] ?? 0);

if ($targetId <= 0) {
    json_response(['ok' => false, 'message' => 'Tài khoản mục tiêu không hợp lệ.'], 400);
}

if ($action === 'remove') {
    $removedTok = aq_xoa_tai_khoan_da_luu($targetId);
    if ($removedTok) {
        $pdo->prepare('UPDATE phien_dang_nhap SET dang_hoat_dong = 0 WHERE nguoi_dung_id = ? AND token_ghi_nho = ?')
            ->execute([$targetId, hash('sha256', $removedTok)]);
    }
    json_response(['ok' => true, 'removed_current' => ($targetId === $uid), 'message' => 'Đã gỡ tài khoản khỏi danh sách chuyển đổi.']);
}

if ($action === 'switch') {
    if ($targetId === $uid) {
        json_response(['ok' => true, 'redirect' => url(is_admin($user) ? 'admin/index.php' : 'dashboard.php')]);
    }

    $uStmt = $pdo->prepare("
        SELECT nd.*, vt.ma_vai_tro, vt.ten_vai_tro
        FROM nguoi_dung nd
        INNER JOIN vai_tro vt ON vt.id = nd.vai_tro_id
        WHERE nd.id = ? AND nd.trang_thai = 'hoat_dong'
        LIMIT 1
    ");
    $uStmt->execute([$targetId]);
    $targetUser = $uStmt->fetch();
    if (!$targetUser) {
        aq_xoa_tai_khoan_da_luu($targetId);
        json_response(['ok' => false, 'message' => 'Tài khoản này không tồn tại hoặc đang bị khóa.'], 404);
    }

    $saved = aq_lay_tai_khoan_da_luu();
    $entry = null;
    foreach ($saved as $it) {
        if ((int) $it['uid'] === $targetId) {
            $entry = $it;
            break;
        }
    }

    $validSwitch = false;
    if ($entry && !empty($entry['tok'])) {
        $tokStmt = $pdo->prepare('
            SELECT id FROM phien_dang_nhap
            WHERE nguoi_dung_id = ? AND token_ghi_nho = ? AND dang_hoat_dong = 1 AND het_han_luc > NOW()
            LIMIT 1
        ');
        $tokStmt->execute([$targetId, hash('sha256', (string) $entry['tok'])]);
        $validSwitch = (bool) $tokStmt->fetch();
    }

    if (!$validSwitch) {
        json_response([
            'ok' => false,
            'need_login' => true,
            'redirect' => url('login.php?add_account=1&identifier=' . urlencode($targetUser['ten_tai_khoan'])),
            'message' => 'Phiên của tài khoản này đã đăng xuất. Vui lòng nhập mật khẩu để đăng nhập lại.',
        ], 401);
    }

    // Tạo phiên mới cho tài khoản đích nhưng vẫn giữ token cũ của tài khoản hiện tại trong aq_saved_accounts để chuyển lại nhanh
    khoi_tao_phien_nguoi_dung($pdo, $targetUser, false);
    ghi_nhat_ky($pdo, $targetId, 'chuyen_tai_khoan', 'nguoi_dung', $targetId, 'Chuyển nhanh tài khoản trên cùng trình duyệt');

    json_response([
        'ok' => true,
        'redirect' => url(is_admin($targetUser) ? 'admin/index.php' : 'dashboard.php'),
    ]);
}

json_response(['ok' => false, 'message' => 'Hành động không hợp lệ.'], 400);
