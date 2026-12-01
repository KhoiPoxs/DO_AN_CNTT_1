<?php
/**
 * Khôi phục mật khẩu theo quy trình 3 bước:
 *   1. Nhập email nhận mã OTP 6 số.
 *   2. Nhập đúng mã OTP để xác thực.
 *   3. Chỉ khi OTP hợp lệ mới hiển thị ô nhập mật khẩu mới.
 */
require_once __DIR__ . '/core/auth.php';

$pdo = get_db();
$email = strtolower(trim((string) ($_GET['email'] ?? $_POST['email'] ?? '')));
$step = 'request';
$errorMsg = '';
$successMsg = '';

if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
    if (aq_kiem_tra_quyen_dat_lai_mk($pdo, $email)) {
        $step = 'reset';
    } elseif (($_GET['step'] ?? $_POST['step'] ?? '') === 'otp') {
        $step = 'otp';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? 'request');

    if ($action === 'verify_otp') {
        $res = aq_xac_thuc_otp_khoi_phuc($pdo, $email, (string) ($_POST['otp'] ?? ''));
        if ($res['ok']) {
            $successMsg = $res['message'];
            $step = 'reset';
        } else {
            $errorMsg = $res['message'];
            $step = 'otp';
        }
    } elseif ($action === 'reset') {
        $res = aq_dat_lai_mat_khau_bang_otp(
            $pdo,
            $email,
            (string) ($_POST['mat_khau_moi'] ?? ''),
            (string) ($_POST['nhap_lai_mat_khau'] ?? '')
        );
        if ($res['ok']) {
            set_flash('success', $res['message']);
            redirect('login.php');
        }
        $errorMsg = $res['message'];
        $step = !empty($res['expired']) ? 'request' : 'reset';
    } else {
        // Yêu cầu gửi mã hoặc gửi lại mã OTP
        $res = gui_yeu_cau_khoi_phuc_mat_khau($pdo, $email);
        if ($res['ok']) {
            $successMsg = $res['message'];
            $step = 'otp';
        } else {
            $errorMsg = $res['message'];
            $step = ($action === 'resend') ? 'otp' : 'request';
        }
    }
}

$pageTitle = 'Khôi phục mật khẩu – AlgoQuest';
$otpLimitState = aq_otp_trang_thai_gui($pdo, 'reset', $email);
$isMinimalLayout = true;
include __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="aq-card" style="width:100%;max-width:450px;padding:30px;">
    <div style="text-align:center;margin-bottom:18px;">
      <a href="<?= e(url('index.php')) ?>" style="display:inline-flex;align-items:center;gap:10px;font-size:21px;font-weight:800;color:var(--text-primary);">
        <span class="brand-logo-badge"><i class="fa-solid fa-diagram-project"></i></span> AlgoQuest
      </a>
      <h2 style="margin:10px 0 4px;font-size:20px;">Khôi phục mật khẩu</h2>
      <p style="margin:0;color:var(--text-secondary);font-size:13.5px;">
        <?php if ($step === 'request'): ?>
          Nhập địa chỉ email đã đăng ký để nhận mã OTP xác thực.
        <?php elseif ($step === 'otp'): ?>
          Nhập mã OTP 6 chữ số đã gửi tới email (hiệu lực <?= AQ_OTP_TTL_MINUTES ?> phút).
        <?php else: ?>
          OTP hợp lệ! Vui lòng đặt mật khẩu mới cho tài khoản của bạn.
        <?php endif; ?>
      </p>
    </div>

    <!-- Thanh tiến trình 3 bước -->
    <div class="auth-steps">
      <div class="auth-step-item <?= $step === 'request' ? 'active' : 'done' ?>">1. Email</div>
      <div class="auth-step-item <?= $step === 'otp' ? 'active' : ($step === 'reset' ? 'done' : '') ?>">2. Nhập OTP</div>
      <div class="auth-step-item <?= $step === 'reset' ? 'active' : '' ?>">3. Mật khẩu mới</div>
    </div>

    <?php if ($errorMsg !== ''): ?>
      <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i><div><?= e($errorMsg) ?></div></div>
    <?php endif; ?>
    <?php if ($successMsg !== ''): ?>
      <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i><div><?= e($successMsg) ?></div></div>
    <?php endif; ?>

    <?php if ($step === 'reset'): ?>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="reset">
        <input type="hidden" name="email" value="<?= e($email) ?>">
        <div class="form-group">
          <label class="form-label">Tài khoản Email đã xác thực</label>
          <input type="text" class="form-control" value="<?= e($email) ?>" disabled>
        </div>
        <div class="form-group">
          <label class="form-label">Mật khẩu mới (tối thiểu 8 ký tự)</label>
          <input type="password" name="mat_khau_moi" class="form-control" required minlength="8" autofocus placeholder="••••••••">
        </div>
        <div class="form-group">
          <label class="form-label">Nhập lại mật khẩu mới</label>
          <input type="password" name="nhap_lai_mat_khau" class="form-control" required minlength="8" placeholder="••••••••">
        </div>
        <button type="submit" class="btn btn-success" style="width:100%;padding:11px;" data-loading-text="Đang cập nhật mật khẩu...">
          <i class="fa-solid fa-key"></i> Cập nhật mật khẩu mới
        </button>
      </form>
    <?php elseif ($step === 'otp'): ?>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="verify_otp">
        <input type="hidden" name="step" value="otp">
        <input type="hidden" name="email" value="<?= e($email) ?>">
        <div class="form-group">
          <label class="form-label">Email nhận OTP</label>
          <input type="text" class="form-control" value="<?= e($email) ?>" disabled>
        </div>
        <div class="form-group">
          <label class="form-label">Mã OTP (6 chữ số)</label>
          <input type="text" name="otp" class="form-control" required inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" autofocus placeholder="••••••" style="text-align:center;font-size:24px;letter-spacing:8px;font-weight:700;">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;padding:11px;" data-loading-text="Đang kiểm tra mã OTP...">
          <i class="fa-solid fa-shield-check"></i> Xác nhận mã OTP
        </button>
      </form>
      <form method="POST" style="margin-top:10px;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="resend">
        <input type="hidden" name="step" value="otp">
        <input type="hidden" name="email" value="<?= e($email) ?>">
        <button type="submit"
                id="forgotResendBtn"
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
      <div style="text-align:center;margin-top:10px;font-size:13px;">
        <a href="<?= e(url('forgot_password.php')) ?>">Dùng địa chỉ email khác</a>
      </div>
    <?php else: ?>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="request">
        <div class="form-group">
          <label class="form-label">Địa chỉ Email đã đăng ký</label>
          <input type="email" name="email" class="form-control" required autofocus placeholder="tenban@gmail.com" value="<?= e($email) ?>">
        </div>
        <button type="submit"
                id="forgotRequestBtn"
                class="btn btn-primary"
                style="width:100%;padding:11px;"
                data-base-label="Gửi mã OTP"
                data-loading-text="Đang gửi mã..."
                data-loading-overlay="Đang gửi mã OTP tới email của bạn..."
                data-loading-immediate="1"
                <?= ($otpLimitState['blocked'] || $otpLimitState['cooldown_seconds'] > 0) ? 'disabled' : '' ?>>
          <i class="fa-solid fa-paper-plane"></i>
          <?php if ($otpLimitState['blocked']): ?>
            Đã bị chặn gửi OTP 24 giờ
          <?php elseif ($otpLimitState['cooldown_seconds'] > 0): ?>
            Gửi mã OTP (<?= (int) $otpLimitState['cooldown_seconds'] ?>s)
          <?php else: ?>
            Gửi mã OTP
          <?php endif; ?>
        </button>
      </form>
    <?php endif; ?>

    <div style="text-align:center;margin-top:18px;font-size:13.5px;">
      <a href="<?= e(url('login.php')) ?>"><i class="fa-solid fa-arrow-left"></i> Quay lại đăng nhập</a>
    </div>
  </div>
</div>
<script>
/** Khởi tạo đồng hồ đếm ngược 60s cho nút gửi/gửi lại mã OTP để tránh bấm gửi liên tục. */
function initOtpButtonCooldown(btnId, remainSec, defaultHtml, blocked) {
  const btn = document.getElementById(btnId);
  if (!btn || blocked || remainSec <= 0) return;
  let sec = Number(remainSec);
  btn.disabled = true;
  const labelOnly = btn.getAttribute('data-base-label') || 'Gửi lại mã OTP';
  const timer = setInterval(() => {
    sec--;
    if (sec <= 0) {
      clearInterval(timer);
      btn.disabled = false;
      btn.innerHTML = defaultHtml;
      return;
    }
    btn.textContent = labelOnly + ' (' + sec + 's)';
  }, 1000);
}
initOtpButtonCooldown('forgotResendBtn', <?= (int) $otpLimitState['cooldown_seconds'] ?>, 'Gửi lại mã OTP', <?= $otpLimitState['blocked'] ? 'true' : 'false' ?>);
initOtpButtonCooldown('forgotRequestBtn', <?= (int) $otpLimitState['cooldown_seconds'] ?>, '<i class="fa-solid fa-paper-plane"></i> Gửi mã OTP', <?= $otpLimitState['blocked'] ? 'true' : 'false' ?>);
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
