<?php
/**
 * Quản lý Chương học (Admin).
 */
require_once __DIR__ . '/../core/permission.php';

$currentUser = require_admin();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $thuTu = (int) $_POST['thu_tu'];
        $ma = trim((string) $_POST['ma_chuong']);
        $ten = trim((string) $_POST['ten_chuong']);
        $moTa = trim((string) $_POST['mo_ta']);
        $mau = trim((string) $_POST['mau_sac']) ?: '#5865f2';
        $active = !empty($_POST['is_active']) ? 1 : 0;

        if ($id > 0) {
            $pdo->prepare('UPDATE chuong_hoc SET thu_tu=?, ma_chuong=?, ten_chuong=?, mo_ta=?, mau_sac=?, is_active=? WHERE id=?')
                ->execute([$thuTu, $ma, $ten, $moTa, $mau, $active, $id]);
            set_flash('success', 'Đã cập nhật chương học.');
        } else {
            $pdo->prepare('INSERT INTO chuong_hoc (thu_tu, ma_chuong, ten_chuong, mo_ta, mau_sac, is_active) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$thuTu, $ma, $ten, $moTa, $mau, $active]);
            set_flash('success', 'Đã thêm chương học mới.');
        }
    }
    redirect('admin/chuong_hoc.php');
}

$chapters = $pdo->query('SELECT * FROM chuong_hoc ORDER BY thu_tu ASC')->fetchAll();
$editId = (int) ($_GET['edit'] ?? 0);
$editCh = null;
foreach ($chapters as $c) if ((int) $c['id'] === $editId) $editCh = $c;

$pageTitle = 'Quản lý Chương học – AlgoQuest Admin';
$activeNav = 'admin';
$hideRightRail = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:20px;">
  <a href="<?= e(url('admin/index.php')) ?>" style="font-size:13px;">&larr; Dashboard Admin</a>
  <h1 style="margin:4px 0 0;font-size:22px;font-weight:800;">Quản lý Chương học</h1>
</div>

<div class="aq-card" style="margin-bottom:20px;">
  <h2 class="aq-card-title" style="margin-bottom:12px;"><?= $editCh ? 'Sửa ' . e($editCh['ma_chuong']) : 'Thêm chương học' ?></h2>
  <form method="POST" class="grid-3" style="gap:10px;align-items:end;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int) ($editCh['id'] ?? 0) ?>">
    <div><label class="form-label">Thứ tự</label><input type="number" name="thu_tu" class="form-control" required value="<?= (int) ($editCh['thu_tu'] ?? (count($chapters) + 1)) ?>"></div>
    <div><label class="form-label">Mã chương</label><input type="text" name="ma_chuong" class="form-control" required value="<?= e($editCh['ma_chuong'] ?? '') ?>" placeholder="CH09"></div>
    <div><label class="form-label">Màu sắc</label><input type="color" name="mau_sac" class="form-control" value="<?= e($editCh['mau_sac'] ?? '#5865f2') ?>" style="height:42px;"></div>
    <div class="grid-span-2"><label class="form-label">Tên chương</label><input type="text" name="ten_chuong" class="form-control" required value="<?= e($editCh['ten_chuong'] ?? '') ?>"></div>
    <div><label><input type="checkbox" name="is_active" value="1" <?= (!$editCh || !empty($editCh['is_active'])) ? 'checked' : '' ?>> Hiển thị hoạt động</label></div>
    <div class="grid-span-2"><label class="form-label">Mô tả</label><input type="text" name="mo_ta" class="form-control" value="<?= e($editCh['mo_ta'] ?? '') ?>"></div>
    <div><button type="submit" class="btn btn-success" style="width:100%;"><?= $editCh ? 'Lưu cập nhật' : '+ Thêm chương' ?></button></div>
  </form>
</div>

<div class="aq-card">
  <div class="table-wrap">
  <table class="aq-table">
    <thead><tr><th>TT</th><th>Mã</th><th>Tên chương</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
    <tbody>
      <?php foreach ($chapters as $c): ?>
        <tr>
          <td><?= (int) $c['thu_tu'] ?></td>
          <td><span class="aq-badge"><?= e($c['ma_chuong']) ?></span></td>
          <td><strong><?= e($c['ten_chuong']) ?></strong></td>
          <td><?= (int) $c['is_active'] ? '<span class="aq-badge badge-success">Hoạt động</span>' : '<span class="aq-badge">Ẩn</span>' ?></td>
          <td><a href="<?= e(url('admin/chuong_hoc.php?edit=' . (int) $c['id'])) ?>" class="btn btn-sm btn-outline">Sửa</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
