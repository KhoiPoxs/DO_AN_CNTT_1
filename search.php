<?php
/**
 * Tìm kiếm toàn website: Bài học, Bài tập Coding Arena, Đề thi công khai, Người chơi.
 */
require_once __DIR__ . '/core/permission.php';

$currentUser = current_user();
$pdo = get_db();
$q = trim((string) ($_GET['q'] ?? ''));

$lessons = [];
$problems = [];
$exams = [];
$users = [];

if ($q !== '') {
    $like = '%' . $q . '%';
    $stL = $pdo->prepare('
        SELECT bh.id, bh.tieu_de, bh.tom_tat, ch.ma_chuong, ch.ten_chuong
        FROM bai_hoc bh INNER JOIN chuong_hoc ch ON ch.id = bh.chuong_id
        WHERE bh.is_active = 1 AND (bh.tieu_de LIKE ? OR bh.tom_tat LIKE ? OR ch.ten_chuong LIKE ?)
        LIMIT 12
    ');
    $stL->execute([$like, $like, $like]);
    $lessons = $stL->fetchAll();

    $stP = $pdo->prepare('
        SELECT id, ma_bai_tap, ten_bai_tap, nhom_kien_thuc, muc_do
        FROM bai_tap WHERE is_active = 1 AND (ten_bai_tap LIKE ? OR nhom_kien_thuc LIKE ?)
        LIMIT 10
    ');
    $stP->execute([$like, $like]);
    $problems = $stP->fetchAll();

    $stE = $pdo->prepare('
        SELECT id, ma_de, ten_de_thi, so_cau_hoi, thoi_gian_phut
        FROM de_thi WHERE is_active = 1 AND trang_thai_duyet = "da_duyet" AND che_do_cong_khai = 1 AND ten_de_thi LIKE ?
        LIMIT 8
    ');
    $stE->execute([$like]);
    $exams = $stE->fetchAll();

    $stU = $pdo->prepare('
        SELECT id, ho_ten, ten_tai_khoan, anh_dai_dien, cap_do, tong_xp
        FROM nguoi_dung WHERE trang_thai = "hoat_dong" AND ho_so_cong_khai = 1 AND (ho_ten LIKE ? OR ten_tai_khoan LIKE ?)
        LIMIT 8
    ');
    $stU->execute([$like, $like]);
    $users = $stU->fetchAll();
}

$pageTitle = 'Tìm kiếm: ' . ($q ?: 'Toàn hệ thống') . ' – AlgoQuest';
$hideRightRail = true;
include __DIR__ . '/includes/header.php';
?>

<div class="aq-card" style="margin-bottom:20px;">
  <h1 style="margin:0 0 12px;font-size:22px;"><i class="fa-solid fa-magnifying-glass" style="color:var(--accent-primary);"></i> Tìm kiếm toàn hệ thống</h1>
  <form method="GET" style="display:flex;gap:10px;">
    <input type="text" name="q" class="form-control" value="<?= e($q) ?>" placeholder="Nhập từ khóa: Big-O, Linked List, Dijkstra, Quick Sort, tên người dùng...">
    <button type="submit" class="btn btn-primary">Tìm kiếm</button>
  </form>
</div>

<?php if ($q !== ''): ?>
  <div class="grid-2">
    <div class="aq-card">
      <h3 class="aq-card-title" style="margin-bottom:12px;"><i class="fa-solid fa-book" style="color:var(--accent-primary);"></i> Bài học lý thuyết (<?= count($lessons) ?>)</h3>
      <?php if (!$lessons): ?><p style="color:var(--text-muted);">Không tìm thấy bài học phù hợp.</p><?php endif; ?>
      <?php foreach ($lessons as $l): ?>
        <div style="padding:10px 0;border-bottom:1px solid var(--border-color);">
          <a href="<?= e(url('pages/ly_thuyet/bai_hoc.php?id=' . (int) $l['id'])) ?>" style="font-weight:700;"><?= e($l['tieu_de']) ?></a>
          <div style="font-size:12px;color:var(--text-muted);"><?= e($l['ma_chuong']) ?> - <?= e($l['ten_chuong']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="aq-card">
      <h3 class="aq-card-title" style="margin-bottom:12px;"><i class="fa-solid fa-code" style="color:var(--accent-success);"></i> Bài tập Coding Arena (<?= count($problems) ?>)</h3>
      <?php if (!$problems): ?><p style="color:var(--text-muted);">Không tìm thấy bài tập lập trình phù hợp.</p><?php endif; ?>
      <?php foreach ($problems as $p): ?>
        <div style="padding:10px 0;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
          <a href="<?= e(url('pages/thuc_hanh/index.php?id=' . (int) $p['id'])) ?>" style="font-weight:700;"><?= e($p['ten_bai_tap']) ?></a>
          <span class="aq-badge badge-info"><?= e($p['nhom_kien_thuc']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="aq-card">
      <h3 class="aq-card-title" style="margin-bottom:12px;"><i class="fa-solid fa-file-lines" style="color:var(--accent-warning);"></i> Đề thi công khai (<?= count($exams) ?>)</h3>
      <?php if (!$exams): ?><p style="color:var(--text-muted);">Không tìm thấy đề thi phù hợp.</p><?php endif; ?>
      <?php foreach ($exams as $ex): ?>
        <div style="padding:10px 0;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
          <a href="<?= e(url('pages/tu_hoc/lam_bai.php?de_thi_id=' . (int) $ex['id'])) ?>" style="font-weight:700;"><?= e($ex['ten_de_thi']) ?></a>
          <span class="aq-badge"><?= (int) $ex['so_cau_hoi'] ?> câu &bull; <?= (int) $ex['thoi_gian_phut'] ?>p</span>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="aq-card">
      <h3 class="aq-card-title" style="margin-bottom:12px;"><i class="fa-solid fa-users" style="color:var(--accent-purple);"></i> Học viên (<?= count($users) ?>)</h3>
      <?php if (!$users): ?><p style="color:var(--text-muted);">Không tìm thấy người chơi phù hợp.</p><?php endif; ?>
      <?php foreach ($users as $u): ?>
        <a href="<?= e(url('pages/cai_dat/ho_so.php?id=' . (int) $u['id'])) ?>" style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--border-color);color:var(--text-primary);">
          <img src="<?= e(url($u['anh_dai_dien'])) ?>" alt="Avatar" style="width:32px;height:32px;border-radius:50%;">
          <div style="flex:1;"><strong><?= e($u['ho_ten']) ?></strong> <span style="color:var(--text-muted);">@<?= e($u['ten_tai_khoan']) ?></span></div>
          <span class="aq-badge badge-info"><?= number_format((int) $u['tong_xp']) ?> XP</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
