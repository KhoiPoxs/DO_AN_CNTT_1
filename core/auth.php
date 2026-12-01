<?php
/**
 * Xử lý nghiệp vụ đăng ký, đăng nhập, chống brute-force, xác thực email và khôi phục mật khẩu.
 */

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/mail_helper.php';

/** Kiểm tra dữ liệu đầu vào, tạo tài khoản học viên mới, mở khóa Chương 1 và gửi mã OTP xác thực email. */
function dang_ky_tai_khoan(PDO $pdo, array $input): array
{
    if (get_cau_hinh($pdo, 'cho_phep_dang_ky', '1') !== '1') {
        return ['ok' => false, 'message' => 'Hệ thống đang tạm khóa đăng ký tài khoản mới.'];
    }

    $username = trim((string) ($input['ten_tai_khoan'] ?? ''));
    $hoTen = trim((string) ($input['ho_ten'] ?? ''));
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $password = (string) ($input['mat_khau'] ?? '');
    $confirm = (string) ($input['nhap_lai_mat_khau'] ?? '');
    $agree = !empty($input['dieu_khoan']);

    if (!$agree) {
        return ['ok' => false, 'message' => 'Bạn phải đồng ý với Điều khoản sử dụng.'];
    }
    if (!preg_match('/^[a-zA-Z0-9_]{4,30}$/', $username)) {
        return ['ok' => false, 'message' => 'Tên tài khoản chỉ gồm chữ, số, dấu gạch dưới (4-30 ký tự).'];
    }
    if (mb_strlen($hoTen) < 2 || mb_strlen($hoTen) > 100) {
        return ['ok' => false, 'message' => 'Họ và tên phải từ 2 đến 100 ký tự.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'message' => 'Địa chỉ email không hợp lệ.'];
    }
    if (!str_ends_with($email, '@gmail.com')) {
        return ['ok' => false, 'message' => 'Vui lòng sử dụng địa chỉ Email Gmail (@gmail.com) để đăng ký.'];
    }
    if (strlen($password) < 8) {
        return ['ok' => false, 'message' => 'Mật khẩu phải có ít nhất 8 ký tự.'];
    }
    if ($password !== $confirm) {
        return ['ok' => false, 'message' => 'Mật khẩu nhập lại không khớp.'];
    }

    $dup = $pdo->prepare('SELECT id FROM nguoi_dung WHERE ten_tai_khoan = ? OR email = ? LIMIT 1');
    $dup->execute([$username, $email]);
    if ($dup->fetch()) {
        return ['ok' => false, 'message' => 'Tên tài khoản hoặc Email đã được đăng ký trước đó.'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $verifyToken = null; // OTP sẽ được sinh & gửi sau khi tạo tài khoản
    $requireVerify = get_cau_hinh($pdo, 'yeu_cau_xac_thuc_email', '1') === '1';
    $status = $requireVerify ? 'cho_xac_thuc' : 'hoat_dong';
    $verifiedFlag = $requireVerify ? 0 : 1;

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('
            INSERT INTO nguoi_dung (vai_tro_id, ten_tai_khoan, ho_ten, email, mat_khau_hash, da_xac_thuc_email, ma_xac_thuc_email, han_xac_thuc_email, trang_thai, cai_dat_thong_bao)
            VALUES (2, ?, ?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR), ?, ?)
        ');
        $stmt->execute([
            $username,
            $hoTen,
            $email,
            $hash,
            $verifiedFlag,
            $verifyToken,
            $status,
            json_encode(['hoc_tap' => true, 'nhac_nho' => true, 'thanh_tich' => true, 'thi_dau' => true, 'he_thong' => true]),
        ]);
        $newId = (int) $pdo->lastInsertId();

        // Mở khóa Chương 1 mặc định
        $pdo->prepare('INSERT IGNORE INTO mo_khoa_chuong (nguoi_dung_id, chuong_id, da_mo_khoa, mo_khoa_luc) VALUES (?, 1, 1, NOW())')
            ->execute([$newId]);

        ghi_nhat_ky($pdo, $newId, 'dang_ky', 'nguoi_dung', $newId, 'Đăng ký tài khoản mới');
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['ok' => false, 'message' => 'Không thể tạo tài khoản: ' . $e->getMessage()];
    }

    if (!$requireVerify) {
        return ['ok' => true, 'need_verify' => false, 'message' => 'Đăng ký thành công! Bạn có thể đăng nhập ngay.'];
    }

    $mailRes = aq_gui_otp_dang_ky($pdo, $newId, $email, $hoTen);
    if ($mailRes['ok']) {
        return ['ok' => true, 'need_verify' => true, 'email' => $email, 'message' => 'Đăng ký thành công! Mã OTP 6 số đã được gửi tới ' . $email . '. Hãy nhập mã để kích hoạt tài khoản.'];
    }

    // Nếu gửi mail thất bại, thông báo rõ ràng (không giả vờ đã gửi) - người dùng có thể bấm "Gửi lại mã"
    return [
        'ok' => true,
        'need_verify' => true,
        'email' => $email,
        'smtp_missing' => !$mailRes['configured'],
        'message' => 'Tài khoản đã được tạo nhưng chưa gửi được mã OTP (' . $mailRes['message'] . '). Bạn có thể bấm "Gửi lại mã" hoặc nhờ Quản trị viên kích hoạt tài khoản.',
    ];
}

// ============================================================================
// OTP (mã 6 số) cho xác thực đăng ký và khôi phục mật khẩu
// ============================================================================
const AQ_OTP_TTL_MINUTES = 10;
const AQ_OTP_MAX_ATTEMPTS = 5;
const AQ_OTP_RESEND_SECONDS = 60;
const AQ_OTP_MAX_UNUSED_SENDS = 5;
const AQ_OTP_SPAM_BLOCK_HOURS = 24;

/** Đảm bảo bảng otp_rate_limits tồn tại trong CSDL để lưu giới hạn gửi OTP 60s và chặn spam 24 giờ. */
function aq_ensure_otp_rate_limit_table(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    try {
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS `otp_rate_limits` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `pham_vi` VARCHAR(30) NOT NULL,
              `email` VARCHAR(160) NOT NULL,
              `so_lan_gui_chua_dung` INT UNSIGNED NOT NULL DEFAULT 0,
              `lan_gui_cuoi` DATETIME DEFAULT NULL,
              `chan_den_luc` DATETIME DEFAULT NULL,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_otp_limit_scope_email` (`pham_vi`, `email`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ');
    } catch (Throwable $e) {
        error_log('[OTP Rate Limit Schema] ' . $e->getMessage());
    }
}

/** Định dạng khoảng thời gian giây sang chuỗi tiếng Việt dễ đọc (giờ, phút, giây). */
function aq_otp_format_thoi_gian(int $seconds): string
{
    $seconds = max(0, $seconds);
    if ($seconds >= 3600) {
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        return $m > 0 ? "$h giờ $m phút" : "$h giờ";
    }
    if ($seconds >= 60) {
        $m = intdiv($seconds, 60);
        $s = $seconds % 60;
        return $s > 0 ? "$m phút $s giây" : "$m phút";
    }
    return "$seconds giây";
}

/** Sinh ngẫu nhiên mã OTP gồm 6 chữ số bảo mật bằng random_int. */
function aq_tao_otp(): string
{
    return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

/** Băm mã OTP theo email và mục đích bằng HMAC-SHA256 để không lưu mã gốc trong CSDL. */
function aq_otp_hash(string $email, string $purpose, string $otp): string
{
    return hash_hmac('sha256', strtolower($email) . '|' . $purpose . '|' . $otp, APP_SECRET);
}

/** Tạo nội dung HTML mẫu email chứa mã OTP 6 số gửi cho người dùng. */
function aq_otp_email_html(string $hoTen, string $tieuDe, string $loiNhan, string $otp): string
{
    return "<div style='font-family:Arial,sans-serif;max-width:560px;margin:auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;'>
        <h2 style='color:#5865f2;margin-top:0;'>" . e($tieuDe) . "</h2>
        <p>Xin chào <strong>" . e($hoTen) . "</strong>,</p>
        <p>" . e($loiNhan) . "</p>
        <p style='text-align:center;margin:24px 0;'><span style='display:inline-block;background:#f1f5f9;color:#0f172a;padding:14px 28px;border-radius:10px;font-size:32px;font-weight:bold;letter-spacing:8px;'>" . e($otp) . "</span></p>
        <p style='font-size:13px;color:#64748b;'>Mã có hiệu lực trong " . AQ_OTP_TTL_MINUTES . " phút. Tuyệt đối không chia sẻ mã này cho bất kỳ ai, kể cả nhân viên AlgoQuest. Nếu bạn không thực hiện yêu cầu, hãy bỏ qua email này.</p>
    </div>";
}

/** Lấy trạng thái giới hạn gửi OTP hiện tại (thời gian chờ 60s, số lần gửi chưa dùng và khóa 24h) từ CSDL. */
function aq_otp_trang_thai_gui(PDO $pdo, string $scope, string $email): array
{
    $email = strtolower(trim($email));
    $state = [
        'cooldown_seconds' => 0,
        'blocked' => false,
        'block_seconds' => 0,
        'unused_count' => 0,
        'max_unused' => AQ_OTP_MAX_UNUSED_SENDS,
    ];
    if ($email === '') {
        return $state;
    }

    aq_ensure_otp_rate_limit_table($pdo);
    $stmt = $pdo->prepare('SELECT * FROM otp_rate_limits WHERE pham_vi = ? AND email = ? LIMIT 1');
    $stmt->execute([$scope, $email]);
    $row = $stmt->fetch();

    $now = time();
    if ($row) {
        if (!empty($row['chan_den_luc'])) {
            $blockUntil = (int) strtotime((string) $row['chan_den_luc']);
            if ($blockUntil > $now) {
                $state['blocked'] = true;
                $state['block_seconds'] = $blockUntil - $now;
                $state['unused_count'] = (int) $row['so_lan_gui_chua_dung'];
                return $state;
            }
            // Hết hạn chặn 24 giờ -> tự động mở khóa và đặt lại bộ đếm
            $pdo->prepare('UPDATE otp_rate_limits SET so_lan_gui_chua_dung = 0, chan_den_luc = NULL, lan_gui_cuoi = NULL WHERE id = ?')
                ->execute([(int) $row['id']]);
            return $state;
        }

        $state['unused_count'] = (int) $row['so_lan_gui_chua_dung'];
        if (!empty($row['lan_gui_cuoi'])) {
            $lastSent = (int) strtotime((string) $row['lan_gui_cuoi']);
            $state['cooldown_seconds'] = max(0, $lastSent + AQ_OTP_RESEND_SECONDS - $now);
        }
    }

    $sessKey = $scope . '|' . $email;
    $sessLast = (int) ($_SESSION['otp_sent_at'][$sessKey] ?? 0);
    $sessCooldown = max(0, $sessLast + AQ_OTP_RESEND_SECONDS - $now);
    if ($sessCooldown > $state['cooldown_seconds']) {
        $state['cooldown_seconds'] = $sessCooldown;
    }

    return $state;
}

/** Kiểm tra ràng buộc gửi OTP (khóa 24h nếu đã gửi quá 5 lần chưa dùng mã, hoặc chờ đủ 60s giữa 2 lần gửi). */
function aq_otp_kiem_tra_truoc_gui(PDO $pdo, string $scope, string $email, ?int $userId = null): array
{
    $email = strtolower(trim($email));
    $state = aq_otp_trang_thai_gui($pdo, $scope, $email);

    if ($state['blocked']) {
        $conLai = aq_otp_format_thoi_gian((int) $state['block_seconds']);
        return [
            'ok' => false,
            'blocked' => true,
            'message' => "Email này đang bị tạm chặn gửi OTP trong 24 giờ do gửi liên tiếp quá " . AQ_OTP_MAX_UNUSED_SENDS . " lần mà không sử dụng mã. Vui lòng thử lại sau $conLai.",
        ];
    }

    if ((int) $state['cooldown_seconds'] > 0) {
        $cho = (int) $state['cooldown_seconds'];
        return [
            'ok' => false,
            'cooldown' => $cho,
            'message' => "Chỉ được gửi lại OTP sau mỗi " . AQ_OTP_RESEND_SECONDS . " giây. Vui lòng đợi $cho giây nữa.",
        ];
    }

    if ((int) $state['unused_count'] >= AQ_OTP_MAX_UNUSED_SENDS) {
        aq_ensure_otp_rate_limit_table($pdo);
        $blockUntil = date('Y-m-d H:i:s', time() + AQ_OTP_SPAM_BLOCK_HOURS * 3600);
        $pdo->prepare('
            INSERT INTO otp_rate_limits (pham_vi, email, so_lan_gui_chua_dung, chan_den_luc)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE chan_den_luc = VALUES(chan_den_luc), updated_at = NOW()
        ')->execute([$scope, $email, (int) $state['unused_count'], $blockUntil]);
        ghi_nhat_ky($pdo, $userId, 'chan_spam_otp_24h', 'otp_rate_limits', $userId, "Chặn gửi OTP 24 giờ ($scope) do gửi quá " . AQ_OTP_MAX_UNUSED_SENDS . " lần không dùng mã: $email", 'security');

        return [
            'ok' => false,
            'blocked' => true,
            'message' => 'Bạn đã gửi OTP liên tục quá ' . AQ_OTP_MAX_UNUSED_SENDS . ' lần mà không sử dụng mã. Chức năng gửi OTP cho email này đã bị chặn trong 24 giờ.',
        ];
    }

    return ['ok' => true, 'state' => $state];
}

/** Ghi nhận 1 lần gửi OTP thành công vào CSDL và Session để tính thời gian chờ 60s và đếm spam chưa sử dụng. */
function aq_otp_danh_dau_da_gui(PDO $pdo, string $scope, string $email): void
{
    $email = strtolower(trim($email));
    aq_ensure_otp_rate_limit_table($pdo);
    $nowStr = date('Y-m-d H:i:s');
    $pdo->prepare('
        INSERT INTO otp_rate_limits (pham_vi, email, so_lan_gui_chua_dung, lan_gui_cuoi, chan_den_luc)
        VALUES (?, ?, 1, ?, NULL)
        ON DUPLICATE KEY UPDATE
            so_lan_gui_chua_dung = so_lan_gui_chua_dung + 1,
            lan_gui_cuoi = VALUES(lan_gui_cuoi),
            chan_den_luc = NULL,
            updated_at = NOW()
    ')->execute([$scope, $email, $nowStr]);
    $_SESSION['otp_sent_at'][$scope . '|' . $email] = time();
}

/** Đặt lại bộ đếm số lần gửi OTP chưa sử dụng và gỡ khóa khi người dùng đã nhập và dùng đúng mã OTP. */
function aq_otp_dat_lai_gioi_han_gui(PDO $pdo, string $scope, string $email): void
{
    $email = strtolower(trim($email));
    aq_ensure_otp_rate_limit_table($pdo);
    $pdo->prepare('UPDATE otp_rate_limits SET so_lan_gui_chua_dung = 0, chan_den_luc = NULL WHERE pham_vi = ? AND email = ?')
        ->execute([$scope, $email]);
    unset($_SESSION['otp_sent_at'][$scope . '|' . $email]);
}

/** Ghi nhận 1 lần nhập sai; trả về true nếu đã vượt giới hạn (cần hủy mã). */
function aq_otp_ghi_nhan_sai(string $scope, string $email): bool
{
    $key = $scope . '|' . strtolower($email);
    $_SESSION['otp_fail'][$key] = (int) ($_SESSION['otp_fail'][$key] ?? 0) + 1;
    return $_SESSION['otp_fail'][$key] >= AQ_OTP_MAX_ATTEMPTS;
}

/** Xóa bộ đếm số lần nhập sai OTP sau khi xác thực thành công hoặc cấp mã mới. */
function aq_otp_reset_sai(string $scope, string $email): void
{
    unset($_SESSION['otp_fail'][$scope . '|' . strtolower($email)]);
}

/** Tạo mã OTP đăng ký mới, kiểm tra giới hạn gửi, lưu bản băm vào DB và gửi email tới người dùng. */
function aq_gui_otp_dang_ky(PDO $pdo, int $userId, string $email, string $hoTen): array
{
    $chk = aq_otp_kiem_tra_truoc_gui($pdo, 'register', $email, $userId);
    if (!$chk['ok']) {
        return ['ok' => false, 'configured' => true, 'blocked' => !empty($chk['blocked']), 'message' => $chk['message']];
    }

    $otp = aq_tao_otp();
    $pdo->prepare('UPDATE nguoi_dung SET ma_xac_thuc_email = ?, han_xac_thuc_email = DATE_ADD(NOW(), INTERVAL ' . AQ_OTP_TTL_MINUTES . ' MINUTE) WHERE id = ?')
        ->execute([aq_otp_hash($email, 'register', $otp), $userId]);
    aq_otp_reset_sai('register', $email);

    $html = aq_otp_email_html($hoTen, 'Xác thực tài khoản AlgoQuest', 'Mã OTP để kích hoạt tài khoản học tập của bạn là:', $otp);
    $res = gui_email_smtp($email, $hoTen, '[AlgoQuest] Mã OTP xác thực đăng ký: ' . $otp, $html);
    if ($res['ok']) {
        aq_otp_danh_dau_da_gui($pdo, 'register', $email);
    }
    return $res;
}

/** Gửi lại OTP đăng ký cho tài khoản đang chờ xác thực. */
function aq_gui_lai_otp_dang_ky(PDO $pdo, string $email): array
{
    $email = strtolower(trim($email));
    $stmt = $pdo->prepare("SELECT id, ho_ten FROM nguoi_dung WHERE email = ? AND da_xac_thuc_email = 0 AND trang_thai = 'cho_xac_thuc' LIMIT 1");
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if (!$u) {
        return ['ok' => false, 'message' => 'Không có tài khoản nào đang chờ xác thực với email này.'];
    }
    $chk = aq_otp_kiem_tra_truoc_gui($pdo, 'register', $email, (int) $u['id']);
    if (!$chk['ok']) {
        return $chk;
    }
    $res = aq_gui_otp_dang_ky($pdo, (int) $u['id'], $email, $u['ho_ten']);
    if ($res['ok']) {
        $st = aq_otp_trang_thai_gui($pdo, 'register', $email);
        $warn = ((int) $st['unused_count'] >= AQ_OTP_MAX_UNUSED_SENDS)
            ? ' (Đây là lần gửi thứ ' . AQ_OTP_MAX_UNUSED_SENDS . '/' . AQ_OTP_MAX_UNUSED_SENDS . ' liên tiếp chưa dùng mã; nếu tiếp tục gửi mà không dùng mã sẽ bị chặn 24 giờ).'
            : '';
        return ['ok' => true, 'message' => 'Đã gửi lại mã OTP mới tới ' . $email . '.' . $warn];
    }
    return ['ok' => false, 'message' => 'Không thể gửi email: ' . $res['message']];
}

/** Kiểm tra OTP đăng ký, đặt lại bộ đếm spam và kích hoạt tài khoản. */
function aq_xac_thuc_otp_dang_ky(PDO $pdo, string $email, string $otp): array
{
    $email = strtolower(trim($email));
    $otp = preg_replace('/\D/', '', $otp);
    if (strlen($otp) !== 6) {
        return ['ok' => false, 'message' => 'Mã OTP gồm đúng 6 chữ số.'];
    }
    $stmt = $pdo->prepare("SELECT id, ma_xac_thuc_email, han_xac_thuc_email FROM nguoi_dung WHERE email = ? AND da_xac_thuc_email = 0 AND trang_thai = 'cho_xac_thuc' LIMIT 1");
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if (!$u || empty($u['ma_xac_thuc_email'])) {
        return ['ok' => false, 'message' => 'Mã OTP không còn hiệu lực. Hãy bấm "Gửi lại mã".'];
    }
    if (empty($u['han_xac_thuc_email']) || strtotime($u['han_xac_thuc_email']) < time()) {
        return ['ok' => false, 'message' => 'Mã OTP đã hết hạn. Hãy bấm "Gửi lại mã".'];
    }
    if (!hash_equals((string) $u['ma_xac_thuc_email'], aq_otp_hash($email, 'register', $otp))) {
        if (aq_otp_ghi_nhan_sai('register', $email)) {
            $pdo->prepare('UPDATE nguoi_dung SET ma_xac_thuc_email = NULL, han_xac_thuc_email = NULL WHERE id = ?')->execute([(int) $u['id']]);
            return ['ok' => false, 'message' => 'Bạn đã nhập sai quá ' . AQ_OTP_MAX_ATTEMPTS . ' lần. Mã đã bị hủy, hãy bấm "Gửi lại mã".'];
        }
        return ['ok' => false, 'message' => 'Mã OTP không chính xác.'];
    }
    $pdo->prepare("UPDATE nguoi_dung SET da_xac_thuc_email = 1, trang_thai = 'hoat_dong', ma_xac_thuc_email = NULL, han_xac_thuc_email = NULL WHERE id = ?")
        ->execute([(int) $u['id']]);
    aq_otp_reset_sai('register', $email);
    aq_otp_dat_lai_gioi_han_gui($pdo, 'register', $email);
    ghi_nhat_ky($pdo, (int) $u['id'], 'xac_thuc_email', 'nguoi_dung', (int) $u['id'], 'Kích hoạt tài khoản bằng OTP email');
    return ['ok' => true, 'message' => 'Xác thực email thành công! Bạn có thể đăng nhập ngay bây giờ.'];
}

/** Xác thực thông tin đăng nhập, chống brute-force khóa tạm 15 phút và khởi tạo phiên người dùng. */
function dang_nhap_tai_khoan(PDO $pdo, string $identifier, string $password, bool $rememberMe = false): array
{
    $identifier = trim($identifier);
    if ($identifier === '' || $password === '') {
        return ['ok' => false, 'message' => 'Vui lòng nhập đầy đủ tài khoản/email và mật khẩu.'];
    }

    $stmt = $pdo->prepare('
        SELECT nd.*, vt.ma_vai_tro, vt.ten_vai_tro
        FROM nguoi_dung nd
        INNER JOIN vai_tro vt ON vt.id = nd.vai_tro_id
        WHERE nd.ten_tai_khoan = ? OR nd.email = ?
        LIMIT 1
    ');
    $stmt->execute([$identifier, strtolower($identifier)]);
    $user = $stmt->fetch();

    if (!$user) {
        return ['ok' => false, 'message' => 'Tài khoản hoặc mật khẩu không chính xác.'];
    }

    if ($user['trang_thai'] === 'bi_khoa') {
        return ['ok' => false, 'message' => 'Tài khoản của bạn đã bị quản trị viên khóa. Vui lòng liên hệ hỗ trợ.'];
    }

    if (!empty($user['khoa_den_luc']) && strtotime($user['khoa_den_luc']) > time()) {
        $conLai = ceil((strtotime($user['khoa_den_luc']) - time()) / 60);
        return ['ok' => false, 'message' => "Tài khoản đang bị tạm khóa do nhập sai mật khẩu nhiều lần. Vui lòng thử lại sau $conLai phút."];
    }

    if (empty($user['mat_khau_hash']) || !password_verify($password, $user['mat_khau_hash'])) {
        $soLanSai = (int) $user['so_lan_dang_nhap_sai'] + 1;
        $khoaDen = null;
        if ($soLanSai >= 5) {
            $khoaDen = date('Y-m-d H:i:s', time() + 15 * 60);
            ghi_nhat_ky($pdo, (int) $user['id'], 'khoa_tam_dang_nhap', 'nguoi_dung', (int) $user['id'], 'Nhập sai mật khẩu 5 lần liên tiếp', 'security');
        }
        $pdo->prepare('UPDATE nguoi_dung SET so_lan_dang_nhap_sai = ?, khoa_den_luc = ? WHERE id = ?')
            ->execute([$soLanSai, $khoaDen, (int) $user['id']]);
        return ['ok' => false, 'message' => 'Tài khoản hoặc mật khẩu không chính xác.'];
    }

    if ($user['trang_thai'] === 'cho_xac_thuc' || (int) $user['da_xac_thuc_email'] === 0) {
        return ['ok' => false, 'message' => 'Tài khoản chưa xác thực Email. Vui lòng kiểm tra Gmail của bạn hoặc liên hệ Admin.'];
    }

    // Đặt lại bộ đếm sai
    $pdo->prepare('UPDATE nguoi_dung SET so_lan_dang_nhap_sai = 0, khoa_den_luc = NULL WHERE id = ?')
        ->execute([(int) $user['id']]);

    khoi_tao_phien_nguoi_dung($pdo, $user, $rememberMe);
    ghi_nhat_ky($pdo, (int) $user['id'], 'dang_nhap', 'nguoi_dung', (int) $user['id'], 'Đăng nhập thành công');

    return ['ok' => true, 'user' => $user];
}

/** Tạo và gửi mã OTP 6 số qua SMTP để người dùng đặt lại mật khẩu khi quên (giới hạn 60s và chặn 24h nếu spam quá 5 lần chưa dùng). */
function gui_yeu_cau_khoi_phuc_mat_khau(PDO $pdo, string $email): array
{
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'message' => 'Vui lòng nhập email hợp lệ.'];
    }

    $stmt = $pdo->prepare('SELECT id, ho_ten, email, trang_thai FROM nguoi_dung WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        return ['ok' => false, 'message' => 'Không tìm thấy tài khoản nào liên kết với email này.'];
    }

    $chk = aq_otp_kiem_tra_truoc_gui($pdo, 'reset', $email, (int) $user['id']);
    if (!$chk['ok']) {
        return $chk;
    }

    $otp = aq_tao_otp();
    unset($_SESSION['reset_otp_verified']);
    $pdo->prepare('UPDATE nguoi_dung SET ma_khoi_phuc_mk = ?, han_khoi_phuc_mk = DATE_ADD(NOW(), INTERVAL ' . AQ_OTP_TTL_MINUTES . ' MINUTE) WHERE id = ?')
        ->execute([aq_otp_hash($email, 'reset', $otp), (int) $user['id']]);
    aq_otp_reset_sai('reset', $email);

    $html = aq_otp_email_html($user['ho_ten'], 'Khôi phục mật khẩu AlgoQuest', 'Mã OTP để đặt lại mật khẩu tài khoản của bạn là:', $otp);
    $mailRes = gui_email_smtp($user['email'], $user['ho_ten'], '[AlgoQuest] Mã OTP khôi phục mật khẩu: ' . $otp, $html);
    if ($mailRes['ok']) {
        aq_otp_danh_dau_da_gui($pdo, 'reset', $email);
        $st = aq_otp_trang_thai_gui($pdo, 'reset', $email);
        $warn = ((int) $st['unused_count'] >= AQ_OTP_MAX_UNUSED_SENDS)
            ? ' (Đây là lần gửi thứ ' . AQ_OTP_MAX_UNUSED_SENDS . '/' . AQ_OTP_MAX_UNUSED_SENDS . ' liên tiếp chưa dùng mã; nếu tiếp tục gửi mà không dùng mã sẽ bị chặn 24 giờ).'
            : '';
        return ['ok' => true, 'email' => $email, 'message' => 'Đã gửi mã OTP 6 số tới ' . $email . '. Vui lòng kiểm tra hộp thư (kể cả mục Spam).' . $warn];
    }
    return ['ok' => false, 'message' => 'Không thể gửi email khôi phục: ' . $mailRes['message']];
}

/** Kiểm tra mã OTP khôi phục mật khẩu; nếu đúng sẽ cấp quyền đặt mật khẩu mới một lần trong Session và DB. */
function aq_xac_thuc_otp_khoi_phuc(PDO $pdo, string $email, string $otp): array
{
    $email = strtolower(trim($email));
    $otp = preg_replace('/\D/', '', $otp);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'message' => 'Địa chỉ email không hợp lệ.'];
    }
    if (strlen($otp) !== 6) {
        return ['ok' => false, 'message' => 'Mã OTP gồm đúng 6 chữ số.'];
    }

    $stmt = $pdo->prepare('SELECT id, ma_khoi_phuc_mk, han_khoi_phuc_mk FROM nguoi_dung WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if (!$u || empty($u['ma_khoi_phuc_mk'])) {
        return ['ok' => false, 'message' => 'Mã OTP không còn hiệu lực. Hãy yêu cầu gửi mã mới.'];
    }
    if (empty($u['han_khoi_phuc_mk']) || strtotime($u['han_khoi_phuc_mk']) < time()) {
        return ['ok' => false, 'message' => 'Mã OTP đã hết hạn. Hãy yêu cầu gửi mã mới.'];
    }
    if (!hash_equals((string) $u['ma_khoi_phuc_mk'], aq_otp_hash($email, 'reset', $otp))) {
        if (aq_otp_ghi_nhan_sai('reset', $email)) {
            $pdo->prepare('UPDATE nguoi_dung SET ma_khoi_phuc_mk = NULL, han_khoi_phuc_mk = NULL WHERE id = ?')->execute([(int) $u['id']]);
            return ['ok' => false, 'message' => 'Bạn đã nhập sai quá ' . AQ_OTP_MAX_ATTEMPTS . ' lần. Mã đã bị hủy, hãy yêu cầu mã mới.'];
        }
        return ['ok' => false, 'message' => 'Mã OTP không chính xác.'];
    }

    // Cấp mã xác nhận một lần cho bước nhập mật khẩu mới (hiệu lực 10 phút)
    $grantToken = bin2hex(random_bytes(24));
    $grantHash = hash_hmac('sha256', 'grant|' . $email . '|' . $grantToken, APP_SECRET);
    $pdo->prepare('UPDATE nguoi_dung SET ma_khoi_phuc_mk = ?, han_khoi_phuc_mk = DATE_ADD(NOW(), INTERVAL 10 MINUTE) WHERE id = ?')
        ->execute([$grantHash, (int) $u['id']]);
    aq_otp_reset_sai('reset', $email);
    aq_otp_dat_lai_gioi_han_gui($pdo, 'reset', $email);

    $_SESSION['reset_otp_verified'] = [
        'email' => $email,
        'grant' => $grantToken,
        'expires' => time() + 600,
    ];

    return ['ok' => true, 'email' => $email, 'message' => 'Xác thực OTP thành công! Bây giờ bạn có thể nhập mật khẩu mới.'];
}

/** Kiểm tra phiên hiện tại có quyền hợp lệ (đã nhập đúng OTP trước đó) để đổi mật khẩu cho email hay không. */
function aq_kiem_tra_quyen_dat_lai_mk(PDO $pdo, string $email): bool
{
    $email = strtolower(trim($email));
    $sess = $_SESSION['reset_otp_verified'] ?? null;
    if (!is_array($sess) || ($sess['email'] ?? '') !== $email || (int) ($sess['expires'] ?? 0) < time() || empty($sess['grant'])) {
        return false;
    }
    $stmt = $pdo->prepare('SELECT ma_khoi_phuc_mk, han_khoi_phuc_mk FROM nguoi_dung WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if (!$u || empty($u['ma_khoi_phuc_mk']) || empty($u['han_khoi_phuc_mk']) || strtotime($u['han_khoi_phuc_mk']) < time()) {
        return false;
    }
    $expectedHash = hash_hmac('sha256', 'grant|' . $email . '|' . $sess['grant'], APP_SECRET);
    return hash_equals((string) $u['ma_khoi_phuc_mk'], $expectedHash);
}

/** Đặt lại mật khẩu mới sau khi người dùng đã xác thực thành công mã OTP khôi phục. */
function aq_dat_lai_mat_khau_bang_otp(PDO $pdo, string $email, string $p1, string $p2): array
{
    $email = strtolower(trim($email));
    if (!aq_kiem_tra_quyen_dat_lai_mk($pdo, $email)) {
        unset($_SESSION['reset_otp_verified']);
        return ['ok' => false, 'expired' => true, 'message' => 'Phiên xác thực OTP không hợp lệ hoặc đã hết hạn. Vui lòng thực hiện lại.'];
    }
    if (strlen($p1) < 8) {
        return ['ok' => false, 'message' => 'Mật khẩu mới phải từ 8 ký tự trở lên.'];
    }
    if ($p1 !== $p2) {
        return ['ok' => false, 'message' => 'Mật khẩu nhập lại không khớp.'];
    }

    $stmt = $pdo->prepare('SELECT id FROM nguoi_dung WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if (!$u) {
        return ['ok' => false, 'expired' => true, 'message' => 'Không tìm thấy tài khoản.'];
    }

    $pdo->prepare('UPDATE nguoi_dung SET mat_khau_hash = ?, ma_khoi_phuc_mk = NULL, han_khoi_phuc_mk = NULL, so_lan_dang_nhap_sai = 0, khoa_den_luc = NULL WHERE id = ?')
        ->execute([password_hash($p1, PASSWORD_DEFAULT), (int) $u['id']]);
    $pdo->prepare('UPDATE phien_dang_nhap SET dang_hoat_dong = 0 WHERE nguoi_dung_id = ?')->execute([(int) $u['id']]);
    unset($_SESSION['reset_otp_verified']);
    ghi_nhat_ky($pdo, (int) $u['id'], 'dat_lai_mat_khau', 'nguoi_dung', (int) $u['id'], 'Đặt lại mật khẩu thành công bằng OTP email', 'security');
    return ['ok' => true, 'message' => 'Đặt lại mật khẩu thành công! Vui lòng đăng nhập bằng mật khẩu mới.'];
}
