<?php
/**
 * Quản lý PHP Session, Ghi nhớ đăng nhập (Remember Me) và thiết bị đang đăng nhập.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('ALGOQUEST_SESSID');
    session_start();
}

function current_user(): ?array
{
    static $resolved = false;
    static $cachedUser = null;

    if ($resolved) {
        return $cachedUser;
    }
    $resolved = true;

    try {
        $pdo = get_db();
    } catch (Throwable $e) {
        return null;
    }

    // Kiểm tra session đang hoạt động
    if (!empty($_SESSION['user_id'])) {
        $sid = session_id();
        $stmt = $pdo->prepare('
            SELECT nd.*, vt.ma_vai_tro, vt.ten_vai_tro
            FROM nguoi_dung nd
            INNER JOIN vai_tro vt ON vt.id = nd.vai_tro_id
            LEFT JOIN phien_dang_nhap p ON p.nguoi_dung_id = nd.id AND p.ma_phien_php = ?
            WHERE nd.id = ? AND nd.trang_thai = "hoat_dong"
              AND (p.id IS NULL OR p.dang_hoat_dong = 1)
            LIMIT 1
        ');
        $stmt->execute([$sid, (int) $_SESSION['user_id']]);
        $user = $stmt->fetch();

        // Nếu phiên bị admin/user thu hồi từ "Đăng xuất tất cả thiết bị"
        $checkRevoked = $pdo->prepare('SELECT dang_hoat_dong FROM phien_dang_nhap WHERE ma_phien_php = ? AND nguoi_dung_id = ? LIMIT 1');
        $checkRevoked->execute([$sid, (int) $_SESSION['user_id']]);
        $revRow = $checkRevoked->fetch();

        if ($user && (!$revRow || (int) $revRow['dang_hoat_dong'] === 1)) {
            $pdo->prepare('UPDATE phien_dang_nhap SET hoat_dong_cuoi = NOW() WHERE ma_phien_php = ? AND nguoi_dung_id = ?')
                ->execute([$sid, (int) $user['id']]);
            $cachedUser = $user;
            return $cachedUser;
        }

        // Phiên bị khóa hoặc thu hồi -> xóa session
        unset($_SESSION['user_id'], $_SESSION['vai_tro']);
    }

    // Kiểm tra cookie Ghi nhớ đăng nhập
    $cookieVal = $_COOKIE['aq_remember'] ?? '';
    if ($cookieVal !== '' && str_contains($cookieVal, ':')) {
        [$userIdStr, $rawToken] = explode(':', $cookieVal, 2);
        $tokenHash = hash('sha256', $rawToken);
        $stmt = $pdo->prepare('
            SELECT nd.*, vt.ma_vai_tro, vt.ten_vai_tro, p.id AS phien_id
            FROM phien_dang_nhap p
            INNER JOIN nguoi_dung nd ON nd.id = p.nguoi_dung_id
            INNER JOIN vai_tro vt ON vt.id = nd.vai_tro_id
            WHERE p.nguoi_dung_id = ?
              AND p.token_ghi_nho = ?
              AND p.dang_hoat_dong = 1
              AND p.het_han_luc > NOW()
              AND nd.trang_thai = "hoat_dong"
            LIMIT 1
        ');
        $stmt->execute([(int) $userIdStr, $tokenHash]);
        $row = $stmt->fetch();
        if ($row) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $row['id'];
            $_SESSION['vai_tro'] = $row['ma_vai_tro'];
            $pdo->prepare('UPDATE phien_dang_nhap SET ma_phien_php = ?, hoat_dong_cuoi = NOW() WHERE id = ?')
                ->execute([session_id(), (int) $row['phien_id']]);
            $cachedUser = $row;
            return $cachedUser;
        }
        setcookie('aq_remember', '', time() - 3600, '/');
    }

    return null;
}

function khoi_tao_phien_nguoi_dung(PDO $pdo, array $user, bool $rememberMe = false): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['vai_tro'] = $user['ma_vai_tro'] ?? 'hoc_vien';

    $rememberHash = null;
    $expiresAt = null;
    if ($rememberMe) {
        $rawToken = bin2hex(random_bytes(32));
        $rememberHash = hash('sha256', $rawToken);
        $expiresAt = date('Y-m-d H:i:s', time() + 30 * 86400);
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie('aq_remember', $user['id'] . ':' . $rawToken, [
            'expires' => time() + 30 * 86400,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    $stmt = $pdo->prepare('
        INSERT INTO phien_dang_nhap (nguoi_dung_id, ma_phien_php, token_ghi_nho, ten_thiet_bi, dia_chi_ip, user_agent, dang_hoat_dong, het_han_luc)
        VALUES (?, ?, ?, ?, ?, ?, 1, ?)
    ');
    $stmt->execute([
        (int) $user['id'],
        session_id(),
        $rememberHash,
        get_device_label(),
        get_client_ip(),
        substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250),
        $expiresAt,
    ]);

    $pdo->prepare('UPDATE nguoi_dung SET lan_dang_nhap_cuoi = NOW() WHERE id = ?')
        ->execute([(int) $user['id']]);
}

function dang_xuat_hien_tai(): void
{
    try {
        $pdo = get_db();
        if (!empty($_SESSION['user_id'])) {
            $pdo->prepare('UPDATE phien_dang_nhap SET dang_hoat_dong = 0 WHERE ma_phien_php = ? AND nguoi_dung_id = ?')
                ->execute([session_id(), (int) $_SESSION['user_id']]);
        }
    } catch (Throwable $e) {
        // Bỏ qua lỗi DB khi logout
    }

    setcookie('aq_remember', '', time() - 3600, '/');
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
