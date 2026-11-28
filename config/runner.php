<?php
/**
 * Cấu hình Sandbox Runner API cho phân hệ ALGO CODING ARENA.
 * Hệ thống KHÔNG bao giờ thực thi trực tiếp mã nguồn người dùng bằng PHP/shell máy chủ.
 */

require_once __DIR__ . '/app.php';

define('RUNNER_PROVIDER', (string) aq_env('RUNNER_PROVIDER', 'piston')); // 'piston' | 'judge0'
define('RUNNER_API_URL', (string) aq_env('RUNNER_API_URL', ''));
define('RUNNER_API_KEY', (string) aq_env('RUNNER_API_KEY', ''));
