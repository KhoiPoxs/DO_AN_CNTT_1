<?php
/**
 * Khôi phục mật khẩu qua Email SMTP.
 */
require_once __DIR__ . '/core/auth.php';

$pdo = get_db();
$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$errorMsg = '';
$successMsg = '';
$validTokenUser = null;

if ($token !== '') {
    $stmt = $pdo->prepare('SELECT id, ho_ten FROM nguoi_dung WHERE ma_khoi_phuc_mk = ? AND han_khoi_phuc_mk > NOW() LIMIT 1');
    $stmt->execute([$token]);
    $validTokenUser = $stmt->fetch();
    if (!$validTokenUser && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        $errorMsg = 'Liên kết khôi phục mật khẩu không hợp lệ hoặc đã hết hạn (30 phút).';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? 'request';
    if ($action === 'reset' && $validTokenUser) {
        $p1 = (string) ($_POST['mat_khau_moi'] ?? '');
        $p2 = (string) ($_POST['nhap_lai_mat_khau'] ?? '');
        if (strlen($p1) < 8) {
            $errorMsg = 'Mật khẩu mới phải từ 8 ký tự trở lên.';
        } elseif ($p1 !== $p2) {
            $errorMsg = 'Mật khẩu nhập lại không khớp.';
        } else {
            $hash = password_hash($p1, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE nguoi_dung SET mat_khau_hash = ?, ma_khoi_phuc_mk = NULL, han_khoi_phuc_mk = NULL, so_lan_dang_nhap_sai = 0, khoa_den_luc = NULL WHERE id = ?')
                ->execute([$hash, (int) $validTokenUser['id']]);
            // Thu hồi mọi phiên cũ để đảm bảo an toàn
            $pdo->prepare('UPDATE phien_dang_nhap SET dang_hoat_dong = 0 WHERE nguoi_dung_id = ?')->execute([(int) $validTokenUser['id']]);
            ghi_nhat_ky($pdo, (int) $validTokenUser['id'], 'dat_lai_mat_khau', 'nguoi_dung', (int) $validTokenUser['id'], 'Đặt lại mật khẩu thành công qua email', 'security');
            set_flash('success', 'Đặt lại mật khẩu thành công! Vui lòng đăng nhập bằng mật khẩu mới.');
            redirect('login.php');
        }
    } else {
        $res = gui_yeu_cau_khoi_phuc_mat_khau($pdo, (string) ($_POST['email'] ?? ''));
        if ($res['ok']) $successMsg = $res['message'];
        else $errorMsg = $res['message'];
    }
}

$pageTitle = 'Khôi phục mật khẩu – AlgoQuest';
$isMinimalLayout = true;
include __DIR__ . '/includes/header.php';
?>
<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;background:var(--bg-body);">
  <div class="aq-card" style="width:100%;max-width:440px;padding:30px;">
    <h2 style="margin:0 0 8px;font-size:21px;">Khôi phục mật khẩu</h2>
    <p style="margin:0 0 18px;color:var(--text-secondary);font-size:13.5px;">
      <?= $validTokenUser ? 'Nhập mật khẩu mới cho tài khoản của bạn.' : 'Nhập email đã liên kết để nhận liên kết đặt lại mật khẩu qua SMTP.' ?>
    </p>

    <?php if ($errorMsg !== ''): ?>
      <div class="alert alert-error"><?= e($errorMsg) ?></div>
    <?php endif; ?>
    <?php if ($successMsg !== ''): ?>
      <div class="alert alert-success"><?= e($successMsg) ?></div>
    <?php endif; ?>

    <?php if ($validTokenUser): ?>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="reset">
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="form-group">
          <label class="form-label">Mật khẩu mới (tối thiểu 8 ký tự)</label>
          <input type="password" name="mat_khau_moi" class="form-control" required minlength="8">
        </div>
        <div class="form-group">
          <label class="form-label">Nhập lại mật khẩu mới</label>
          <input type="password" name="nhap_lai_mat_khau" class="form-control" required minlength="8">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Cập nhật mật khẩu</button>
      </form>
    <?php else: ?>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="request">
        <div class="form-group">
          <label class="form-label">Địa chỉ Email đã đăng ký</label>
          <input type="email" name="email" class="form-control" required placeholder="tenban@gmail.com">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Gửi liên kết khôi phục</button>
      </form>
    <?php endif; ?>

    <div style="text-align:center;margin-top:18px;font-size:13.5px;">
      <a href="<?= e(url('login.php')) ?>"><i class="fa-solid fa-arrow-left"></i> Quay lại đăng nhập</a>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
