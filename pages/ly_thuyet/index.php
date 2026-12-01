<?php
/**
 * Trang lộ trình 8 chương học lý thuyết (Journey Map + Yêu thích + Tìm kiếm).
 */
require_once __DIR__ . '/../../core/permission.php';

$currentUser = require_login();
$pdo = get_db();
$uid = (int) $currentUser['id'];
$chapters = lay_trang_thai_chuong_nguoi_dung($pdo, $uid, is_admin($currentUser));

$favStmt = $pdo->prepare('
    SELECT bh.id, bh.tieu_de, ch.ma_chuong
    FROM tien_do_hoc td
    INNER JOIN bai_hoc bh ON bh.id = td.bai_hoc_id
    INNER JOIN chuong_hoc ch ON ch.id = td.chuong_id
    WHERE td.nguoi_dung_id = ? AND td.yeu_thich = 1
    ORDER BY td.updated_at DESC
');
$favStmt->execute([$uid]);
$favorites = $favStmt->fetchAll();

$pageTitle = 'Hành trình học lý thuyết CTDL&GT – AlgoQuest';
$activeNav = 'ly_thuyet';
include __DIR__ . '/../../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
  <div>
    <h1 style="margin:0 0 4px;font-size:23px;font-weight:800;">Lộ trình học Lý thuyết (8 Chương)</h1>
    <p style="margin:0;color:var(--text-secondary);font-size:14px;">Hoàn thành bài học và đạt tối thiểu <strong>8/10</strong> ở bài kiểm tra cuối chương để mở khóa chương tiếp theo.</p>
  </div>
  <a href="<?= e(url('pages/tu_hoc/index.php')) ?>" class="btn btn-primary">
    <i class="fa-solid fa-circle-check"></i> Làm bài kiểm tra chương
  </a>
</div>

<?php if ($favorites): ?>
<div class="aq-card" style="margin-bottom:20px;">
  <h3 class="aq-card-title" style="margin-bottom:10px;"><i class="fa-solid fa-bookmark" style="color:var(--accent-warning);"></i> Bài học đã đánh dấu yêu thích (<?= count($favorites) ?>)</h3>
  <div style="display:flex;flex-wrap:wrap;gap:8px;">
    <?php foreach ($favorites as $f): ?>
      <a href="<?= e(url('pages/ly_thuyet/bai_hoc.php?id=' . (int) $f['id'])) ?>" class="aq-badge badge-warning" style="padding:6px 12px;">
        <i class="fa-solid fa-star"></i> <?= e($f['ma_chuong']) ?>: <?= e($f['tieu_de']) ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<div class="journey-path">
  <?php foreach ($chapters as $ch):
      $pct = $ch['tong_bai_hoc'] > 0 ? (int) round(($ch['so_bai_da_hoc'] / $ch['tong_bai_hoc']) * 100) : 0;
      $locked = !$ch['da_mo_khoa'];
  ?>
    <div class="journey-node-row <?= $locked ? 'locked' : '' ?>">
      <div class="journey-circle" style="background:<?= $locked ? '#475569' : e($ch['mau_sac']) ?>;">
        <i class="fa-solid <?= $locked ? 'fa-lock' : e($ch['bieu_tuong']) ?>"></i>
      </div>
      <div style="flex:1;min-width:0;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px;">
          <span class="aq-badge" style="color:<?= e($ch['mau_sac']) ?>;border-color:<?= e($ch['mau_sac']) ?>55;"><?= e($ch['ma_chuong']) ?></span>
          <?php if ($ch['da_vuot_qua']): ?>
            <span class="aq-badge badge-success"><i class="fa-solid fa-check"></i> Đã vượt qua (<?= number_format($ch['diem_cao_nhat'], 1) ?>/10)</span>
          <?php elseif (!$locked): ?>
            <span class="aq-badge badge-info">Đang mở &bull; Điểm cao nhất: <?= number_format($ch['diem_cao_nhat'], 1) ?>/10</span>
          <?php else: ?>
            <span class="aq-badge"><i class="fa-solid fa-lock"></i> Cần đạt 8/10 chương trước</span>
          <?php endif; ?>
        </div>
        <h2 style="margin:0 0 6px;font-size:18px;font-weight:700;"><?= e($ch['ten_chuong']) ?></h2>
        <p style="margin:0 0 10px;font-size:13.5px;color:var(--text-secondary);"><?= e($ch['mo_ta']) ?></p>
        <div style="display:flex;align-items:center;gap:12px;">
          <div class="progress-track" style="flex:1;height:8px;"><div class="progress-fill" style="width:<?= $pct ?>%;background:<?= e($ch['mau_sac']) ?>;"></div></div>
          <span style="font-size:12.5px;color:var(--text-muted);white-space:nowrap;"><?= $ch['so_bai_da_hoc'] ?>/<?= $ch['tong_bai_hoc'] ?> bài</span>
        </div>
      </div>
      <div class="journey-node-action">
        <?php if (!$locked): ?>
          <a href="<?= e(url('pages/ly_thuyet/chuong.php?id=' . (int) $ch['id'])) ?>" class="btn btn-primary">
            Vào học <i class="fa-solid fa-arrow-right"></i>
          </a>
        <?php else: ?>
          <button type="button" class="btn btn-outline" disabled><i class="fa-solid fa-lock"></i> Đang khóa</button>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
