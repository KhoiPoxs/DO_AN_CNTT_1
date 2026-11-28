<?php
/**
 * Trang Chứng chỉ hoàn thành khóa học & Xuất chứng chỉ PDF.
 * Không cấp chứng chỉ nếu chưa vượt qua toàn bộ 8 chương chính (>= 8/10).
 */
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/../../core/xp_engine.php';

$currentUser = require_login();
$pdo = get_db();
$uid = (int) $currentUser['id'];

$chapters = lay_trang_thai_chuong_nguoi_dung($pdo, $uid, is_admin($currentUser));
$passedCount = 0;
foreach ($chapters as $ch) {
    if ($ch['da_vuot_qua']) $passedCount++;
}
$totalChapters = count($chapters);
$cert = kiem_tra_va_cap_chung_chi($pdo, $uid);

$pageTitle = 'Chứng chỉ hoàn thành khóa học – AlgoQuest';
$activeNav = 'chung_chi';
$hideRightRail = true;
include __DIR__ . '/../../includes/header.php';
?>

<div class="aq-card no-print" style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
  <div>
    <h1 style="margin:0 0 4px;font-size:23px;font-weight:800;"><i class="fa-solid fa-certificate" style="color:#fbbf24;"></i> Chứng chỉ hoàn thành khóa học</h1>
    <p style="margin:0;color:var(--text-secondary);font-size:13.5px;">Tiến độ điều kiện: Đã vượt qua <strong><?= $passedCount ?> / <?= $totalChapters ?></strong> chương học chính (&ge; 8/10 điểm mỗi chương).</p>
  </div>
  <div style="display:flex;gap:10px;">
    <a href="<?= e(url('pages/chung_chi/xac_minh.php')) ?>" class="btn btn-outline">Tra cứu xác minh mã</a>
    <?php if ($cert && $cert['trang_thai'] === 'hop_le'): ?>
      <button type="button" class="btn btn-primary" onclick="window.print()">
        <i class="fa-solid fa-file-pdf"></i> Tải / In Chứng chỉ PDF
      </button>
    <?php endif; ?>
  </div>
</div>

<?php if (!$cert): ?>
  <div class="aq-card" style="text-align:center;padding:42px 24px;">
    <i class="fa-solid fa-lock" style="font-size:44px;color:var(--text-muted);margin-bottom:14px;"></i>
    <h2 style="margin:0 0 8px;">Chưa đủ điều kiện cấp chứng chỉ</h2>
    <p style="color:var(--text-secondary);max-width:540px;margin:0 auto 18px;">
      Hệ thống chỉ tự động cấp chứng chỉ khi bạn vượt qua bài kiểm tra cuối chương (&ge; 8/10) của <strong>tất cả <?= $totalChapters ?> chương học chính</strong>. Hiện bạn đã hoàn thành <?= $passedCount ?>/<?= $totalChapters ?> chương.
    </p>
    <a href="<?= e(url('pages/ly_thuyet/index.php')) ?>" class="btn btn-primary">Tiếp tục chinh phục các chương còn lại</a>
  </div>
<?php elseif ($cert['trang_thai'] === 'thu_hoi'): ?>
  <div class="alert alert-error">Chứng chỉ mã <code><?= e($cert['ma_chung_chi']) ?></code> hiện đang ở trạng thái bị thu hồi bởi quản trị viên.</div>
<?php else: ?>
  <div id="certificatePrintable" style="background:linear-gradient(135deg,#0f172a,#1e293b);color:#f8fafc;border:8px double #fbbf24;border-radius:18px;padding:48px 42px;text-align:center;box-shadow:var(--shadow-md);max-width:920px;margin:0 auto;">
    <div style="display:inline-flex;align-items:center;gap:10px;font-size:22px;font-weight:800;color:#38bdf8;margin-bottom:10px;">
      <i class="fa-solid fa-diagram-project"></i> ALGOQUEST ACADEMY
    </div>
    <div style="font-size:13px;letter-spacing:0.25em;color:#fbbf24;text-transform:uppercase;margin-bottom:18px;">CHỨNG NHẬN HOÀN THÀNH KHÓA HỌC</div>
    <h2 style="font-size:28px;margin:0 0 12px;font-weight:800;"><?= e($cert['ten_khoa_hoc']) ?></h2>
    <p style="color:#cbd5e1;font-size:15px;margin:0 0 16px;">Trân trọng trao tặng chứng chỉ này cho học viên</p>
    <div style="font-size:36px;font-weight:800;color:#fbbf24;margin-bottom:16px;"><?= e($cert['ho_ten_tren_chung_chi']) ?></div>
    <p style="color:#94a3b8;max-width:640px;margin:0 auto 28px;font-size:14.5px;">
      Đã hoàn thành xuất sắc chương trình lý thuyết và vượt qua đầy đủ các bài đánh giá năng lực 8 chương về Cấu trúc dữ liệu &amp; Giải thuật trên nền tảng AlgoQuest.
    </p>
    <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:20px;border-top:1px solid rgba(255,255,255,0.18);padding-top:20px;margin-top:18px;text-align:left;">
      <div>
        <div style="font-size:12px;color:#94a3b8;">Ngày cấp</div>
        <div style="font-weight:700;"><?= date('d/m/Y', strtotime($cert['ngay_cap'])) ?></div>
      </div>
      <div>
        <div style="font-size:12px;color:#94a3b8;">Mã chứng chỉ duy nhất</div>
        <div style="font-family:'JetBrains Mono',monospace;font-weight:700;color:#38bdf8;"><?= e($cert['ma_chung_chi']) ?></div>
      </div>
      <div style="text-align:right;">
        <div style="font-size:12px;color:#94a3b8;">Xác thực hệ thống</div>
        <div style="font-weight:700;color:#34d399;">AlgoQuest Digital Seal &bull; <?= substr(e($cert['chu_ky_so']), 0, 12) ?></div>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
