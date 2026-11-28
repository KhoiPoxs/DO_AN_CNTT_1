<?php
/**
 * Quản lý Bài học, Nội dung lý thuyết, Hình ảnh, Video & Tài liệu tham khảo (Admin).
 */
require_once __DIR__ . '/../core/permission.php';

$currentUser = require_admin();
$pdo = get_db();
$chapters = $pdo->query('SELECT id, ma_chuong, ten_chuong FROM chuong_hoc ORDER BY thu_tu ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'save_lesson') {
        $id = (int) ($_POST['id'] ?? 0);
        $data = [
            (int) $_POST['chuong_id'],
            (int) $_POST['thu_tu'],
            trim((string) $_POST['ma_bai']),
            trim((string) $_POST['tieu_de']),
            trim((string) $_POST['tom_tat']),
            (string) $_POST['noi_dung_ly_thuyet'],
            (string) $_POST['do_phuc_tap_thoi_gian'],
            (string) $_POST['do_phuc_tap_bo_nho'],
            (string) $_POST['ma_nguon_mau'],
            trim((string) $_POST['hinh_anh_url']) ?: null,
            trim((string) $_POST['video_url']) ?: null,
            (int) $_POST['xp_thuong'],
        ];
        if ($id > 0) {
            $data[] = $id;
            $pdo->prepare('UPDATE bai_hoc SET chuong_id=?, thu_tu=?, ma_bai=?, tieu_de=?, tom_tat=?, noi_dung_ly_thuyet=?, do_phuc_tap_thoi_gian=?, do_phuc_tap_bo_nho=?, ma_nguon_mau=?, hinh_anh_url=?, video_url=?, xp_thuong=? WHERE id=?')
                ->execute($data);
            set_flash('success', 'Đã cập nhật bài học.');
        } else {
            $pdo->prepare('INSERT INTO bai_hoc (chuong_id, thu_tu, ma_bai, tieu_de, tom_tat, noi_dung_ly_thuyet, do_phuc_tap_thoi_gian, do_phuc_tap_bo_nho, ma_nguon_mau, hinh_anh_url, video_url, xp_thuong) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute($data);
            set_flash('success', 'Đã thêm bài học mới.');
        }
    } elseif ($act === 'del_lesson') {
        $pdo->prepare('DELETE FROM bai_hoc WHERE id = ?')->execute([(int) $_POST['id']]);
        set_flash('success', 'Đã xóa bài học.');
    } elseif ($act === 'add_ref') {
        $pdo->prepare('INSERT INTO tai_lieu_tham_khao (chuong_id, tieu_de, mo_ta, url_nguon, ten_nguon) VALUES (?, ?, ?, ?, ?)')
            ->execute([(int) $_POST['chuong_id'], trim((string) $_POST['tieu_de']), trim((string) $_POST['mo_ta']), trim((string) $_POST['url_nguon']), trim((string) $_POST['ten_nguon'])]);
        set_flash('success', 'Đã thêm tài liệu tham khảo.');
    } elseif ($act === 'del_ref') {
        $pdo->prepare('DELETE FROM tai_lieu_tham_khao WHERE id = ?')->execute([(int) $_POST['ref_id']]);
        set_flash('success', 'Đã xóa tài liệu tham khảo.');
    }
    redirect('admin/bai_hoc.php');
}

$editId = (int) ($_GET['edit'] ?? 0);
$editL = null;
if ($editId > 0) {
    $st = $pdo->prepare('SELECT * FROM bai_hoc WHERE id = ?');
    $st->execute([$editId]);
    $editL = $st->fetch();
}

$lessons = $pdo->query('SELECT bh.*, c.ma_chuong FROM bai_hoc bh INNER JOIN chuong_hoc c ON c.id = bh.chuong_id ORDER BY c.thu_tu ASC, bh.thu_tu ASC')->fetchAll();
$refs = $pdo->query('SELECT tl.*, c.ma_chuong FROM tai_lieu_tham_khao tl INNER JOIN chuong_hoc c ON c.id = tl.chuong_id ORDER BY c.thu_tu ASC, tl.id ASC')->fetchAll();

$pageTitle = 'Quản lý Bài học & Tài liệu – AlgoQuest Admin';
$activeNav = 'admin';
$hideRightRail = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:20px;">
  <a href="<?= e(url('admin/index.php')) ?>" style="font-size:13px;">&larr; Dashboard Admin</a>
  <h1 style="margin:4px 0 0;font-size:22px;font-weight:800;">Quản lý Bài học Lý thuyết &amp; Tài liệu tham khảo</h1>
</div>

<div class="grid-2" style="margin-bottom:20px;">
  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:12px;"><?= $editL ? 'Sửa bài học #' . (int) $editL['id'] : 'Thêm bài học mới' ?></h2>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_lesson">
      <input type="hidden" name="id" value="<?= (int) ($editL['id'] ?? 0) ?>">
      <div class="grid-3">
        <div class="form-group"><label class="form-label">Chương</label>
          <select name="chuong_id" class="form-select"><?php foreach ($chapters as $c): ?><option value="<?= (int) $c['id'] ?>" <?= ($editL && (int) $editL['chuong_id'] === (int) $c['id']) ? 'selected' : '' ?>><?= e($c['ma_chuong']) ?></option><?php endforeach; ?></select>
        </div>
        <div class="form-group"><label class="form-label">Mã bài</label><input type="text" name="ma_bai" class="form-control" required value="<?= e($editL['ma_bai'] ?? '') ?>" placeholder="CH01-B04"></div>
        <div class="form-group"><label class="form-label">Thứ tự / XP</label>
          <div style="display:flex;gap:6px;">
            <input type="number" name="thu_tu" class="form-control" value="<?= (int) ($editL['thu_tu'] ?? 4) ?>">
            <input type="number" name="xp_thuong" class="form-control" value="<?= (int) ($editL['xp_thuong'] ?? 25) ?>">
          </div>
        </div>
      </div>
      <div class="form-group"><label class="form-label">Tiêu đề bài học</label><input type="text" name="tieu_de" class="form-control" required value="<?= e($editL['tieu_de'] ?? '') ?>"></div>
      <div class="form-group"><label class="form-label">Tóm tắt</label><input type="text" name="tom_tat" class="form-control" value="<?= e($editL['tom_tat'] ?? '') ?>"></div>
      <div class="form-group"><label class="form-label">Nội dung lý thuyết (HTML)</label><textarea name="noi_dung_ly_thuyet" class="form-control" rows="4" required><?= e($editL['noi_dung_ly_thuyet'] ?? '') ?></textarea></div>
      <div class="grid-2">
        <div class="form-group"><label class="form-label">Độ phức tạp thời gian</label><input type="text" name="do_phuc_tap_thoi_gian" class="form-control" value="<?= e($editL['do_phuc_tap_thoi_gian'] ?? 'O(n)') ?>"></div>
        <div class="form-group"><label class="form-label">Độ phức tạp bộ nhớ</label><input type="text" name="do_phuc_tap_bo_nho" class="form-control" value="<?= e($editL['do_phuc_tap_bo_nho'] ?? 'O(1)') ?>"></div>
      </div>
      <div class="grid-2">
        <div class="form-group"><label class="form-label">URL Hình ảnh minh họa</label><input type="text" name="hinh_anh_url" class="form-control" value="<?= e($editL['hinh_anh_url'] ?? '') ?>"></div>
        <div class="form-group"><label class="form-label">URL Video (nếu có)</label><input type="text" name="video_url" class="form-control" value="<?= e($editL['video_url'] ?? '') ?>"></div>
      </div>
      <div class="form-group"><label class="form-label">Mã nguồn mẫu</label><textarea name="ma_nguon_mau" class="form-control" rows="3"><?= e($editL['ma_nguon_mau'] ?? '') ?></textarea></div>
      <button type="submit" class="btn btn-primary"><?= $editL ? 'Cập nhật bài học' : '+ Thêm bài học' ?></button>
    </form>
  </div>

  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:12px;">Thêm Tài liệu tham khảo</h2>
    <form method="POST" style="margin-bottom:16px;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_ref">
      <div class="grid-2">
        <div class="form-group"><label class="form-label">Chương</label>
          <select name="chuong_id" class="form-select"><?php foreach ($chapters as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['ma_chuong']) ?></option><?php endforeach; ?></select>
        </div>
        <div class="form-group"><label class="form-label">Tên nguồn (GeeksforGeeks...)</label><input type="text" name="ten_nguon" class="form-control" required></div>
      </div>
      <div class="form-group"><label class="form-label">Tiêu đề tài liệu</label><input type="text" name="tieu_de" class="form-control" required></div>
      <div class="form-group"><label class="form-label">URL chính thức</label><input type="url" name="url_nguon" class="form-control" required placeholder="https://..."></div>
      <div class="form-group"><label class="form-label">Mô tả ngắn</label><input type="text" name="mo_ta" class="form-control"></div>
      <button type="submit" class="btn btn-success btn-sm">+ Thêm tài liệu</button>
    </form>

    <div style="max-height:240px;overflow-y:auto;">
      <?php foreach ($refs as $r): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:7px 0;border-bottom:1px solid var(--border-color);font-size:12.5px;">
          <span><strong>[<?= e($r['ma_chuong']) ?>] <?= e($r['ten_nguon']) ?>:</strong> <?= e($r['tieu_de']) ?></span>
          <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="del_ref"><input type="hidden" name="ref_id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-danger">Xóa</button></form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="aq-card">
  <div class="table-wrap">
    <table class="aq-table">
      <thead><tr><th>Mã</th><th>Chương</th><th>Tiêu đề</th><th>XP</th><th>Thao tác</th></tr></thead>
      <tbody>
        <?php foreach ($lessons as $l): ?>
          <tr>
            <td><code><?= e($l['ma_bai']) ?></code></td>
            <td><?= e($l['ma_chuong']) ?></td>
            <td><strong><?= e($l['tieu_de']) ?></strong></td>
            <td>+<?= (int) $l['xp_thuong'] ?></td>
            <td>
              <div style="display:flex;gap:6px;">
                <a href="<?= e(url('admin/bai_hoc.php?edit=' . (int) $l['id'])) ?>" class="btn btn-sm btn-outline">Sửa</a>
                <form method="POST" onsubmit="return confirm('Xóa bài học?')"><?= csrf_field() ?><input type="hidden" name="action" value="del_lesson"><input type="hidden" name="id" value="<?= (int) $l['id'] ?>"><button class="btn btn-sm btn-danger">Xóa</button></form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
