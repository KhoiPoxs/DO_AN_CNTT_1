<?php
/**
 * Cấu hình Google Gemini API (chỉ chạy phía máy chủ).
 * Điền trực tiếp hoặc cấu hình trong config/env.local.php.
 */

require_once __DIR__ . '/app.php';

define('GEMINI_API_KEY', (string) aq_env('GEMINI_API_KEY', ''));
define('GEMINI_MODEL', (string) aq_env('GEMINI_MODEL', 'gemini-2.5-flash'));
define('GEMINI_API_ENDPOINT', 'https://generativelanguage.googleapis.com/v1beta/models/');
define('GEMINI_DAILY_LIMIT_DEFAULT', 50);
