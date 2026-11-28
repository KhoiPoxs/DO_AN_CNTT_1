<?php
/**
 * Xác thực Email khi đăng ký mới hoặc đổi email trong phần Cài đặt.
 */
require_once __DIR__ . '/core/session.php';

$pdo = get_db();
$token = trim((string) ($_GET['token'] ?? ''));

if ($token === '') {
    set_flash('error', 'Liên kết xác thực không hợp lệ.');
    redirect('login.php');
}

$stmt = $pdo->prepare('SELECT id, ho_ten, email, email_cho_xac_thuc, han_xac_thuc_email FROM nguoi_dung WHERE ma_xac_thuc_email = ? LIMIT 1');
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    set_flash('error', 'Mã xác thực không tồn tại hoặc đã được sử dụng.');
    redirect('login.php');
}

if (!empty($user['han_xac_thuc_email']) && strtotime($user['han_xac_thuc_email']) < time()) {
    set_flash('error', 'Liên kết xác thực đã hết hạn. Vui lòng yêu cầu gửi lại.');
    redirect('login.php');
}

if (!empty($user['email_cho_xac_thuc'])) {
    // Xác thực đổi email
    $pdo->prepare('
        UPDATE nguoi_dung
        SET email = email_cho_xac_thuc, email_cho_xac_thuc = NULL, da_xac_thuc_email = 1, ma_xac_thuc_email = NULL, han_xac_thuc_email = NULL
        WHERE id = ?
    ')->execute([(int) $user['id']]);
    ghi_nhat_ky($pdo, (int) $user['id'], 'xac_thuc_doi_email', 'nguoi_dung', (int) $user['id'], 'Xác thực đổi email thành công');
    set_flash('success', 'Đã cập nhật và xác thực địa chỉ Email mới thành công!');
    redirect(current_user() ? 'pages/cai_dat/index.php' : 'login.php');
}

// Xác thực tài khoản mới
$pdo->prepare('
    UPDATE nguoi_dung
    SET da_xac_thuc_email = 1, trang_thai = "hoat_dong", ma_xac_thuc_email = NULL, han_xac_thuc_email = NULL
    WHERE id = ?
')->execute([(int) $user['id']]);

ghi_nhat_ky($pdo, (int) $user['id'], 'xac_thuc_email', 'nguoi_dung', (int) $user['id'], 'Kích hoạt tài khoản qua email');
set_flash('success', 'Xác thực email thành công! Bạn có thể đăng nhập ngay bây giờ.');
redirect('login.php');
