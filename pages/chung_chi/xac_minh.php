<?php
/**
 * Trang công khai tra cứu & xác minh tính hợp lệ của Chứng chỉ bằng mã chứng chỉ.
 */
require_once __DIR__ . '/../../core/permission.php';

$currentUser = current_user();
$pdo = get_db();
$code = strtoupper(trim((string) ($_GET['ma'] ?? '')));
$cert = null;

if ($code !== '') {
    $stmt = $pdo->prepare('SELECT * FROM chung_chi WHERE ma_chung_chi = ? LIMIT 1');
    $stmt->execute([$code]);
    $cert = $stmt->fetch();
}

$pageTitle = 'Xác minh Chứng chỉ – AlgoQuest';
$hideRightRail = true;
include __DIR__ . '/../../includes/header.php';
?>

<div class="aq-card" style="max-width:680px;margin:20px auto;">
  <h1 style="margin:0 0 8px;font-size:23px;font-weight:800;"><i class="fa-solid fa-shield-check" style="color:var(--accent-success);"></i> Cổng xác minh Chứng chỉ</h1>
  <p style="color:var(--text-secondary);font-size:13.5px;margin-bottom:16px;">Nhập mã chứng chỉ (VD: <code>AQ-CERT-2026-XXXXXX</code>) để kiểm tra tính xác thực trực tiếp từ cơ sở dữ liệu.</p>

  <form method="GET" style="display:flex;gap:10px;margin-bottom:18px;">
    <input type="text" name="ma" class="form-control" value="<?= e($code) ?>" required placeholder="Nhập mã chứng chỉ..." style="text-transform:uppercase;">
    <button type="submit" class="btn btn-primary">Xác minh</button>
  </form>

  <?php if ($code !== ''): ?>
    <?php if (!$cert): ?>
      <div class="alert alert-error">Không tìm thấy chứng chỉ nào khớp với mã <strong><?= e($code) ?></strong>.</div>
    <?php elseif ($cert['trang_thai'] === 'thu_hoi'): ?>
      <div class="alert alert-warning">Chứng chỉ <strong><?= e($cert['ma_chung_chi']) ?></strong> đã bị thu hồi và không còn hiệu lực.</div>
    <?php else: ?>
      <div class="alert alert-success">
        <i class="fa-solid fa-circle-check"></i>
        <div>
          <strong>CHỨNG CHỈ HỢP LỆ!</strong><br>
          Học viên: <strong><?= e($cert['ho_ten_tren_chung_chi']) ?></strong><br>
          Khóa học: <?= e($cert['ten_khoa_hoc']) ?><br>
          Ngày cấp: <?= date('d/m/Y', strtotime($cert['ngay_cap'])) ?><br>
          Chữ ký xác thực: <code><?= substr(e($cert['chu_ky_so']), 0, 16) ?>...</code>
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
