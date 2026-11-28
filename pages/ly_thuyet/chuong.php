<?php
/**
 * Trang học theo chương: Danh sách bài học, nút thi cuối chương và Tài liệu tham khảo chính thức.
 */
require_once __DIR__ . '/../../core/permission.php';

$currentUser = require_login();
$pdo = get_db();
$uid = (int) $currentUser['id'];
$chuongId = (int) ($_GET['id'] ?? 1);

$chapters = lay_trang_thai_chuong_nguoi_dung($pdo, $uid, is_admin($currentUser));
$chapter = null;
foreach ($chapters as $ch) {
    if ((int) $ch['id'] === $chuongId) {
        $chapter = $ch;
        break;
    }
}

if (!$chapter) {
    set_flash('error', 'Không tìm thấy chương học này.');
    redirect('pages/ly_thuyet/index.php');
}

if (!$chapter['da_mo_khoa']) {
    set_flash('warning', 'Bạn cần đạt tối thiểu 8/10 điểm ở chương trước để mở khóa ' . $chapter['ten_chuong'] . '.');
    redirect('pages/ly_thuyet/index.php');
}

$lessonsStmt = $pdo->prepare('
    SELECT bh.*, COALESCE(td.da_hoan_thanh, 0) AS da_hoan_thanh, COALESCE(td.yeu_thich, 0) AS yeu_thich
    FROM bai_hoc bh
    LEFT JOIN tien_do_hoc td ON td.bai_hoc_id = bh.id AND td.nguoi_dung_id = ?
    WHERE bh.chuong_id = ? AND bh.is_active = 1
    ORDER BY bh.thu_tu ASC
');
$lessonsStmt->execute([$uid, $chuongId]);
$lessons = $lessonsStmt->fetchAll();

$refsStmt = $pdo->prepare('SELECT * FROM tai_lieu_tham_khao WHERE chuong_id = ? ORDER BY id ASC');
$refsStmt->execute([$chuongId]);
$references = $refsStmt->fetchAll();

$examStmt = $pdo->prepare('SELECT id, ten_de_thi, so_cau_hoi, thoi_gian_phut FROM de_thi WHERE chuong_id = ? AND loai_de = "cuoi_chuong" AND is_active = 1 LIMIT 1');
$examStmt->execute([$chuongId]);
$finalExam = $examStmt->fetch();

$pageTitle = $chapter['ma_chuong'] . ': ' . $chapter['ten_chuong'] . ' – AlgoQuest';
$activeNav = 'ly_thuyet';
$aiContext = ['page' => 'Trang Chương ' . $chapter['thu_tu'], 'chuong_id' => $chuongId];
include __DIR__ . '/../../includes/header.php';
?>

<div style="margin-bottom:14px;">
  <a href="<?= e(url('pages/ly_thuyet/index.php')) ?>" style="font-size:13.5px;"><i class="fa-solid fa-arrow-left"></i> Quay lại Lộ trình 8 chương</a>
</div>

<div class="aq-card" style="margin-bottom:20px;border-left:4px solid <?= e($chapter['mau_sac']) ?>;">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px;">
    <div>
      <span class="aq-badge badge-info" style="margin-bottom:8px;"><?= e($chapter['ma_chuong']) ?></span>
      <h1 style="margin:0 0 6px;font-size:24px;font-weight:800;"><?= e($chapter['ten_chuong']) ?></h1>
      <p style="margin:0;color:var(--text-secondary);"><?= e($chapter['mo_ta']) ?></p>
    </div>
    <?php if ($finalExam): ?>
      <a href="<?= e(url('pages/tu_hoc/lam_bai.php?de_thi_id=' . (int) $finalExam['id'])) ?>" class="btn btn-success">
        <i class="fa-solid fa-award"></i> Thi cuối chương (<?= (int) $finalExam['so_cau_hoi'] ?> câu &bull; Cần &ge; 8/10)
      </a>
    <?php endif; ?>
  </div>
</div>

<div class="aq-card" style="margin-bottom:20px;">
  <div class="aq-card-header">
    <h2 class="aq-card-title"><i class="fa-solid fa-book-open" style="color:var(--accent-primary);"></i> Danh sách bài học trong chương</h2>
    <span class="aq-badge"><?= $chapter['so_bai_da_hoc'] ?>/<?= $chapter['tong_bai_hoc'] ?> hoàn thành</span>
  </div>

  <div style="display:flex;flex-direction:column;gap:12px;">
    <?php foreach ($lessons as $l): ?>
      <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;padding:14px 16px;border-radius:12px;background:var(--bg-elevated);border:1px solid var(--border-color);flex-wrap:wrap;">
        <div style="flex:1;min-width:220px;">
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
            <span class="aq-badge">Bài <?= (int) $l['thu_tu'] ?></span>
            <?php if ((int) $l['da_hoan_thanh']): ?>
              <span class="aq-badge badge-success"><i class="fa-solid fa-check"></i> Đã học</span>
            <?php endif; ?>
            <?php if ((int) $l['yeu_thich']): ?>
              <span class="aq-badge badge-warning"><i class="fa-solid fa-star"></i> Yêu thích</span>
            <?php endif; ?>
            <span style="font-size:12px;color:var(--text-muted);"><i class="fa-regular fa-clock"></i> <?= (int) $l['thoi_gian_doc_phut'] ?> phút &bull; +<?= (int) $l['xp_thuong'] ?> XP</span>
          </div>
          <div style="font-weight:700;font-size:16px;margin-bottom:3px;"><?= e($l['tieu_de']) ?></div>
          <div style="font-size:13.5px;color:var(--text-secondary);"><?= e($l['tom_tat']) ?></div>
        </div>
        <a href="<?= e(url('pages/ly_thuyet/bai_hoc.php?id=' . (int) $l['id'])) ?>" class="btn btn-primary">
          <?= (int) $l['da_hoan_thanh'] ? 'Ôn lại bài' : 'Học ngay' ?> <i class="fa-solid fa-chevron-right"></i>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="aq-card">
  <div class="aq-card-header">
    <h2 class="aq-card-title"><i class="fa-solid fa-arrow-up-right-from-square" style="color:var(--accent-warning);"></i> Tài liệu tham khảo uy tín</h2>
  </div>
  <?php if (!$references): ?>
    <p style="color:var(--text-muted);">Chưa có tài liệu tham khảo cho chương này.</p>
  <?php else: ?>
    <div class="grid-2">
      <?php foreach ($references as $ref): ?>
        <a href="<?= e($ref['url_nguon']) ?>" target="_blank" rel="noopener noreferrer" class="aq-card aq-card-hover" style="padding:14px;display:block;color:var(--text-primary);background:var(--bg-elevated);">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
            <span class="aq-badge badge-info"><?= e($ref['ten_nguon']) ?></span>
            <i class="fa-solid fa-up-right-from-square" style="font-size:12px;color:var(--text-muted);"></i>
          </div>
          <div style="font-weight:700;font-size:14.5px;margin-bottom:4px;"><?= e($ref['tieu_de']) ?></div>
          <div style="font-size:13px;color:var(--text-secondary);"><?= e($ref['mo_ta']) ?></div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
