<?php
/**
 * Đăng xuất người dùng khỏi phiên hiện tại.
 */
require_once __DIR__ . '/core/session.php';

dang_xuat_hien_tai();
session_start();
set_flash('info', 'Bạn đã đăng xuất an toàn.');
redirect('login.php');
