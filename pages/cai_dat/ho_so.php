<?php
/**
 * Trang Hồ sơ cá nhân & Hồ sơ công khai người chơi (theo phong cách Gamified Profile + Xuất báo cáo học tập PDF).
 */
require_once __DIR__ . '/../../core/permission.php';

$currentUser = current_user();
$pdo = get_db();

$viewId = (int) ($_GET['id'] ?? ($currentUser['id'] ?? 0));
if ($viewId <= 0) {
    redirect('login.php');
}

$stmt = $pdo->prepare('SELECT id, ten_tai_khoan, ho_ten, anh_dai_dien, tieu_su, tong_xp, cap_do, chuoi_ngay_hoc, ho_so_cong_khai, hien_thanh_tich, created_at FROM nguoi_dung WHERE id = ? AND trang_thai = "hoat_dong" LIMIT 1');
$stmt->execute([$viewId]);
$profile = $stmt->fetch();

if (!$profile) {
    set_flash('error', 'Không tìm thấy hồ sơ người dùng.');
    redirect('dashboard.php');
}

$isOwner = ($currentUser && (int) $currentUser['id'] === $viewId);
if (!$isOwner && !(int) $profile['ho_so_cong_khai']) {
    set_flash('warning', 'Người dùng này đã đặt hồ sơ ở chế độ riêng tư.');
    redirect('pages/bang_xep_hang/index.php');
}

$lvl = tinh_cap_do_tu_xp((int) $profile['tong_xp']);

$friendCount = (int) $pdo->query("SELECT COUNT(*) FROM ket_ban WHERE (nguoi_gui_id = $viewId OR nguoi_nhan_id = $viewId) AND trang_thai = 'da_ket_ban'")->fetchColumn();
$lessonsDone = (int) $pdo->query("SELECT COUNT(*) FROM tien_do_hoc WHERE nguoi_dung_id = $viewId AND da_hoan_thanh = 1")->fetchColumn();
$codingSolved = (int) $pdo->query("SELECT COUNT(DISTINCT bai_tap_id) FROM bai_nop WHERE nguoi_dung_id = $viewId AND trang_thai = 'dat'")->fetchColumn();

$badges = [];
if ($isOwner || (int) $profile['hien_thanh_tich']) {
    $bStmt = $pdo->prepare('
        SELECT tt.*, nt.dat_duoc_luc FROM nguoi_dung_thanh_tich nt
        INNER JOIN thanh_tich tt ON tt.id = nt.thanh_tich_id
        WHERE nt.nguoi_dung_id = ? ORDER BY nt.dat_duoc_luc DESC
    ');
    $bStmt->execute([$viewId]);
    $badges = $bStmt->fetchAll();
}

$quizHistory = $pdo->prepare('
    SELECT kq.thang_diem_10, kq.so_cau_dung, kq.tong_cau, kq.created_at, ch.ma_chuong, dt.ten_de_thi
    FROM ket_qua_thi kq
    LEFT JOIN chuong_hoc ch ON ch.id = kq.chuong_id
    LEFT JOIN de_thi dt ON dt.id = kq.de_thi_id
    WHERE kq.nguoi_dung_id = ? ORDER BY kq.created_at DESC LIMIT 8
');
$quizHistory->execute([$viewId]);
$qRows = $quizHistory->fetchAll();

$pageTitle = $profile['ho_ten'] . ' – Hồ sơ AlgoQuest';
$activeNav = $isOwner ? 'ho_so' : '';
$hideRightRail = true;
include __DIR__ . '/../../includes/header.php';
?>

<div class="aq-card" style="padding:0;overflow:hidden;margin-bottom:20px;">
  <div style="height:110px;background:var(--accent-primary);"></div>
  <div style="padding:0 24px 24px;display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:16px;margin-top:-44px;">
    <div style="display:flex;align-items:flex-end;gap:16px;flex-wrap:wrap;">
      <img src="<?= e(url($profile['anh_dai_dien'])) ?>" alt="Avatar" style="width:96px;height:96px;border-radius:50%;object-fit:cover;border:4px solid var(--bg-surface);background:var(--bg-surface);">
      <div style="padding-top:48px;">
        <h1 style="margin:0;font-size:24px;font-weight:800;"><?= e($profile['ho_ten']) ?></h1>
        <div style="font-size:13.5px;color:var(--text-muted);">@<?= e($profile['ten_tai_khoan']) ?> &bull; <?= $friendCount ?> bạn bè &bull; Tham gia <?= date('m/Y', strtotime($profile['created_at'])) ?></div>
        <?php if (!empty($profile['tieu_su'])): ?>
          <p style="margin:6px 0 0;font-size:13.5px;color:var(--text-secondary);"><?= e($profile['tieu_su']) ?></p>
        <?php endif; ?>
      </div>
    </div>
    <div class="no-print" style="display:flex;gap:8px;">
      <?php if ($isOwner): ?>
        <a href="<?= e(url('pages/cai_dat/index.php')) ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-pen"></i> Sửa hồ sơ &amp; Avatar</a>
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()"><i class="fa-solid fa-file-pdf"></i> Xuất kết quả học tập PDF</button>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="grid-4" style="margin-bottom:20px;">
  <div class="aq-card"><div style="font-size:12px;color:var(--text-muted);">STREAK</div><div style="font-size:22px;font-weight:800;color:#f97316;"><?= (int) $profile['chuoi_ngay_hoc'] ?> ngày</div></div>
  <div class="aq-card"><div style="font-size:12px;color:var(--text-muted);">TỔNG XP</div><div style="font-size:22px;font-weight:800;color:var(--accent-primary);"><?= number_format((int) $profile['tong_xp']) ?></div></div>
  <div class="aq-card"><div style="font-size:12px;color:var(--text-muted);">CẤP ĐỘ</div><div style="font-size:22px;font-weight:800;color:var(--accent-purple);">Cấp <?= $lvl['cap_do'] ?></div></div>
  <div class="aq-card"><div style="font-size:12px;color:var(--text-muted);">BÀI HỌC / CODING</div><div style="font-size:22px;font-weight:800;color:var(--accent-success);"><?= $lessonsDone ?> / <?= $codingSolved ?></div></div>
</div>

<div class="grid-2">
  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:12px;"><i class="fa-solid fa-trophy" style="color:#fbbf24;"></i> Tủ trưng bày Huy hiệu</h2>
    <?php if (!$badges): ?>
      <p style="color:var(--text-muted);font-size:13.5px;">Chưa có huy hiệu hiển thị.</p>
    <?php else: ?>
      <div class="grid-2" style="gap:10px;">
        <?php foreach ($badges as $b): ?>
          <div style="padding:10px;border-radius:10px;background:var(--bg-elevated);display:flex;align-items:center;gap:10px;">
            <i class="fa-solid <?= e($b['bieu_tuong']) ?>" style="font-size:18px;color:<?= e($b['mau_sac']) ?>;"></i>
            <div>
              <div style="font-weight:700;font-size:13px;"><?= e($b['ten_thanh_tich']) ?></div>
              <div style="font-size:11px;color:var(--text-muted);"><?= date('d/m/Y', strtotime($b['dat_duoc_luc'])) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:12px;"><i class="fa-solid fa-chart-line" style="color:var(--accent-info);"></i> Kết quả kiểm tra gần đây</h2>
    <?php if (!$qRows): ?>
      <p style="color:var(--text-muted);font-size:13.5px;">Chưa có lịch sử làm bài.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="aq-table">
          <thead><tr><th>Bài thi</th><th>Đúng</th><th>Điểm</th></tr></thead>
          <tbody>
            <?php foreach ($qRows as $qr): ?>
              <tr>
                <td><?= e($qr['ten_de_thi'] ?: ($qr['ma_chuong'] ?: 'Luyện tập')) ?></td>
                <td><?= (int) $qr['so_cau_dung'] ?>/<?= (int) $qr['tong_cau'] ?></td>
                <td><strong><?= number_format((float) $qr['thang_diem_10'], 1) ?></strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
