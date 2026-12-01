<?php
/**
 * Xác thực Email:
 *  - Đăng ký mới: nhập mã OTP 6 số được gửi tới Gmail (verify_email.php?email=...).
 *  - Đổi email trong Cài đặt: vẫn dùng liên kết token (?token=...).
 */
require_once __DIR__ . '/core/auth.php';

$pdo = get_db();
$token = trim((string) ($_GET['token'] ?? ''));

// ---- Luồng cũ: liên kết token (đổi email trong Cài đặt) ----
if ($token !== '') {
    $stmt = $pdo->prepare('SELECT id, ho_ten, email, email_cho_xac_thuc, han_xac_thuc_email FROM nguoi_dung WHERE ma_xac_thuc_email = ? LIMIT 1');
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if (!$user || empty($user['email_cho_xac_thuc'])) {
        set_flash('error', 'Liên kết xác thực không hợp lệ hoặc đã được sử dụng.');
        redirect('login.php');
    }
    if (!empty($user['han_xac_thuc_email']) && strtotime($user['han_xac_thuc_email']) < time()) {
        set_flash('error', 'Liên kết xác thực đã hết hạn. Vui lòng yêu cầu gửi lại.');
        redirect('login.php');
    }
    $pdo->prepare('
        UPDATE nguoi_dung
        SET email = email_cho_xac_thuc, email_cho_xac_thuc = NULL, da_xac_thuc_email = 1, ma_xac_thuc_email = NULL, han_xac_thuc_email = NULL
        WHERE id = ?
    ')->execute([(int) $user['id']]);
    aq_otp_dat_lai_gioi_han_gui($pdo, 'change_email', (string) $user['email_cho_xac_thuc']);
    ghi_nhat_ky($pdo, (int) $user['id'], 'xac_thuc_doi_email', 'nguoi_dung', (int) $user['id'], 'Xác thực đổi email thành công');
    set_flash('success', 'Đã cập nhật và xác thực địa chỉ Email mới thành công!');
    redirect(current_user() ? 'pages/cai_dat/index.php' : 'login.php');
}

// ---- Luồng OTP đăng ký ----
$email = strtolower(trim((string) ($_GET['email'] ?? $_POST['email'] ?? '')));
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    set_flash('error', 'Thiếu thông tin email cần xác thực.');
    redirect('register.php');
}

$errorMsg = '';
$successMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (($_POST['action'] ?? '') === 'resend') {
        $r = aq_gui_lai_otp_dang_ky($pdo, $email);
        if ($r['ok']) $successMsg = $r['message']; else $errorMsg = $r['message'];
    } else {
        $r = aq_xac_thuc_otp_dang_ky($pdo, $email, (string) ($_POST['otp'] ?? ''));
        if ($r['ok']) {
            set_flash('success', $r['message']);
            redirect('login.php');
        }
        $errorMsg = $r['message'];
    }
}

$pageTitle = 'Xác thực Email – AlgoQuest';
$otpLimitState = aq_otp_trang_thai_gui($pdo, 'register', $email);
$isMinimalLayout = true;
include __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="aq-card" style="width:100%;max-width:440px;padding:30px;">
    <h2 style="margin:0 0 8px;font-size:21px;"><i class="fa-solid fa-envelope-circle-check" style="color:var(--accent-primary);"></i> Nhập mã OTP xác thực</h2>
    <p style="margin:0 0 18px;color:var(--text-secondary);font-size:13.5px;">
      Mã gồm 6 chữ số đã được gửi tới <strong><?= e($email) ?></strong>. Mã có hiệu lực <?= AQ_OTP_TTL_MINUTES ?> phút.
    </p>

    <?php foreach (get_flashes() as $fl): ?>
      <div class="alert alert-<?= e($fl['type']) ?>"><?= e($fl['message']) ?></div>
    <?php endforeach; ?>
    <?php if ($errorMsg !== ''): ?><div class="alert alert-error"><?= e($errorMsg) ?></div><?php endif; ?>
    <?php if ($successMsg !== ''): ?><div class="alert alert-success"><?= e($successMsg) ?></div><?php endif; ?>

    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="email" value="<?= e($email) ?>">
      <div class="form-group">
        <label class="form-label">Mã OTP</label>
        <input type="text" name="otp" class="form-control" required inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" autofocus placeholder="••••••" style="text-align:center;font-size:24px;letter-spacing:8px;font-weight:700;">
      </div>
      <button type="submit" class="btn btn-success" style="width:100%;padding:11px;" data-loading-text="Đang xác thực mã OTP...">Xác thực tài khoản</button>
    </form>

    <form method="POST" style="margin-top:12px;text-align:center;">
      <?= csrf_field() ?>
      <input type="hidden" name="email" value="<?= e($email) ?>">
      <input type="hidden" name="action" value="resend">
      <button type="submit"
              id="verifyResendBtn"
              class="btn btn-outline"
              style="width:100%;"
              data-loading-text="Đang gửi mã..."
              data-loading-overlay="Đang gửi lại mã OTP tới email của bạn..."
              data-loading-immediate="1"
              <?= ($otpLimitState['blocked'] || $otpLimitState['cooldown_seconds'] > 0) ? 'disabled' : '' ?>>
        <?php if ($otpLimitState['blocked']): ?>
          Đã bị chặn gửi OTP 24 giờ
        <?php elseif ($otpLimitState['cooldown_seconds'] > 0): ?>
          Gửi lại mã OTP (<?= (int) $otpLimitState['cooldown_seconds'] ?>s)
        <?php else: ?>
          Gửi lại mã OTP
        <?php endif; ?>
      </button>
    </form>
    <div style="margin-top:8px;font-size:12px;color:<?= $otpLimitState['blocked'] ? 'var(--accent-danger)' : 'var(--text-muted)' ?>;text-align:center;">
      <?php if ($otpLimitState['blocked']): ?>
        Đang bị chặn gửi OTP (còn <?= e(aq_otp_format_thoi_gian((int) $otpLimitState['block_seconds'])) ?>).
      <?php else: ?>
        Gửi lại sau mỗi <?= AQ_OTP_RESEND_SECONDS ?>s &bull; Đã gửi chưa dùng: <strong><?= (int) $otpLimitState['unused_count'] ?>/<?= (int) $otpLimitState['max_unused'] ?></strong> (quá <?= (int) $otpLimitState['max_unused'] ?> lần chặn 24h)
      <?php endif; ?>
    </div>

    <div style="text-align:center;margin-top:18px;font-size:13.5px;">
      <a href="<?= e(url('login.php')) ?>"><i class="fa-solid fa-arrow-left"></i> Quay lại đăng nhập</a>
    </div>
  </div>
</div>
<script>
/** Khởi tạo đồng hồ đếm ngược 60s cho nút gửi lại mã OTP xác thực email. */
(function () {
  const btn = document.getElementById('verifyResendBtn');
  let sec = <?= (int) $otpLimitState['cooldown_seconds'] ?>;
  const blocked = <?= $otpLimitState['blocked'] ? 'true' : 'false' ?>;
  if (!btn || blocked || sec <= 0) return;
  btn.disabled = true;
  const timer = setInterval(() => {
    sec--;
    if (sec <= 0) {
      clearInterval(timer);
      btn.disabled = false;
      btn.textContent = 'Gửi lại mã OTP';
      return;
    }
    btn.textContent = 'Gửi lại mã OTP (' + sec + 's)';
  }, 1000);
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
