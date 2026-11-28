<?php
/**
 * Các hàm tiện ích dùng chung toàn hệ thống AlgoQuest.
 */

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function json_response(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function redirect(string $path): never
{
    $target = str_starts_with($path, 'http') ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = [
        'type' => $type, // 'success' | 'error' | 'warning' | 'info'
        'message' => $message,
    ];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $flashes;
}

function get_client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

function get_device_label(): string
{
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Trình duyệt không xác định';
    $os = 'Khác';
    if (stripos($ua, 'Windows') !== false) $os = 'Windows';
    elseif (stripos($ua, 'Mac') !== false) $os = 'macOS';
    elseif (stripos($ua, 'Android') !== false) $os = 'Android';
    elseif (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false) $os = 'iOS';
    elseif (stripos($ua, 'Linux') !== false) $os = 'Linux';

    $browser = 'Browser';
    if (stripos($ua, 'Edg') !== false) $browser = 'Edge';
    elseif (stripos($ua, 'Chrome') !== false) $browser = 'Chrome';
    elseif (stripos($ua, 'Firefox') !== false) $browser = 'Firefox';
    elseif (stripos($ua, 'Safari') !== false) $browser = 'Safari';

    return "$browser trên $os";
}

function ghi_nhat_ky(PDO $pdo, ?int $userId, string $hanhDong, ?string $doiTuong = null, ?int $doiTuongId = null, ?string $moTa = null, string $mucDo = 'info'): void
{
    try {
        $stmt = $pdo->prepare('
            INSERT INTO nhat_ky_hoat_dong (nguoi_dung_id, hanh_dong, doi_tuong, doi_tuong_id, mo_ta, dia_chi_ip, user_agent, muc_do_log)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $userId,
            $hanhDong,
            $doiTuong,
            $doiTuongId,
            $moTa,
            get_client_ip(),
            substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250),
            $mucDo,
        ]);
    } catch (Throwable $e) {
        error_log('[AlgoQuest Log Error] ' . $e->getMessage());
    }
}

function tao_thong_bao(PDO $pdo, int $userId, string $loai, string $tieuDe, string $noiDung, ?string $duongDan = null): void
{
    try {
        $stmt = $pdo->prepare('
            INSERT INTO thong_bao (nguoi_dung_id, loai_thong_bao, tieu_de, noi_dung, duong_dan)
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([$userId, $loai, $tieuDe, $noiDung, $duongDan]);
    } catch (Throwable $e) {
        error_log('[AlgoQuest Notif Error] ' . $e->getMessage());
    }
}

function tinh_cap_do_tu_xp(int $xp): array
{
    $level = (int) floor(sqrt(max(0, $xp) / 50)) + 1;
    $xpMinLevel = 50 * (($level - 1) ** 2);
    $xpNextLevel = 50 * ($level ** 2);
    $span = max(1, $xpNextLevel - $xpMinLevel);
    $progress = (int) min(100, round((($xp - $xpMinLevel) / $span) * 100));

    $danhHieu = match (true) {
        $level >= 15 => 'Đại sư Thuật toán',
        $level >= 10 => 'Kiến trúc sư Dữ liệu',
        $level >= 7 => 'Chiến binh Big-O',
        $level >= 4 => 'Thợ săn Giải thuật',
        $level >= 2 => 'Người khám phá',
        default => 'Tân binh CTDL',
    };

    return [
        'cap_do' => $level,
        'danh_hieu' => $danhHieu,
        'xp_hien_tai' => $xp,
        'xp_can_tiep' => max(0, $xpNextLevel - $xp),
        'xp_muc_ke' => $xpNextLevel,
        'phan_tram' => $progress,
    ];
}

function thoi_gian_tuong_doi(?string $datetime): string
{
    if (!$datetime) return 'Chưa có';
    $ts = strtotime($datetime);
    if (!$ts) return $datetime;
    $diff = time() - $ts;
    if ($diff < 60) return 'Vừa xong';
    if ($diff < 3600) return floor($diff / 60) . ' phút trước';
    if ($diff < 86400) return floor($diff / 3600) . ' giờ trước';
    if ($diff < 2592000) return floor($diff / 86400) . ' ngày trước';
    return date('d/m/Y', $ts);
}

function get_cau_hinh(PDO $pdo, string $key, string $default = ''): string
{
    static $cache = [];
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    try {
        $stmt = $pdo->prepare('SELECT gia_tri FROM cau_hinh_he_thong WHERE khoa_cau_hinh = ? LIMIT 1');
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        $cache[$key] = ($val !== false && $val !== null) ? (string) $val : $default;
    } catch (Throwable $e) {
        $cache[$key] = $default;
    }
    return $cache[$key];
}
