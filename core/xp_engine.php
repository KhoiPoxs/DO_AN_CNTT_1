<?php
/**
 * Hệ thống Gamification: Cộng XP chống trùng lặp, tăng cấp, Streak, Nhiệm vụ, Thành tích & Cấp chứng chỉ.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/functions.php';

/** Cộng XP an toàn theo mã chống trùng lặp trong Transaction, tự động cập nhật cấp độ và nhiệm vụ nhận XP. */
function cong_xp_an_toan(PDO $pdo, int $userId, string $nguonXp, ?int $refId, string $maChongTrung, int $soXp, string $moTa): int
{
    if ($soXp <= 0) {
        return 0;
    }

    $inTx = $pdo->inTransaction();
    if (!$inTx) {
        $pdo->beginTransaction();
    }

    try {
        $stmt = $pdo->prepare('
            INSERT IGNORE INTO lich_su_xp (nguoi_dung_id, nguon_xp, tham_chieu_id, ma_chong_trung, so_xp, mo_ta)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([$userId, $nguonXp, $refId, $maChongTrung, $soXp, $moTa]);

        if ($stmt->rowCount() === 0) {
            if (!$inTx) $pdo->commit();
            return 0; // Đã cộng trước đó -> chống trùng lặp
        }

        $pdo->prepare('UPDATE nguoi_dung SET tong_xp = tong_xp + ? WHERE id = ?')->execute([$soXp, $userId]);

        $newXp = (int) $pdo->query("SELECT tong_xp FROM nguoi_dung WHERE id = $userId")->fetchColumn();
        $levelInfo = tinh_cap_do_tu_xp($newXp);
        $pdo->prepare('UPDATE nguoi_dung SET cap_do = ? WHERE id = ?')->execute([$levelInfo['cap_do'], $userId]);

        // Cập nhật nhiệm vụ nhận XP hôm nay
        cap_nhat_nhiem_vu($pdo, $userId, 'nhan_xp', $soXp);

        if (!$inTx) {
            $pdo->commit();
        }
        return $soXp;
    } catch (Throwable $e) {
        if (!$inTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[XP Engine Error] ' . $e->getMessage());
        return 0;
    }
}

/** Cập nhật chuỗi ngày học liên tiếp (Streak) của học viên dựa trên ngày học gần nhất. */
function cap_nhat_streak(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare('SELECT chuoi_ngay_hoc, ngay_hoc_gan_nhat FROM nguoi_dung WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!$row) return 0;

    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $lastDate = $row['ngay_hoc_gan_nhat'];
    $streak = (int) $row['chuoi_ngay_hoc'];

    if ($lastDate === $today) {
        return $streak;
    }

    $newStreak = ($lastDate === $yesterday) ? ($streak + 1) : 1;
    $pdo->prepare('UPDATE nguoi_dung SET chuoi_ngay_hoc = ?, ngay_hoc_gan_nhat = ? WHERE id = ?')
        ->execute([$newStreak, $today, $userId]);

    return $newStreak;
}

/** Cập nhật tiến độ nhiệm vụ hằng ngày/hằng tuần theo loại mục tiêu và tự động trao thưởng XP khi hoàn thành. */
function cap_nhat_nhiem_vu(PDO $pdo, int $userId, string $loaiMucTieu, int $giaTriThem = 1): void
{
    $missions = $pdo->prepare('SELECT * FROM nhiem_vu WHERE is_active = 1 AND loai_muc_tieu = ?');
    $missions->execute([$loaiMucTieu]);

    $todayKey = date('Y-m-d');
    $weekKey = date('o-\WW');

    foreach ($missions->fetchAll() as $m) {
        $ky = ($m['chu_ky'] === 'hang_tuan') ? $weekKey : $todayKey;
        $mid = (int) $m['id'];
        $target = (int) $m['gia_tri_muc_tieu'];

        $pdo->prepare('
            INSERT INTO tien_do_nhiem_vu (nguoi_dung_id, nhiem_vu_id, ky_ap_dung, gia_tri_hien_tai, da_hoan_thanh, da_nhan_thuong)
            VALUES (?, ?, ?, ?, ?, 0)
            ON DUPLICATE KEY UPDATE
                gia_tri_hien_tai = LEAST(?, gia_tri_hien_tai + ?),
                da_hoan_thanh = IF(LEAST(?, gia_tri_hien_tai + ?) >= ?, 1, da_hoan_thanh)
        ')->execute([
            $userId, $mid, $ky,
            min($target, $giaTriThem),
            $giaTriThem >= $target ? 1 : 0,
            $target, $giaTriThem,
            $target, $giaTriThem, $target,
        ]);

        // Tự động trao thưởng XP nhiệm vụ 1 lần nếu vừa đạt
        $chk = $pdo->prepare('SELECT id, da_hoan_thanh, da_nhan_thuong FROM tien_do_nhiem_vu WHERE nguoi_dung_id = ? AND nhiem_vu_id = ? AND ky_ap_dung = ?');
        $chk->execute([$userId, $mid, $ky]);
        $td = $chk->fetch();
        if ($td && (int) $td['da_hoan_thanh'] === 1 && (int) $td['da_nhan_thuong'] === 0) {
            $pdo->prepare('UPDATE tien_do_nhiem_vu SET da_nhan_thuong = 1 WHERE id = ?')->execute([(int) $td['id']]);
            cong_xp_an_toan($pdo, $userId, 'nhiem_vu', $mid, "NV_{$mid}_{$ky}", (int) $m['xp_thuong'], 'Hoàn thành nhiệm vụ: ' . $m['ten_nhiem_vu']);
        }
    }
}

/** Kiểm tra các điều kiện thành tích chưa mở khóa của học viên, tự động trao huy hiệu và thưởng XP. */
function kiem_tra_thanh_tich(PDO $pdo, int $userId): array
{
    $unlockedNew = [];
    $stmt = $pdo->prepare('
        SELECT tt.* FROM thanh_tich tt
        WHERE tt.id NOT IN (SELECT thanh_tich_id FROM nguoi_dung_thanh_tich WHERE nguoi_dung_id = ?)
    ');
    $stmt->execute([$userId]);
    $candidates = $stmt->fetchAll();
    if (!$candidates) return [];

    $user = $pdo->query("SELECT tong_xp, chuoi_ngay_hoc FROM nguoi_dung WHERE id = $userId")->fetch();
    $baiDaHoc = (int) $pdo->query("SELECT COUNT(*) FROM tien_do_hoc WHERE nguoi_dung_id = $userId AND da_hoan_thanh = 1")->fetchColumn();
    $chuongDaMo = (int) $pdo->query("SELECT COUNT(*) FROM mo_khoa_chuong WHERE nguoi_dung_id = $userId AND da_mo_khoa = 1")->fetchColumn();
    $chuongVuot = (int) $pdo->query("SELECT COUNT(*) FROM mo_khoa_chuong WHERE nguoi_dung_id = $userId AND da_vuot_qua = 1")->fetchColumn();
    $codingDat = (int) $pdo->query("SELECT COUNT(DISTINCT bai_tap_id) FROM bai_nop WHERE nguoi_dung_id = $userId AND trang_thai = 'dat'")->fetchColumn();
    $phongThi = (int) $pdo->query("SELECT COUNT(*) FROM thanh_vien_phong WHERE nguoi_dung_id = $userId AND da_nop_bai = 1")->fetchColumn();

    foreach ($candidates as $tt) {
        $val = (int) $tt['dieu_kien_gia_tri'];
        $pass = match ($tt['dieu_kien_loai']) {
            'bai_hoc' => $baiDaHoc >= $val,
            'chuong' => ($val >= 8 ? $chuongVuot >= 8 : $chuongDaMo >= $val),
            'streak' => (int) ($user['chuoi_ngay_hoc'] ?? 0) >= $val,
            'coding' => $codingDat >= $val,
            'phong_thi' => $phongThi >= $val,
            'xp' => (int) ($user['tong_xp'] ?? 0) >= $val,
            default => false,
        };

        if ($pass) {
            $ins = $pdo->prepare('INSERT IGNORE INTO nguoi_dung_thanh_tich (nguoi_dung_id, thanh_tich_id) VALUES (?, ?)');
            $ins->execute([$userId, (int) $tt['id']]);
            if ($ins->rowCount() > 0) {
                cong_xp_an_toan($pdo, $userId, 'thanh_tich', (int) $tt['id'], 'TT_' . $tt['id'], (int) $tt['xp_thuong'], 'Mở khóa huy hiệu: ' . $tt['ten_thanh_tich']);
                tao_thong_bao($pdo, $userId, 'thanh_tich', 'Mở khóa huy hiệu mới!', 'Bạn vừa đạt danh hiệu "' . $tt['ten_thanh_tich'] . '" (+' . $tt['xp_thuong'] . ' XP).', 'pages/thanh_tich/index.php');
                $unlockedNew[] = $tt;
            }
        }
    }

    return $unlockedNew;
}

/** Kiểm tra học viên đã vượt qua tất cả chương hoạt động chưa; nếu đủ điều kiện sẽ cấp Chứng chỉ kèm chữ ký HMAC. */
function kiem_tra_va_cap_chung_chi(PDO $pdo, int $userId): ?array
{
    $existing = $pdo->prepare('SELECT * FROM chung_chi WHERE nguoi_dung_id = ? LIMIT 1');
    $existing->execute([$userId]);
    $cert = $existing->fetch();
    if ($cert) {
        return $cert;
    }

    $tongChuong = (int) $pdo->query('SELECT COUNT(*) FROM chuong_hoc WHERE is_active = 1')->fetchColumn();
    $daVuotStmt = $pdo->prepare('
        SELECT COUNT(*) FROM mo_khoa_chuong mk
        INNER JOIN chuong_hoc ch ON ch.id = mk.chuong_id
        WHERE mk.nguoi_dung_id = ? AND mk.da_vuot_qua = 1 AND ch.is_active = 1
    ');
    $daVuotStmt->execute([$userId]);
    $daVuot = (int) $daVuotStmt->fetchColumn();

    if ($tongChuong === 0 || $daVuot < $tongChuong) {
        return null; // Chưa hoàn thành đủ các chương chính
    }

    $userStmt = $pdo->prepare('SELECT ho_ten FROM nguoi_dung WHERE id = ? LIMIT 1');
    $userStmt->execute([$userId]);
    $hoTen = (string) $userStmt->fetchColumn();

    $maChungChi = 'AQ-CERT-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
    $ngayCap = date('Y-m-d');
    $tenKhoaHoc = 'Cấu trúc dữ liệu và Giải thuật toàn diện (8 Chương)';
    $chuKySo = hash_hmac('sha256', "$userId|$maChungChi|$ngayCap|$hoTen", APP_SECRET);

    $ins = $pdo->prepare('
        INSERT IGNORE INTO chung_chi (nguoi_dung_id, ma_chung_chi, ho_ten_tren_chung_chi, ten_khoa_hoc, ngay_cap, chu_ky_so)
        VALUES (?, ?, ?, ?, ?, ?)
    ');
    $ins->execute([$userId, $maChungChi, $hoTen, $tenKhoaHoc, $ngayCap, $chuKySo]);

    tao_thong_bao($pdo, $userId, 'thanh_tich', 'Chúc mừng! Bạn đã nhận Chứng chỉ hoàn thành khóa học', 'Mã chứng chỉ của bạn là ' . $maChungChi . '. Hãy tải PDF hoặc chia sẻ ngay!', 'pages/chung_chi/index.php');

    $existing->execute([$userId]);
    return $existing->fetch() ?: null;
}
