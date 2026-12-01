<?php
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/mail_helper.php';

$user = require_login(true);
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
require_csrf(true);

$pdo = get_db();
$uid = (int) $user['id'];
$action = $body['action'] ?? '';

if ($action === 'update_info') {
    $hoTen = trim((string) ($body['ho_ten'] ?? ''));
    $sdt = trim((string) ($body['so_dien_thoai'] ?? ''));
    $tieuSu = trim((string) ($body['tieu_su'] ?? ''));
    if (mb_strlen($hoTen) < 2) json_response(['ok' => false, 'message' => 'Họ tên tối thiểu 2 ký tự.'], 400);
    $pdo->prepare('UPDATE nguoi_dung SET ho_ten = ?, so_dien_thoai = ?, tieu_su = ? WHERE id = ?')
        ->execute([$hoTen, $sdt ?: null, $tieuSu ?: null, $uid]);
    json_response(['ok' => true, 'message' => 'Đã cập nhật thông tin hồ sơ!']);
}

if ($action === 'save_theme') {
    $theme = in_array($body['che_do_giao_dien'] ?? '', ['dark', 'light', 'auto'], true) ? $body['che_do_giao_dien'] : 'dark';
    $pdo->prepare('UPDATE nguoi_dung SET che_do_giao_dien = ? WHERE id = ?')->execute([$theme, $uid]);
    json_response(['ok' => true]);
}

if ($action === 'save_notif') {
    $enabled = (array) ($body['enabled'] ?? []);
    $keys = ['hoc_tap', 'nhac_nho', 'thanh_tich', 'thi_dau', 'he_thong'];
    $prefs = [];
    foreach ($keys as $k) $prefs[$k] = in_array($k, $enabled, true);
    $pdo->prepare('UPDATE nguoi_dung SET cai_dat_thong_bao = ? WHERE id = ?')->execute([json_encode($prefs), $uid]);
    json_response(['ok' => true, 'message' => 'Đã lưu cài đặt thông báo!']);
}

if ($action === 'save_privacy') {
    $pub = !empty($body['ho_so_cong_khai']) ? 1 : 0;
    $ach = !empty($body['hien_thanh_tich']) ? 1 : 0;
    $pdo->prepare('UPDATE nguoi_dung SET ho_so_cong_khai = ?, hien_thanh_tich = ? WHERE id = ?')->execute([$pub, $ach, $uid]);
    json_response(['ok' => true, 'message' => 'Đã cập nhật quyền riêng tư!']);
}

if ($action === 'change_password') {
    $old = (string) ($body['old_pass'] ?? '');
    $new = (string) ($body['new_pass'] ?? '');
    $cfm = (string) ($body['confirm_pass'] ?? '');
    if (strlen($new) < 8 || $new !== $cfm) {
        json_response(['ok' => false, 'message' => 'Mật khẩu mới phải >= 8 ký tự và khớp nhau.'], 400);
    }
    if (!empty($user['mat_khau_hash']) && !password_verify($old, $user['mat_khau_hash'])) {
        json_response(['ok' => false, 'message' => 'Mật khẩu hiện tại không đúng.'], 400);
    }
    $pdo->prepare('UPDATE nguoi_dung SET mat_khau_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
    ghi_nhat_ky($pdo, $uid, 'doi_mat_khau', 'nguoi_dung', $uid, 'Đổi mật khẩu từ trang Cài đặt', 'security');
    json_response(['ok' => true, 'message' => 'Đã đổi mật khẩu thành công!']);
}

if ($action === 'request_email_change') {
    $newEmail = strtolower(trim((string) ($body['new_email'] ?? '')));
    if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        json_response(['ok' => false, 'message' => 'Email mới không hợp lệ.'], 400);
    }
    $dup = $pdo->prepare('SELECT id FROM nguoi_dung WHERE email = ? AND id != ?');
    $dup->execute([$newEmail, $uid]);
    if ($dup->fetch()) {
        json_response(['ok' => false, 'message' => 'Email này đã thuộc về tài khoản khác.'], 400);
    }
    $chk = aq_otp_kiem_tra_truoc_gui($pdo, 'change_email', $newEmail, $uid);
    if (!$chk['ok']) {
        json_response(['ok' => false, 'message' => $chk['message']], 429);
    }
    $token = bin2hex(random_bytes(24));
    $pdo->prepare('UPDATE nguoi_dung SET email_cho_xac_thuc = ?, ma_xac_thuc_email = ?, han_xac_thuc_email = DATE_ADD(NOW(), INTERVAL 24 HOUR) WHERE id = ?')
        ->execute([$newEmail, $token, $uid]);
    $link = full_url('verify_email.php?token=' . urlencode($token));
    $mailRes = gui_email_smtp($newEmail, $user['ho_ten'], '[AlgoQuest] Xác thực thay đổi Email', "<p>Nhấn vào liên kết sau để xác thực email mới: <a href='" . e($link) . "'>" . e($link) . "</a></p>");
    if ($mailRes['ok']) {
        aq_otp_danh_dau_da_gui($pdo, 'change_email', $newEmail);
    }
    json_response([
        'ok' => $mailRes['ok'],
        'message' => $mailRes['ok'] ? 'Đã gửi liên kết xác thực tới ' . $newEmail : ('Chưa gửi được email: ' . $mailRes['message']),
    ]);
}

json_response(['ok' => false, 'message' => 'Hành động không hợp lệ.'], 400);
