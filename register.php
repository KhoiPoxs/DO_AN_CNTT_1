<?php
/**
 * Trang đăng ký tài khoản học viên mới (bắt buộc email Gmail và xác thực email).
 */
require_once __DIR__ . '/core/auth.php';

if (current_user()) {
    redirect('dashboard.php');
}

$pdo = get_db();
$errorMsg = '';
$successMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $res = dang_ky_tai_khoan($pdo, $_POST);
    if ($res['ok'] && !empty($res['need_verify'])) {
        set_flash(!empty($res['smtp_missing']) || strpos($res['message'], 'chưa gửi được') !== false ? 'warning' : 'success', $res['message']);
        redirect('verify_email.php?email=' . urlencode((string) $res['email']));
    } elseif ($res['ok']) {
        $successMsg = $res['message'];
    } else {
        $errorMsg = $res['message'];
    }
}

$pageTitle = 'Đăng ký tài khoản – AlgoQuest';
$isMinimalLayout = true;
include __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="aq-card" style="width:100%;max-width:480px;padding:30px;">
    <div style="text-align:center;margin-bottom:22px;">
      <a href="<?= e(url('index.php')) ?>" style="display:inline-flex;align-items:center;gap:10px;font-size:22px;font-weight:800;color:var(--text-primary);">
        <span class="brand-logo-badge"><i class="fa-solid fa-diagram-project"></i></span> AlgoQuest
      </a>
      <p style="color:var(--text-secondary);font-size:14px;margin:8px 0 0;">Tạo tài khoản miễn phí để lưu tiến trình, XP và chứng chỉ</p>
    </div>

    <?php if ($errorMsg !== ''): ?>
      <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><div><?= e($errorMsg) ?></div></div>
    <?php endif; ?>
    <?php if ($successMsg !== ''): ?>
      <div class="alert alert-success"><i class="fa-solid fa-envelope-circle-check"></i><div><?= e($successMsg) ?></div></div>
    <?php endif; ?>

    <form method="POST">
      <?= csrf_field() ?>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Tên tài khoản</label>
          <input type="text" name="ten_tai_khoan" class="form-control" required pattern="[a-zA-Z0-9_]{4,30}" value="<?= e($_POST['ten_tai_khoan'] ?? '') ?>" placeholder="vd: sinhvien_cntt">
        </div>
        <div class="form-group">
          <label class="form-label">Họ và tên</label>
          <input type="text" name="ho_ten" class="form-control" required value="<?= e($_POST['ho_ten'] ?? '') ?>" placeholder="Nguyễn Văn A">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Email Gmail (dùng để xác thực)</label>
        <input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="tenban@gmail.com">
      </div>

      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Mật khẩu (tối thiểu 8 ký tự)</label>
          <input type="password" name="mat_khau" class="form-control" required minlength="8" placeholder="••••••••">
        </div>
        <div class="form-group">
          <label class="form-label">Nhập lại mật khẩu</label>
          <input type="password" name="nhap_lai_mat_khau" class="form-control" required minlength="8" placeholder="••••••••">
        </div>
      </div>

      <div class="form-group">
        <label style="display:flex;align-items:flex-start;gap:8px;font-size:13px;cursor:pointer;">
          <input type="checkbox" name="dieu_khoan" value="1" required style="margin-top:3px;">
          <span>Tôi đồng ý với Điều khoản sử dụng, quy định trung thực khi làm bài thi và chính sách bảo mật của AlgoQuest.</span>
        </label>
      </div>

      <button type="submit" class="btn btn-success" style="width:100%;padding:11px;" data-loading-text="Đang tạo tài khoản & gửi mã..." data-loading-overlay="Đang đăng ký và gửi mã OTP xác thực..." data-loading-immediate="1">
        <i class="fa-solid fa-user-plus"></i> Đăng ký tài khoản
      </button>
    </form>

    <div style="text-align:center;margin-top:18px;font-size:13.5px;color:var(--text-secondary);">
      Đã có tài khoản? <a href="<?= e(url('login.php')) ?>" style="font-weight:600;">Đăng nhập</a>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
