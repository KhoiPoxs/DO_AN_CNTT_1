<?php
/**
 * Cấu hình Google OAuth 2.0 cho chức năng Đăng nhập và Liên kết Google.
 */

require_once __DIR__ . '/app.php';

define('GOOGLE_CLIENT_ID', (string) aq_env('GOOGLE_CLIENT_ID', ''));
define('GOOGLE_CLIENT_SECRET', (string) aq_env('GOOGLE_CLIENT_SECRET', ''));
define('GOOGLE_REDIRECT_URI', (string) aq_env('GOOGLE_REDIRECT_URI', full_url('login.php?google_callback=1')));
