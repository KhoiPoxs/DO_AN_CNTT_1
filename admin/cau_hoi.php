<?php
/**
 * Quản lý Ngân hàng câu hỏi & Nhập hàng loạt bằng CSV (Admin).
 */
require_once __DIR__ . '/../core/permission.php';

$currentUser = require_admin();
$pdo = get_db();
$chapters = $pdo->query('SELECT id, ma_chuong, ten_chuong FROM chuong_hoc ORDER BY thu_tu ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';

    if ($act === 'create' || $act === 'update') {
        $chuongId = (int) $_POST['chuong_id'];
        $chuDe = trim((string) $_POST['chu_de']);
        $loai = $_POST['loai_cau_hoi'] ?? 'mot_dap_an';
        $mucDo = $_POST['muc_do'] ?? 'de';
        $noiDung = trim((string) $_POST['noi_dung']);
        $code = trim((string) ($_POST['doan_ma_nguon'] ?? '')) ?: null;
        $giaiThich = trim((string) $_POST['giai_thich']);
        $opts = $_POST['dap_an'] ?? [];
        $correctIdxs = array_map('intval', $_POST['dung'] ?? [0]);

        $pdo->beginTransaction();
        try {
            if ($act === 'update') {
                $qid = (int) $_POST['cau_hoi_id'];
                $pdo->prepare('UPDATE cau_hoi SET chuong_id=?, chu_de=?, loai_cau_hoi=?, muc_do=?, noi_dung=?, doan_ma_nguon=?, giai_thich=?, trang_thai_duyet="da_duyet" WHERE id=?')
                    ->execute([$chuongId, $chuDe, $loai, $mucDo, $noiDung, $code, $giaiThich, $qid]);
                $pdo->prepare('DELETE FROM dap_an WHERE cau_hoi_id = ?')->execute([$qid]);
            } else {
                $pdo->prepare('INSERT INTO cau_hoi (chuong_id, chu_de, loai_cau_hoi, muc_do, noi_dung, doan_ma_nguon, giai_thich, nguon_tao, trang_thai_duyet, nguoi_tao_id) VALUES (?, ?, ?, ?, ?, ?, ?, "thu_cong", "da_duyet", ?)')
                    ->execute([$chuongId, $chuDe, $loai, $mucDo, $noiDung, $code, $giaiThich, (int) $currentUser['id']]);
                $qid = (int) $pdo->lastInsertId();
            }

            $insA = $pdo->prepare('INSERT INTO dap_an (cau_hoi_id, noi_dung, la_dap_an_dung, thu_tu) VALUES (?, ?, ?, ?)');
            foreach ($opts as $idx => $txt) {
                $txt = trim((string) $txt);
                if ($txt === '') continue;
                $insA->execute([$qid, $txt, in_array($idx, $correctIdxs, true) ? 1 : 0, $idx + 1]);
            }
            $pdo->commit();
            set_flash('success', $act === 'update' ? 'Đã cập nhật câu hỏi.' : 'Đã thêm câu hỏi mới.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('error', 'Lỗi lưu câu hỏi: ' . $e->getMessage());
        }
    } elseif ($act === 'delete') {
        $pdo->prepare('DELETE FROM cau_hoi WHERE id = ?')->execute([(int) $_POST['cau_hoi_id']]);
        set_flash('success', 'Đã xóa câu hỏi.');
    } elseif ($act === 'import_csv' && !empty($_FILES['csv_file']['tmp_name'])) {
        // Định dạng CSV: chuong_id,chu_de,loai_cau_hoi,muc_do,noi_dung,giai_thich,dap_an_1,dap_an_2,dap_an_3,dap_an_4,chi_so_dung(1-4)
        $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
        $imported = 0;
        if ($handle) {
            $pdo->beginTransaction();
            try {
                $rowNum = 0;
                $insQ = $pdo->prepare('INSERT INTO cau_hoi (chuong_id, chu_de, loai_cau_hoi, muc_do, noi_dung, giai_thich, nguon_tao, trang_thai_duyet, nguoi_tao_id) VALUES (?, ?, ?, ?, ?, ?, "csv", "da_duyet", ?)');
                $insA = $pdo->prepare('INSERT INTO dap_an (cau_hoi_id, noi_dung, la_dap_an_dung, thu_tu) VALUES (?, ?, ?, ?)');
                while (($row = fgetcsv($handle)) !== false) {
                    $rowNum++;
                    if ($rowNum === 1 && str_contains(strtolower((string) ($row[0] ?? '')), 'chuong')) continue;
                    if (count($row) < 9) continue;
                    $insQ->execute([(int) $row[0], trim($row[1]), trim($row[2]) ?: 'mot_dap_an', trim($row[3]) ?: 'de', trim($row[4]), trim($row[5]), (int) $currentUser['id']]);
                    $qid = (int) $pdo->lastInsertId();
                    $correctIdx = (int) ($row[10] ?? 1);
                    for ($k = 1; $k <= 4; $k++) {
                        $optTxt = trim((string) ($row[5 + $k] ?? ''));
                        if ($optTxt !== '') {
                            $insA->execute([$qid, $optTxt, $k === $correctIdx ? 1 : 0, $k]);
                        }
                    }
                    $imported++;
                }
                $pdo->commit();
                set_flash('success', "Đã import thành công $imported câu hỏi từ CSV.");
            } catch (Throwable $e) {
                $pdo->rollBack();
                set_flash('error', 'Lỗi import CSV: ' . $e->getMessage());
            }
            fclose($handle);
        }
    }
    redirect('admin/cau_hoi.php');
}

$filterCh = (int) ($_GET['chuong_id'] ?? 0);
$editId = (int) ($_GET['edit'] ?? 0);
$editQ = null;
$editOpts = [];
if ($editId > 0) {
    $st = $pdo->prepare('SELECT * FROM cau_hoi WHERE id = ?');
    $st->execute([$editId]);
    $editQ = $st->fetch();
    if ($editQ) {
        $stO = $pdo->prepare('SELECT * FROM dap_an WHERE cau_hoi_id = ? ORDER BY thu_tu ASC');
        $stO->execute([$editId]);
        $editOpts = $stO->fetchAll();
    }
}

$sql = 'SELECT ch.*, c.ma_chuong FROM cau_hoi ch INNER JOIN chuong_hoc c ON c.id = ch.chuong_id';
$params = [];
if ($filterCh > 0) {
    $sql .= ' WHERE ch.chuong_id = ?';
    $params[] = $filterCh;
}
$sql .= ' ORDER BY ch.id DESC LIMIT 60';
$stList = $pdo->prepare($sql);
$stList->execute($params);
$qList = $stList->fetchAll();

$pageTitle = 'Quản lý Ngân hàng Câu hỏi – AlgoQuest Admin';
$activeNav = 'admin';
$hideRightRail = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
  <div>
    <a href="<?= e(url('admin/index.php')) ?>" style="font-size:13px;">&larr; Dashboard Admin</a>
    <h1 style="margin:4px 0 0;font-size:22px;font-weight:800;">Quản lý Ngân hàng Câu hỏi &amp; Import CSV</h1>
  </div>
  <form method="GET" style="display:flex;gap:8px;">
    <select name="chuong_id" class="form-select" style="width:auto;" onchange="this.form.submit()">
      <option value="0">Tất cả chương</option>
      <?php foreach ($chapters as $c): ?>
        <option value="<?= (int) $c['id'] ?>" <?= $filterCh === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['ma_chuong']) ?>: <?= e($c['ten_chuong']) ?></option>
      <?php endforeach; ?>
    </select>
  </form>
</div>

<div class="grid-2" style="margin-bottom:20px;">
  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:12px;"><?= $editQ ? 'Sửa câu hỏi #' . (int) $editQ['id'] : 'Thêm câu hỏi mới' ?></h2>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="<?= $editQ ? 'update' : 'create' ?>">
      <?php if ($editQ): ?><input type="hidden" name="cau_hoi_id" value="<?= (int) $editQ['id'] ?>"><?php endif; ?>

      <div class="grid-3">
        <div class="form-group"><label class="form-label">Chương</label>
          <select name="chuong_id" class="form-select">
            <?php foreach ($chapters as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= ($editQ && (int) $editQ['chuong_id'] === (int) $c['id']) ? 'selected' : '' ?>><?= e($c['ma_chuong']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">Loại câu hỏi</label>
          <select name="loai_cau_hoi" class="form-select">
            <?php foreach (['mot_dap_an', 'nhieu_dap_an', 'dung_sai', 'do_phuc_tap', 'doc_hieu_ma', 'du_doan_ket_qua'] as $tp): ?>
              <option value="<?= $tp ?>" <?= ($editQ && $editQ['loai_cau_hoi'] === $tp) ? 'selected' : '' ?>><?= $tp ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">Mức độ</label>
          <select name="muc_do" class="form-select">
            <option value="de" <?= ($editQ && $editQ['muc_do'] === 'de') ? 'selected' : '' ?>>Dễ</option>
            <option value="trung_binh" <?= ($editQ && $editQ['muc_do'] === 'trung_binh') ? 'selected' : '' ?>>Trung bình</option>
            <option value="kho" <?= ($editQ && $editQ['muc_do'] === 'kho') ? 'selected' : '' ?>>Khó</option>
          </select>
        </div>
      </div>

      <div class="form-group"><label class="form-label">Chủ đề</label><input type="text" name="chu_de" class="form-control" required value="<?= e($editQ['chu_de'] ?? 'CTDL&GT') ?>"></div>
      <div class="form-group"><label class="form-label">Nội dung câu hỏi</label><textarea name="noi_dung" class="form-control" rows="2" required><?= e($editQ['noi_dung'] ?? '') ?></textarea></div>
      <div class="form-group"><label class="form-label">Đoạn mã nguồn kèm theo (nếu có)</label><textarea name="doan_ma_nguon" class="form-control" rows="2"><?= e($editQ['doan_ma_nguon'] ?? '') ?></textarea></div>
      <div class="form-group"><label class="form-label">Lời giải thích đáp án</label><textarea name="giai_thich" class="form-control" rows="2" required><?= e($editQ['giai_thich'] ?? '') ?></textarea></div>

      <label class="form-label">Các đáp án (Tích chọn đáp án đúng)</label>
      <?php for ($i = 0; $i < 4; $i++):
          $val = $editOpts[$i]['noi_dung'] ?? '';
          $chk = !empty($editOpts[$i]['la_dap_an_dung']) || (!$editQ && $i === 0);
      ?>
        <div style="display:flex;gap:8px;align-items:center;margin-bottom:6px;">
          <input type="checkbox" name="dung[]" value="<?= $i ?>" <?= $chk ? 'checked' : '' ?>>
          <input type="text" name="dap_an[]" class="form-control" value="<?= e($val) ?>" placeholder="Đáp án <?= $i + 1 ?>">
        </div>
      <?php endfor; ?>

      <div style="display:flex;gap:8px;margin-top:10px;">
        <button type="submit" class="btn btn-primary"><?= $editQ ? 'Cập nhật câu hỏi' : '+ Thêm câu hỏi' ?></button>
        <?php if ($editQ): ?><a href="<?= e(url('admin/cau_hoi.php')) ?>" class="btn btn-outline">Hủy sửa</a><?php endif; ?>
      </div>
    </form>
  </div>

  <div class="aq-card" style="height:fit-content;">
    <h2 class="aq-card-title" style="margin-bottom:12px;"><i class="fa-solid fa-file-csv" style="color:var(--accent-success);"></i> Nhập hàng loạt bằng CSV</h2>
    <p style="font-size:13px;color:var(--text-secondary);">Cấu trúc 11 cột chuẩn UTF-8:<br><code>chuong_id,chu_de,loai_cau_hoi,muc_do,noi_dung,giai_thich,dap_an_1,dap_an_2,dap_an_3,dap_an_4,chi_so_dung(1..4)</code></p>
    <pre style="font-size:12px;">1,Big-O,mot_dap_an,de,Độ phức tạp truy cập mảng là?,Truy cập trực tiếp theo chỉ số,O(1),O(n),O(log n),O(n^2),1</pre>
    <form method="POST" enctype="multipart/form-data" style="margin-top:12px;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="import_csv">
      <input type="file" name="csv_file" accept=".csv" class="form-control" required style="margin-bottom:10px;">
      <button type="submit" class="btn btn-success"><i class="fa-solid fa-upload"></i> Import CSV vào Ngân hàng</button>
    </form>
  </div>
</div>

<div class="aq-card">
  <div class="table-wrap">
    <table class="aq-table">
      <thead><tr><th>ID</th><th>Chương</th><th>Loại / Mức</th><th>Nội dung câu hỏi</th><th>Nguồn / Duyệt</th><th>Thao tác</th></tr></thead>
      <tbody>
        <?php foreach ($qList as $q): ?>
          <tr>
            <td>#<?= (int) $q['id'] ?></td>
            <td><span class="aq-badge"><?= e($q['ma_chuong']) ?></span></td>
            <td><?= e($q['loai_cau_hoi']) ?><br><span class="aq-badge"><?= e($q['muc_do']) ?></span></td>
            <td style="max-width:420px;"><?= e(mb_strimwidth($q['noi_dung'], 0, 120, '...')) ?></td>
            <td><?= e($q['nguon_tao']) ?> &bull; <span class="aq-badge <?= $q['trang_thai_duyet'] === 'da_duyet' ? 'badge-success' : 'badge-warning' ?>"><?= e($q['trang_thai_duyet']) ?></span></td>
            <td>
              <div style="display:flex;gap:6px;">
                <a href="<?= e(url('admin/cau_hoi.php?edit=' . (int) $q['id'])) ?>" class="btn btn-sm btn-outline">Sửa</a>
                <form method="POST" onsubmit="return confirm('Xóa câu hỏi này?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="cau_hoi_id" value="<?= (int) $q['id'] ?>"><button class="btn btn-sm btn-danger">Xóa</button></form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
