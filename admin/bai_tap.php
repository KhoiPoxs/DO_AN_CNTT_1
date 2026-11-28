<?php
/**
 * Quản lý Bài tập thực hành Coding Arena & Test Cases (Admin).
 */
require_once __DIR__ . '/../core/permission.php';

$currentUser = require_admin();
$pdo = get_db();
$groups = ['Mảng', 'Linked List', 'Stack', 'Queue', 'Sorting', 'Searching', 'Recursion', 'Tree', 'Graph', 'Hash Table'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'create_problem') {
        $ma = trim((string) $_POST['ma_bai_tap']);
        $nhom = $_POST['nhom_kien_thuc'];
        $ten = trim((string) $_POST['ten_bai_tap']);
        $moTa = trim((string) $_POST['mo_ta']);
        $inDesc = trim((string) $_POST['dau_vao']);
        $outDesc = trim((string) $_POST['dau_ra']);
        $rangBuoc = trim((string) $_POST['rang_buoc']);
        $mucDo = $_POST['muc_do'];
        $diem = (int) $_POST['diem_toi_da'];
        $timeMs = (int) $_POST['gioi_han_thoi_gian_ms'];

        $pdo->prepare('
            INSERT INTO bai_tap (ma_bai_tap, nhom_kien_thuc, ten_bai_tap, mo_ta, dau_vao, dau_ra, vi_du_json, rang_buoc, muc_do, diem_toi_da, gioi_han_thoi_gian_ms)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ')->execute([$ma, $nhom, $ten, $moTa, $inDesc, $outDesc, json_encode([['input' => $_POST['tc_in'], 'output' => $_POST['tc_out']]]), $rangBuoc, $mucDo, $diem, $timeMs]);
        $pid = (int) $pdo->lastInsertId();
        if (trim((string) $_POST['tc_out']) !== '') {
            $pdo->prepare('INSERT INTO test_case (bai_tap_id, dau_vao, dau_ra_mong_doi, la_test_mau, thu_tu) VALUES (?, ?, ?, 1, 1)')
                ->execute([$pid, (string) $_POST['tc_in'], (string) $_POST['tc_out']]);
        }
        set_flash('success', 'Đã thêm bài tập Coding Arena & test case mẫu.');
    } elseif ($act === 'add_tc') {
        $pid = (int) $_POST['bai_tap_id'];
        $pdo->prepare('INSERT INTO test_case (bai_tap_id, dau_vao, dau_ra_mong_doi, la_test_mau, thu_tu) VALUES (?, ?, ?, ?, ?)')
            ->execute([$pid, (string) $_POST['dau_vao'], (string) $_POST['dau_ra_mong_doi'], !empty($_POST['la_test_mau']) ? 1 : 0, (int) $_POST['thu_tu']]);
        set_flash('success', 'Đã thêm Test Case.');
    } elseif ($act === 'del_tc') {
        $pdo->prepare('DELETE FROM test_case WHERE id = ?')->execute([(int) $_POST['tc_id']]);
        set_flash('success', 'Đã xóa Test Case.');
    } elseif ($act === 'del_problem') {
        $pdo->prepare('DELETE FROM bai_tap WHERE id = ?')->execute([(int) $_POST['bai_tap_id']]);
        set_flash('success', 'Đã xóa bài tập.');
    }
    redirect('admin/bai_tap.php');
}

$problems = $pdo->query('SELECT bt.*, (SELECT COUNT(*) FROM test_case tc WHERE tc.bai_tap_id = bt.id) AS so_tc FROM bai_tap bt ORDER BY bt.id DESC')->fetchAll();
$manageTcId = (int) ($_GET['tc'] ?? ($problems[0]['id'] ?? 0));
$tcList = [];
if ($manageTcId > 0) {
    $st = $pdo->prepare('SELECT * FROM test_case WHERE bai_tap_id = ? ORDER BY thu_tu ASC');
    $st->execute([$manageTcId]);
    $tcList = $st->fetchAll();
}

$pageTitle = 'Quản lý Bài tập Coding & Test Case – AlgoQuest Admin';
$activeNav = 'admin';
$hideRightRail = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:20px;">
  <a href="<?= e(url('admin/index.php')) ?>" style="font-size:13px;">&larr; Dashboard Admin</a>
  <h1 style="margin:4px 0 0;font-size:22px;font-weight:800;">Quản lý Bài tập Thực hành &amp; Test Case</h1>
</div>

<div class="grid-2" style="margin-bottom:20px;">
  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:12px;">Thêm bài tập Coding Arena mới</h2>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_problem">
      <div class="grid-2">
        <div class="form-group"><label class="form-label">Mã bài</label><input type="text" name="ma_bai_tap" class="form-control" required placeholder="ARENA-NEW-01"></div>
        <div class="form-group"><label class="form-label">Nhóm kiến thức</label>
          <select name="nhom_kien_thuc" class="form-select"><?php foreach ($groups as $g): ?><option value="<?= e($g) ?>"><?= e($g) ?></option><?php endforeach; ?></select>
        </div>
      </div>
      <div class="form-group"><label class="form-label">Tên bài tập</label><input type="text" name="ten_bai_tap" class="form-control" required></div>
      <div class="form-group"><label class="form-label">Mô tả đề bài</label><textarea name="mo_ta" class="form-control" rows="2" required></textarea></div>
      <div class="grid-2">
        <div class="form-group"><label class="form-label">Đầu vào</label><input type="text" name="dau_vao" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Đầu ra</label><input type="text" name="dau_ra" class="form-control" required></div>
      </div>
      <div class="grid-3">
        <div class="form-group"><label class="form-label">Độ khó</label><select name="muc_do" class="form-select"><option value="de">Dễ</option><option value="trung_binh">Trung bình</option><option value="kho">Khó</option></select></div>
        <div class="form-group"><label class="form-label">Điểm tối đa</label><input type="number" name="diem_toi_da" class="form-control" value="100"></div>
        <div class="form-group"><label class="form-label">Giới hạn (ms)</label><input type="number" name="gioi_han_thoi_gian_ms" class="form-control" value="2000"></div>
      </div>
      <div class="form-group"><label class="form-label">Ràng buộc</label><input type="text" name="rang_buoc" class="form-control" value="1 <= n <= 10^5"></div>
      <div class="grid-2">
        <div class="form-group"><label class="form-label">Test mẫu Input</label><textarea name="tc_in" class="form-control" rows="2"></textarea></div>
        <div class="form-group"><label class="form-label">Test mẫu Output</label><textarea name="tc_out" class="form-control" rows="2"></textarea></div>
      </div>
      <button type="submit" class="btn btn-primary">+ Tạo bài tập</button>
    </form>
  </div>

  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:12px;">Quản lý Test Case cho bài #<?= $manageTcId ?></h2>
    <form method="POST" style="margin-bottom:14px;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_tc">
      <input type="hidden" name="bai_tap_id" value="<?= $manageTcId ?>">
      <div class="grid-2">
        <div class="form-group"><label class="form-label">Input (stdin)</label><textarea name="dau_vao" class="form-control" rows="2" required></textarea></div>
        <div class="form-group"><label class="form-label">Output mong đợi</label><textarea name="dau_ra_mong_doi" class="form-control" rows="2" required></textarea></div>
      </div>
      <div style="display:flex;gap:12px;align-items:center;">
        <input type="number" name="thu_tu" class="form-control" style="width:90px;" value="<?= count($tcList) + 1 ?>">
        <label><input type="checkbox" name="la_test_mau" value="1"> Test mẫu</label>
        <button type="submit" class="btn btn-success btn-sm">+ Thêm Test Case</button>
      </div>
    </form>

    <div style="max-height:240px;overflow-y:auto;">
      <?php foreach ($tcList as $tc): ?>
        <div style="padding:8px 10px;border-radius:8px;background:var(--bg-elevated);margin-bottom:6px;display:flex;justify-content:space-between;align-items:center;font-size:12.5px;">
          <div><strong>#<?= (int) $tc['thu_tu'] ?></strong> <?= (int) $tc['la_test_mau'] ? '<span class="aq-badge badge-info">Mẫu</span>' : '' ?> | In: <code><?= e($tc['dau_vao']) ?></code> &rarr; Out: <code><?= e($tc['dau_ra_mong_doi']) ?></code></div>
          <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="del_tc"><input type="hidden" name="tc_id" value="<?= (int) $tc['id'] ?>"><button class="btn btn-sm btn-danger">Xóa</button></form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="aq-card">
  <div class="table-wrap">
    <table class="aq-table">
      <thead><tr><th>Mã bài</th><th>Tên bài</th><th>Nhóm</th><th>Test Case</th><th>Thao tác</th></tr></thead>
      <tbody>
        <?php foreach ($problems as $p): ?>
          <tr>
            <td><code><?= e($p['ma_bai_tap']) ?></code></td>
            <td><strong><?= e($p['ten_bai_tap']) ?></strong></td>
            <td><span class="aq-badge badge-info"><?= e($p['nhom_kien_thuc']) ?></span></td>
            <td><?= (int) $p['so_tc'] ?> test</td>
            <td>
              <div style="display:flex;gap:6px;">
                <a href="<?= e(url('admin/bai_tap.php?tc=' . (int) $p['id'])) ?>" class="btn btn-sm btn-outline">Test Case</a>
                <form method="POST" onsubmit="return confirm('Xóa bài tập?')"><?= csrf_field() ?><input type="hidden" name="action" value="del_problem"><input type="hidden" name="bai_tap_id" value="<?= (int) $p['id'] ?>"><button class="btn btn-sm btn-danger">Xóa</button></form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
