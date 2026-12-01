<?php
/**
 * Quản lý Cấu hình hệ thống, Kiểm tra API/SMTP, Quản lý Chứng chỉ & Nhật ký hoạt động (Admin).
 */
require_once __DIR__ . '/../core/permission.php';
require_once __DIR__ . '/../core/ai_client.php';
require_once __DIR__ . '/../core/code_runner.php';
require_once __DIR__ . '/../config/mail.php';
require_once __DIR__ . '/../config/google.php';

$currentUser = require_admin();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'save_config') {
        $upd = $pdo->prepare('UPDATE cau_hinh_he_thong SET gia_tri = ? WHERE khoa_cau_hinh = ?');
        foreach (($_POST['cfg'] ?? []) as $k => $v) {
            $upd->execute([trim((string) $v), $k]);
        }
        ghi_nhat_ky($pdo, (int) $currentUser['id'], 'admin_cap_nhat_cau_hinh', 'cau_hinh_he_thong', null, 'Cập nhật cấu hình website');
        set_flash('success', 'Đã lưu cấu hình hệ thống.');
    } elseif ($act === 'toggle_cert') {
        $cid = (int) $_POST['cert_id'];
        $next = ($_POST['trang_thai'] === 'hop_le') ? 'thu_hoi' : 'hop_le';
        $pdo->prepare('UPDATE chung_chi SET trang_thai = ? WHERE id = ?')->execute([$next, $cid]);
        set_flash('success', 'Đã cập nhật trạng thái chứng chỉ.');
    } elseif ($act === 'send_broadcast') {
        $title = trim((string) $_POST['tieu_de']);
        $msg = trim((string) $_POST['noi_dung']);
        if ($title && $msg) {
            $uIds = $pdo->query('SELECT id FROM nguoi_dung WHERE trang_thai = "hoat_dong"')->fetchAll(PDO::FETCH_COLUMN);
            foreach ($uIds as $uidTarget) {
                tao_thong_bao($pdo, (int) $uidTarget, 'he_thong', $title, $msg, 'dashboard.php');
            }
            set_flash('success', 'Đã phát thông báo tới ' . count($uIds) . ' người dùng.');
        }
    }
    redirect('admin/cai_dat.php');
}

$configs = $pdo->query('SELECT * FROM cau_hinh_he_thong ORDER BY id ASC')->fetchAll();
$certs = $pdo->query('SELECT cc.*, nd.ten_tai_khoan FROM chung_chi cc INNER JOIN nguoi_dung nd ON nd.id = cc.nguoi_dung_id ORDER BY cc.id DESC')->fetchAll();
$logs = $pdo->query('SELECT nk.*, nd.ten_tai_khoan FROM nhat_ky_hoat_dong nk LEFT JOIN nguoi_dung nd ON nd.id = nk.nguoi_dung_id ORDER BY nk.id DESC LIMIT 30')->fetchAll();

$pageTitle = 'Cấu hình Hệ thống & Nhật ký – AlgoQuest Admin';
$activeNav = 'admin';
$hideRightRail = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:20px;">
  <a href="<?= e(url('admin/index.php')) ?>" style="font-size:13px;">&larr; Dashboard Admin</a>
  <h1 style="margin:4px 0 0;font-size:22px;font-weight:800;">Cấu hình Hệ thống, API, Chứng chỉ &amp; Nhật ký</h1>
</div>

<div class="grid-2" style="margin-bottom:20px;">
  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:12px;">Cấu hình Website (Database)</h2>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_config">
      <?php foreach ($configs as $c): ?>
        <div class="form-group">
          <label class="form-label"><?= e($c['khoa_cau_hinh']) ?> <span style="font-weight:400;color:var(--text-muted);font-size:12px;">(<?= e($c['mo_ta']) ?>)</span></label>
          <input type="text" name="cfg[<?= e($c['khoa_cau_hinh']) ?>]" class="form-control" value="<?= e($c['gia_tri']) ?>">
        </div>
      <?php endforeach; ?>
      <button type="submit" class="btn btn-success">Lưu cấu hình</button>
    </form>
  </div>

  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:12px;">Trạng thái tích hợp (config/env.local.php)</h2>
    <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:18px;">
      <div style="display:flex;justify-content:space-between;padding:10px;border-radius:10px;background:var(--bg-elevated);">
        <span>Google Gemini API (<code><?= e(GEMINI_MODEL) ?></code>)</span>
        <span class="aq-badge <?= gemini_san_sang() ? 'badge-success' : 'badge-warning' ?>"><?= gemini_san_sang() ? 'Đã cấu hình' : 'Chưa điền Key' ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;padding:10px;border-radius:10px;background:var(--bg-elevated);">
        <span>Google OAuth 2.0</span>
        <span class="aq-badge <?= (GOOGLE_CLIENT_ID !== '' && GOOGLE_CLIENT_SECRET !== '') ? 'badge-success' : 'badge-warning' ?>"><?= GOOGLE_CLIENT_ID !== '' ? 'Đã cấu hình' : 'Chưa cấu hình' ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;padding:10px;border-radius:10px;background:var(--bg-elevated);">
        <span>SMTP Mail Server</span>
        <span class="aq-badge <?= (SMTP_HOST !== '' && SMTP_USERNAME !== '') ? 'badge-success' : 'badge-warning' ?>"><?= SMTP_HOST !== '' ? 'Đã cấu hình' : 'Chưa cấu hình' ?></span>
      </div>
      <div style="display:flex;justify-content:space-between;padding:10px;border-radius:10px;background:var(--bg-elevated);">
        <span>Sandbox Runner (Coding Arena)</span>
        <span class="aq-badge <?= runner_san_sang() ? 'badge-success' : 'badge-warning' ?>"><?= runner_san_sang() ? 'Đã cấu hình' : 'Chưa cấu hình' ?></span>
      </div>
    </div>

    <h3 class="aq-card-title" style="margin-bottom:10px;">Gửi thông báo toàn hệ thống</h3>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="send_broadcast">
      <div class="form-group"><input type="text" name="tieu_de" class="form-control" required placeholder="Tiêu đề thông báo..."></div>
      <div class="form-group"><textarea name="noi_dung" class="form-control" rows="2" required placeholder="Nội dung thông báo..."></textarea></div>
      <button type="submit" class="btn btn-success btn-sm">Phát thông báo</button>
    </form>
  </div>
</div>

<div class="aq-card" style="margin-bottom:20px;">
  <h2 class="aq-card-title" style="margin-bottom:12px;">Quản lý Chứng chỉ đã cấp (<?= count($certs) ?>)</h2>
  <div class="table-wrap">
    <table class="aq-table">
      <thead><tr><th>Mã chứng chỉ</th><th>Học viên</th><th>Ngày cấp</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody>
        <?php if (!$certs): ?>
          <tr><td colspan="5" style="text-align:center;color:var(--text-muted);">Chưa có chứng chỉ nào được cấp.</td></tr>
        <?php else: ?>
          <?php foreach ($certs as $cc): ?>
            <tr>
              <td><code><?= e($cc['ma_chung_chi']) ?></code></td>
              <td><?= e($cc['ho_ten_tren_chung_chi']) ?> (@<?= e($cc['ten_tai_khoan']) ?>)</td>
              <td><?= date('d/m/Y', strtotime($cc['ngay_cap'])) ?></td>
              <td><span class="aq-badge <?= $cc['trang_thai'] === 'hop_le' ? 'badge-success' : 'badge-danger' ?>"><?= e($cc['trang_thai']) ?></span></td>
              <td>
                <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_cert"><input type="hidden" name="cert_id" value="<?= (int) $cc['id'] ?>"><input type="hidden" name="trang_thai" value="<?= e($cc['trang_thai']) ?>"><button class="btn btn-sm <?= $cc['trang_thai'] === 'hop_le' ? 'btn-danger' : 'btn-success' ?>"><?= $cc['trang_thai'] === 'hop_le' ? 'Thu hồi' : 'Khôi phục' ?></button></form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="aq-card">
  <h2 class="aq-card-title" style="margin-bottom:12px;">Nhật ký hoạt động &amp; Lỗi hệ thống (30 bản ghi gần nhất)</h2>
  <div class="table-wrap">
    <table class="aq-table">
      <thead><tr><th>Thời gian</th><th>Tài khoản</th><th>Hành động</th><th>Mức độ</th><th>Mô tả</th><th>IP</th></tr></thead>
      <tbody>
        <?php foreach ($logs as $lg): ?>
          <tr>
            <td style="white-space:nowrap;font-size:12px;"><?= e($lg['created_at']) ?></td>
            <td><?= e($lg['ten_tai_khoan'] ?: 'Guest/Sys') ?></td>
            <td><code><?= e($lg['hanh_dong']) ?></code></td>
            <td><span class="aq-badge <?= $lg['muc_do_log'] === 'error' || $lg['muc_do_log'] === 'security' ? 'badge-danger' : 'badge-info' ?>"><?= e($lg['muc_do_log']) ?></span></td>
            <td><?= e($lg['mo_ta']) ?></td>
            <td><?= e($lg['dia_chi_ip']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
