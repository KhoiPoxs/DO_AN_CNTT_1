<?php
require_once __DIR__ . '/../../core/permission.php';

$user = require_login(true);
require_csrf(true);

$pdo = get_db();
$uid = (int) $user['id'];
$pdo->prepare('UPDATE phien_dang_nhap SET dang_hoat_dong = 0 WHERE nguoi_dung_id = ?')->execute([$uid]);
ghi_nhat_ky($pdo, $uid, 'dang_xuat_tat_ca_thiet_bi', 'nguoi_dung', $uid, 'Thu hồi toàn bộ phiên đăng nhập', 'security');
dang_xuat_hien_tai();
json_response(['ok' => true]);
