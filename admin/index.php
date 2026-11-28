<?php
/**
 * Dashboard Quản trị Admin (Thống kê tổng quan + Biểu đồ tăng trưởng người dùng).
 */
require_once __DIR__ . '/../core/permission.php';

$currentUser = require_admin();
$pdo = get_db();

$counts = [
    'tai_khoan' => (int) $pdo->query('SELECT COUNT(*) FROM nguoi_dung')->fetchColumn(),
    'hoat_dong' => (int) $pdo->query('SELECT COUNT(*) FROM nguoi_dung WHERE trang_thai = "hoat_dong"')->fetchColumn(),
    'bai_thi_da_lam' => (int) $pdo->query('SELECT COUNT(*) FROM ket_qua_thi')->fetchColumn(),
    'cau_hoi' => (int) $pdo->query('SELECT COUNT(*) FROM cau_hoi')->fetchColumn(),
    'bai_tap' => (int) $pdo->query('SELECT COUNT(*) FROM bai_tap')->fetchColumn(),
    'de_thi' => (int) $pdo->query('SELECT COUNT(*) FROM de_thi')->fetchColumn(),
    'cho_duyet_ai' => (int) $pdo->query('SELECT COUNT(*) FROM de_thi WHERE trang_thai_duyet = "cho_duyet"')->fetchColumn(),
];

$growth = $pdo->query('
    SELECT DATE(created_at) AS ngay, COUNT(*) AS so_luong
    FROM nguoi_dung
    GROUP BY DATE(created_at)
    ORDER BY ngay ASC LIMIT 14
')->fetchAll();

$recentLogs = $pdo->query('
    SELECT nk.*, nd.ten_tai_khoan
    FROM nhat_ky_hoat_dong nk LEFT JOIN nguoi_dung nd ON nd.id = nk.nguoi_dung_id
    ORDER BY nk.created_at DESC LIMIT 8
')->fetchAll();

$pageTitle = 'Quản trị hệ thống – AlgoQuest Admin';
$activeNav = 'admin';
$hideRightRail = true;
$extraJs = ['https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js'];
include __DIR__ . '/../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:20px;">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
    <div>
      <span class="aq-badge badge-danger"><i class="fa-solid fa-shield-halved"></i> KHU VỰC QUẢN TRỊ ADMIN</span>
      <h1 style="margin:6px 0 0;font-size:23px;font-weight:800;">Bảng điều khiển Quản trị Hệ thống</h1>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:8px;">
      <a href="<?= e(url('admin/nguoi_dung.php')) ?>" class="btn btn-sm btn-outline">Người dùng</a>
      <a href="<?= e(url('admin/cau_hoi.php')) ?>" class="btn btn-sm btn-outline">Câu hỏi &amp; CSV</a>
      <a href="<?= e(url('admin/de_thi.php')) ?>" class="btn btn-sm btn-outline">Đề thi (<?= $counts['cho_duyet_ai'] ?> chờ)</a>
      <a href="<?= e(url('admin/bai_tap.php')) ?>" class="btn btn-sm btn-outline">Bài tập Coding</a>
      <a href="<?= e(url('admin/chuong_hoc.php')) ?>" class="btn btn-sm btn-outline">Chương học</a>
      <a href="<?= e(url('admin/bai_hoc.php')) ?>" class="btn btn-sm btn-outline">Bài học &amp; TL</a>
      <a href="<?= e(url('admin/cai_dat.php')) ?>" class="btn btn-sm btn-primary">Cấu hình &amp; Log</a>
    </div>
  </div>
</div>

<div class="grid-3" style="margin-bottom:20px;">
  <div class="aq-card"><div style="font-size:12px;color:var(--text-muted);">TỔNG TÀI KHOẢN / HOẠT ĐỘNG</div><div style="font-size:26px;font-weight:800;color:var(--accent-primary);"><?= $counts['tai_khoan'] ?> / <?= $counts['hoat_dong'] ?></div></div>
  <div class="aq-card"><div style="font-size:12px;color:var(--text-muted);">CÂU HỎI / ĐỀ THI</div><div style="font-size:26px;font-weight:800;color:var(--accent-success);"><?= $counts['cau_hoi'] ?> / <?= $counts['de_thi'] ?></div></div>
  <div class="aq-card"><div style="font-size:12px;color:var(--text-muted);">BÀI CODING / LƯỢT THI</div><div style="font-size:26px;font-weight:800;color:var(--accent-warning);"><?= $counts['bai_tap'] ?> / <?= $counts['bai_thi_da_lam'] ?></div></div>
</div>

<div class="grid-2">
  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:12px;"><i class="fa-solid fa-chart-line" style="color:var(--accent-primary);"></i> Tăng trưởng người dùng</h2>
    <canvas id="adminGrowthChart" height="190"></canvas>
  </div>
  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:12px;"><i class="fa-solid fa-list-ul" style="color:var(--accent-info);"></i> Nhật ký hoạt động mới nhất</h2>
    <div style="display:flex;flex-direction:column;gap:8px;max-height:260px;overflow-y:auto;">
      <?php foreach ($recentLogs as $lg): ?>
        <div style="padding:8px 10px;border-radius:8px;background:var(--bg-elevated);font-size:13px;">
          <div style="display:flex;justify-content:space-between;">
            <strong><?= e($lg['hanh_dong']) ?></strong>
            <span class="aq-badge"><?= e($lg['muc_do_log']) ?></span>
          </div>
          <div style="font-size:12px;color:var(--text-muted);"><?= e($lg['ten_tai_khoan'] ?: 'Hệ thống') ?> &bull; <?= e($lg['mo_ta']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const ctx = document.getElementById('adminGrowthChart');
  if (!ctx || typeof Chart === 'undefined') return;
  new Chart(ctx, {
    type: 'line',
    data: {
      labels: <?= json_encode(array_column($growth, 'ngay')) ?>,
      datasets: [{
        label: 'Tài khoản đăng ký mới',
        data: <?= json_encode(array_map('intval', array_column($growth, 'so_luong'))) ?>,
        borderColor: '#0ea5e9',
        backgroundColor: 'rgba(14,165,233,0.18)',
        fill: true,
        tension: 0.35
      }]
    },
    options: { responsive: true }
  });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
