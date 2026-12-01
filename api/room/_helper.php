<?php
/**
 * Các hàm dùng chung cho phân hệ Phòng thi đấu nhiều người.
 */

/**
 * Đảm bảo cột phong_thi.trang_thai hỗ trợ trạng thái 'da_dong'
 * kể cả khi DB hiện tại được import từ bản SQL cũ.
 */
function aq_ensure_room_schema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM phong_thi LIKE 'trang_thai'");
        $col = $stmt->fetch();
        if ($col && !str_contains((string) $col['Type'], 'da_dong')) {
            $pdo->exec("ALTER TABLE phong_thi MODIFY COLUMN trang_thai ENUM('cho','dang_thi','ket_thuc','da_dong') NOT NULL DEFAULT 'cho'");
        }
    } catch (Throwable $e) {
        error_log('[Room Schema Check] ' . $e->getMessage());
    }
}

/**
 * Lấy danh sách người chơi trong phòng theo thứ tự xếp hạng và cập nhật cột thu_hang.
 */
function aq_room_lay_va_cap_nhat_hang(PDO $pdo, int $roomId, bool $updateRank): array
{
    $pStmt = $pdo->prepare('
        SELECT tv.*, nd.ten_tai_khoan, nd.ho_ten, nd.anh_dai_dien, nd.cap_do
        FROM thanh_vien_phong tv
        INNER JOIN nguoi_dung nd ON nd.id = tv.nguoi_dung_id
        WHERE tv.phong_thi_id = ?
        ORDER BY tv.da_nop_bai DESC, tv.diem_so DESC, tv.thoi_gian_hoan_thanh_giay ASC, tv.tham_gia_luc ASC
    ');
    $pStmt->execute([$roomId]);
    $players = $pStmt->fetchAll();

    if ($updateRank && $players) {
        $updRank = $pdo->prepare('UPDATE thanh_vien_phong SET thu_hang = ? WHERE id = ?');
        foreach ($players as $idx => &$p) {
            $rank = $idx + 1;
            $p['thu_hang'] = $rank;
            $updRank->execute([$rank, (int) $p['id']]);
        }
        unset($p);
    }

    return $players;
}

/**
 * Nhãn hiển thị & class badge theo trạng thái phòng thi.
 */
function aq_room_status_meta(string $status): array
{
    return match ($status) {
        'cho' => ['label' => 'Đang chờ', 'badge' => 'badge-warning'],
        'dang_thi' => ['label' => 'Đang thi đấu', 'badge' => 'badge-info'],
        'ket_thuc' => ['label' => 'Đã kết thúc', 'badge' => 'badge-success'],
        'da_dong' => ['label' => 'Đã đóng', 'badge' => 'badge-danger'],
        default => ['label' => $status, 'badge' => ''],
    };
}
