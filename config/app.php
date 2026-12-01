<?php
/**
 * Cấu hình chung của ứng dụng AlgoQuest.
 * Nạp tự động file config/env.local.php (nếu có) và biến môi trường hệ thống.
 */

if (!function_exists('aq_env')) {
    /** Đọc và lưu cache mảng cấu hình từ file env.local.php (nếu tồn tại). */
    function aq_load_local_env(): array
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }
        $localFile = __DIR__ . '/env.local.php';
        if (is_file($localFile)) {
            $data = require $localFile;
            $cached = is_array($data) ? $data : [];
        } else {
            $cached = [];
        }
        return $cached;
    }

    /** Lấy giá trị biến cấu hình theo thứ tự ưu tiên: biến môi trường hệ thống -> env.local.php -> giá trị mặc định. */
    function aq_env(string $key, mixed $default = ''): mixed
    {
        $envVal = getenv($key);
        if ($envVal !== false && $envVal !== '') {
            return $envVal;
        }
        $local = aq_load_local_env();
        if (array_key_exists($key, $local) && $local[$key] !== '' && $local[$key] !== null) {
            return $local[$key];
        }
        return $default;
    }
}

define('APP_NAME', 'AlgoQuest');
define('APP_SLOGAN', 'Chinh phục Cấu trúc dữ liệu và Giải thuật');
define('APP_VERSION', '1.0.0');
define('APP_ROOT', dirname(__DIR__));
define('APP_SECRET', (string) aq_env('APP_SECRET', 'algoquest_dev_secret_change_me'));
define('APP_PASS_MIN_SCORE', 8.0); // Ngưỡng 8/10 để mở khóa chương tiếp theo

// Tự động tính đường dẫn gốc tương đối để chạy mượt trên cả XAMPP htdocs, php -S và hosting
if (!defined('BASE_URL')) {
    $customBase = trim((string) aq_env('APP_BASE_URL', ''));
    if ($customBase !== '') {
        define('BASE_URL', rtrim($customBase, '/'));
    } else {
        $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
        $appDir = str_replace('\\', '/', realpath(APP_ROOT) ?: '');
        if ($docRoot !== '' && str_starts_with(strtolower($appDir), strtolower($docRoot))) {
            $rel = substr($appDir, strlen($docRoot));
            define('BASE_URL', rtrim('/' . ltrim($rel, '/'), '/'));
        } else {
            define('BASE_URL', '');
        }
    }
}

if (!function_exists('url')) {
    /** Tạo đường dẫn tương đối hoàn chỉnh (gắn tiền tố BASE_URL) cho các route nội bộ. */
    function url(string $path = ''): string
    {
        $clean = ltrim($path, '/');
        if ($clean === '') {
            return BASE_URL === '' ? '/' : BASE_URL . '/';
        }
        return (BASE_URL === '' ? '' : BASE_URL) . '/' . $clean;
    }
}

if (!function_exists('full_url')) {
    /** Tạo URL đầy đủ (gồm giao thức http/https và tên miền) dùng cho email hoặc link chia sẻ. */
    function full_url(string $path = ''): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . url($path);
    }
}

date_default_timezone_set('Asia/Ho_Chi_Minh');
