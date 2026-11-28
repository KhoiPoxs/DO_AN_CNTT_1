<?php
/**
 * Xử lý nghiệp vụ đăng ký, đăng nhập, chống brute-force, xác thực email và khôi phục mật khẩu.
 */

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/mail_helper.php';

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
    $verifyToken = bin2hex(random_bytes(32));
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

    $verifyLink = full_url('verify_email.php?token=' . urlencode($verifyToken));
    $html = "<div style='font-family:Arial,sans-serif;max-width:560px;margin:auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;'>
        <h2 style='color:#0ea5e9;margin-top:0;'>Chào mừng đến với AlgoQuest!</h2>
        <p>Xin chào <strong>" . e($hoTen) . "</strong>,</p>
        <p>Vui lòng nhấn vào nút bên dưới để xác thực email và kích hoạt tài khoản học tập của bạn (hiệu lực trong 24 giờ):</p>
        <p style='text-align:center;margin:24px 0;'><a href='" . e($verifyLink) . "' style='background:#0ea5e9;color:#fff;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:bold;'>Xác thực Email ngay</a></p>
        <p style='font-size:13px;color:#64748b;'>Hoặc sao chép liên kết: " . e($verifyLink) . "</p>
    </div>";

    $mailRes = gui_email_smtp($email, $hoTen, '[AlgoQuest] Xác thực địa chỉ Email đăng ký', $html);
    if ($mailRes['ok']) {
        return ['ok' => true, 'need_verify' => true, 'message' => 'Đăng ký thành công! Vui lòng kiểm tra hộp thư Gmail để nhấn liên kết xác thực tài khoản.'];
    }

    // Nếu chưa cấu hình SMTP trên localhost, thông báo rõ ràng (không giả vờ đã gửi mail)
    return [
        'ok' => true,
        'need_verify' => true,
        'smtp_missing' => !$mailRes['configured'],
        'message' => 'Tài khoản đã được tạo ở trạng thái chờ xác thực email. Tuy nhiên hệ thống chưa gửi được email (' . $mailRes['message'] . '). Quản trị viên cần cấu hình SMTP hoặc kích hoạt tài khoản trong trang Quản trị.',
    ];
}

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

    $token = bin2hex(random_bytes(24));
    $pdo->prepare('UPDATE nguoi_dung SET ma_khoi_phuc_mk = ?, han_khoi_phuc_mk = DATE_ADD(NOW(), INTERVAL 30 MINUTE) WHERE id = ?')
        ->execute([$token, (int) $user['id']]);

    $resetLink = full_url('forgot_password.php?token=' . urlencode($token));
    $html = "<div style='font-family:Arial,sans-serif;max-width:560px;margin:auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;'>
        <h2 style='color:#0ea5e9;margin-top:0;'>Khôi phục mật khẩu AlgoQuest</h2>
        <p>Xin chào <strong>" . e($user['ho_ten']) . "</strong>,</p>
        <p>Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn. Liên kết có hiệu lực trong 30 phút:</p>
        <p style='text-align:center;margin:24px 0;'><a href='" . e($resetLink) . "' style='background:#0ea5e9;color:#fff;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:bold;'>Đặt lại mật khẩu</a></p>
        <p style='font-size:13px;color:#64748b;'>Nếu bạn không yêu cầu, hãy bỏ qua email này.</p>
    </div>";

    $mailRes = gui_email_smtp($user['email'], $user['ho_ten'], '[AlgoQuest] Khôi phục mật khẩu tài khoản', $html);
    if ($mailRes['ok']) {
        return ['ok' => true, 'message' => 'Đã gửi liên kết khôi phục mật khẩu tới email của bạn. Vui lòng kiểm tra hộp thư.'];
    }
    return ['ok' => false, 'message' => 'Không thể gửi email khôi phục: ' . $mailRes['message']];
}
