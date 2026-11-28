<?php
/**
 * Bảo vệ chống tấn công CSRF (Cross-Site Request Forgery).
 */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    $submitted = $token ?? ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (empty($_SESSION['_csrf_token']) || !is_string($submitted)) {
        return false;
    }
    return hash_equals($_SESSION['_csrf_token'], $submitted);
}

function require_csrf(bool $isJsonApi = false): void
{
    if (!verify_csrf()) {
        if ($isJsonApi) {
            json_response(['ok' => false, 'message' => 'Phiên làm việc hết hạn hoặc CSRF token không hợp lệ.'], 403);
        }
        http_response_code(403);
        set_flash('error', 'Yêu cầu không hợp lệ (CSRF). Vui lòng tải lại trang và thử lại.');
        redirect($_SERVER['HTTP_REFERER'] ?? 'index.php');
    }
}
