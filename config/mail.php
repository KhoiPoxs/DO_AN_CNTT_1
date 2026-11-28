<?php
/**
 * Cấu hình SMTP gửi email xác thực tài khoản và khôi phục mật khẩu.
 */

require_once __DIR__ . '/app.php';

define('SMTP_HOST', (string) aq_env('SMTP_HOST', ''));
define('SMTP_PORT', (int) aq_env('SMTP_PORT', 587));
define('SMTP_ENCRYPTION', (string) aq_env('SMTP_ENCRYPTION', 'tls'));
define('SMTP_USERNAME', (string) aq_env('SMTP_USERNAME', ''));
define('SMTP_PASSWORD', (string) aq_env('SMTP_PASSWORD', ''));
define('SMTP_FROM_EMAIL', (string) aq_env('SMTP_FROM_EMAIL', ''));
define('SMTP_FROM_NAME', (string) aq_env('SMTP_FROM_NAME', 'AlgoQuest'));
