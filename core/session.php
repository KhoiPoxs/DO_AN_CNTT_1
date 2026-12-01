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

/** Lấy thông tin người dùng đang đăng nhập từ Session hoặc cookie Remember Me (có kiểm tra thu hồi phiên). */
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

/** Đọc danh sách tài khoản đã từng đăng nhập từ cookie HttpOnly aq_saved_accounts. */
function aq_lay_tai_khoan_da_luu(): array
{
    $raw = $_COOKIE['aq_saved_accounts'] ?? '';
    if ($raw === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return [];
    }
    $clean = [];
    foreach ($decoded as $item) {
        if (!is_array($item) || empty($item['uid'])) {
            continue;
        }
        $uid = (int) $item['uid'];
        if ($uid <= 0) {
            continue;
        }
        $clean[$uid] = [
            'uid' => $uid,
            'tok' => is_string($item['tok'] ?? null) && $item['tok'] !== '' ? $item['tok'] : null,
            'last' => (int) ($item['last'] ?? time()),
        ];
    }
    return array_values($clean);
}

/** Ghi danh sách tài khoản đã từng đăng nhập vào cookie HttpOnly (tối đa 8 tài khoản, hiệu lực 30 ngày). */
function aq_ghi_cookie_tai_khoan_da_luu(array $items): void
{
    $items = array_slice(array_values($items), 0, 8);
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $val = json_encode($items, JSON_UNESCAPED_SLASHES);
    $_COOKIE['aq_saved_accounts'] = $val;
    setcookie('aq_saved_accounts', $val, [
        'expires' => time() + 30 * 86400,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/** Thêm hoặc cập nhật thông tin tài khoản vừa đăng nhập/đăng xuất vào danh sách chuyển tài khoản. */
function aq_luu_tai_khoan_da_dang_nhap(int $userId, ?string $switchToken): void
{
    $items = aq_lay_tai_khoan_da_luu();
    $filtered = array_values(array_filter($items, static fn($it) => (int) $it['uid'] !== $userId));
    array_unshift($filtered, [
        'uid' => $userId,
        'tok' => $switchToken,
        'last' => time(),
    ]);
    aq_ghi_cookie_tai_khoan_da_luu($filtered);
}

/** Gỡ một tài khoản khỏi danh sách đã lưu trên trình duyệt và trả về token chuyển đổi cũ (nếu có). */
function aq_xoa_tai_khoan_da_luu(int $userId): ?string
{
    $items = aq_lay_tai_khoan_da_luu();
    $removedToken = null;
    $kept = [];
    foreach ($items as $it) {
        if ((int) $it['uid'] === $userId) {
            $removedToken = $it['tok'] ?? null;
        } else {
            $kept[] = $it;
        }
    }
    aq_ghi_cookie_tai_khoan_da_luu($kept);
    return $removedToken;
}

/** Lấy danh sách hồ sơ các tài khoản đã từng đăng nhập trên trình duyệt để hiển thị mục Chuyển tài khoản. */
function aq_danh_sach_tai_khoan_chuyen(PDO $pdo, int $currentUid): array
{
    $items = aq_lay_tai_khoan_da_luu();
    $map = [];
    foreach ($items as $it) {
        $map[(int) $it['uid']] = $it;
    }
    if ($currentUid > 0 && !isset($map[$currentUid])) {
        $map[$currentUid] = ['uid' => $currentUid, 'tok' => null, 'last' => time()];
    }
    if (!$map) {
        return [];
    }

    $uids = array_keys($map);
    $inMarks = implode(',', array_fill(0, count($uids), '?'));
    $stmt = $pdo->prepare("
        SELECT nd.id, nd.ten_tai_khoan, nd.ho_ten, nd.email, nd.anh_dai_dien, nd.cap_do, nd.trang_thai, vt.ten_vai_tro
        FROM nguoi_dung nd
        INNER JOIN vai_tro vt ON vt.id = nd.vai_tro_id
        WHERE nd.id IN ($inMarks) AND nd.trang_thai = 'hoat_dong'
    ");
    $stmt->execute($uids);
    $rows = $stmt->fetchAll();

    $chkTok = $pdo->prepare('
        SELECT id FROM phien_dang_nhap
        WHERE nguoi_dung_id = ? AND token_ghi_nho = ? AND dang_hoat_dong = 1 AND het_han_luc > NOW()
        LIMIT 1
    ');

    $result = [];
    foreach ($rows as $r) {
        $id = (int) $r['id'];
        $meta = $map[$id] ?? ['tok' => null, 'last' => 0];
        $canQuick = false;
        if ($id !== $currentUid && !empty($meta['tok'])) {
            $chkTok->execute([$id, hash('sha256', (string) $meta['tok'])]);
            $canQuick = (bool) $chkTok->fetch();
        }
        $result[] = [
            'id' => $id,
            'ten_tai_khoan' => $r['ten_tai_khoan'],
            'ho_ten' => $r['ho_ten'],
            'email' => $r['email'],
            'anh_dai_dien' => $r['anh_dai_dien'],
            'cap_do' => (int) $r['cap_do'],
            'ten_vai_tro' => $r['ten_vai_tro'],
            'is_current' => ($id === $currentUid),
            'can_quick_switch' => $canQuick,
            'last' => (int) ($meta['last'] ?? 0),
        ];
    }

    usort($result, static function (array $a, array $b): int {
        if ($a['is_current'] !== $b['is_current']) {
            return $a['is_current'] ? -1 : 1;
        }
        return $b['last'] <=> $a['last'];
    });
    return $result;
}

/** Khởi tạo phiên đăng nhập mới, lưu thiết bị vào phien_dang_nhap và tạo cookie Ghi nhớ 30 ngày (nếu chọn). */
function khoi_tao_phien_nguoi_dung(PDO $pdo, array $user, bool $rememberMe = false): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['vai_tro'] = $user['ma_vai_tro'] ?? 'hoc_vien';

    $rawToken = bin2hex(random_bytes(32));
    $rememberHash = hash('sha256', $rawToken);
    $expiresAt = date('Y-m-d H:i:s', time() + 30 * 86400);
    if ($rememberMe) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie('aq_remember', $user['id'] . ':' . $rawToken, [
            'expires' => time() + 30 * 86400,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    aq_luu_tai_khoan_da_dang_nhap((int) $user['id'], $rawToken);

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

/** Đăng xuất phiên hiện tại, đánh dấu hết hiệu lực trong DB và xóa cookie phiên/Remember Me. */
function dang_xuat_hien_tai(): void
{
    try {
        $pdo = get_db();
        if (!empty($_SESSION['user_id'])) {
            $uid = (int) $_SESSION['user_id'];
            $pdo->prepare('UPDATE phien_dang_nhap SET dang_hoat_dong = 0 WHERE ma_phien_php = ? AND nguoi_dung_id = ?')
                ->execute([session_id(), $uid]);
            aq_luu_tai_khoan_da_dang_nhap($uid, null);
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
