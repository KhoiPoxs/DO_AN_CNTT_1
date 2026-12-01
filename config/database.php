<?php
/**
 * Cấu hình kết nối Cơ sở dữ liệu MySQL / MariaDB qua PDO.
 */

require_once __DIR__ . '/app.php';

define('DB_HOST', (string) aq_env('DB_HOST', '127.0.0.1'));
define('DB_PORT', (string) aq_env('DB_PORT', '3306'));
define('DB_NAME', (string) aq_env('DB_NAME', 'ctdlgt_ai'));
define('DB_USERNAME', (string) aq_env('DB_USERNAME', 'root'));
define('DB_PASSWORD', (string) aq_env('DB_PASSWORD', ''));

/** Khởi tạo và tái sử dụng kết nối PDO tới CSDL MySQL/MariaDB (UTF8MB4). */
function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USERNAME, DB_PASSWORD, $options);
        $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        return $pdo;
    } catch (PDOException $e) {
        error_log('[AlgoQuest DB Error] ' . $e->getMessage());
        if (PHP_SAPI === 'cli') {
            throw new RuntimeException('Không thể kết nối cơ sở dữ liệu: ' . $e->getMessage());
        }
        http_response_code(503);
        echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><title>Lỗi kết nối CSDL – AlgoQuest</title></head>'
            . '<body style="font-family:Arial,sans-serif;background:#0d1117;color:#e6edf3;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;">'
            . '<div style="max-width:560px;background:#161b22;border:1px solid #30363d;border-radius:16px;padding:28px;">'
            . '<h2 style="margin-top:0;color:#0ea5e9;">Chưa kết nối được Cơ sở dữ liệu MySQL</h2>'
            . '<p style="color:#9aa6b8;line-height:1.6;">Hệ thống không thể kết nối tới database <code>' . htmlspecialchars(DB_NAME) . '</code> trên <code>' . htmlspecialchars(DB_HOST) . ':' . htmlspecialchars(DB_PORT) . '</code>.</p>'
            . '<ol style="color:#cbd5e1;line-height:1.8;">'
            . '<li>Mở <strong>XAMPP Control Panel</strong> và bấm <strong>Start MySQL</strong>.</li>'
            . '<li>Mở <strong>phpMyAdmin</strong> và import file <code>database/ctdlgt_ai.sql</code>.</li>'
            . '<li>Kiểm tra lại thông số kết nối trong <code>config/env.local.php</code>.</li>'
            . '</ol></div></body></html>';
        exit;
    }
}
