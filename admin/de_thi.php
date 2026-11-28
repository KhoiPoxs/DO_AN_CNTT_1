<?php
/**
 * Quản lý Đề thi & Phê duyệt đề do người dùng / Gemini AI tạo (Admin).
 */
require_once __DIR__ . '/../core/permission.php';

$currentUser = require_admin();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    $deId = (int) ($_POST['de_thi_id'] ?? 0);

    if ($act === 'approve' && $deId > 0) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE de_thi SET trang_thai_duyet = "da_duyet" WHERE id = ?')->execute([$deId]);
            // Duyệt toàn bộ câu hỏi thuộc đề AI này vào ngân hàng chính thức
            $pdo->prepare('UPDATE cau_hoi SET trang_thai_duyet = "da_duyet" WHERE id IN (SELECT cau_hoi_id FROM de_thi_cau_hoi WHERE de_thi_id = ?)')
                ->execute([$deId]);
            $pdo->commit();
            set_flash('success', 'Đã phê duyệt đề thi và lưu câu hỏi AI vào ngân hàng chính thức.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('error', 'Lỗi phê duyệt: ' . $e->getMessage());
        }
    } elseif ($act === 'reject' && $deId > 0) {
        $pdo->prepare('UPDATE de_thi SET trang_thai_duyet = "tu_choi" WHERE id = ?')->execute([$deId]);
        set_flash('warning', 'Đã từ chối đề thi.');
    } elseif ($act === 'toggle_public' && $deId > 0) {
        $pdo->prepare('UPDATE de_thi SET che_do_cong_khai = 1 - che_do_cong_khai WHERE id = ?')->execute([$deId]);
        set_flash('success', 'Đã chuyển trạng thái công khai/ẩn.');
    } elseif ($act === 'delete' && $deId > 0) {
        $pdo->prepare('DELETE FROM de_thi WHERE id = ?')->execute([$deId]);
        set_flash('success', 'Đã xóa đề thi.');
    }
    redirect('admin/de_thi.php');
}

$exams = $pdo->query('
    SELECT dt.*, nd.ho_ten AS nguoi_tao, ch.ma_chuong,
           (SELECT COUNT(*) FROM ket_qua_thi kq WHERE kq.de_thi_id = dt.id) AS luot_thi
    FROM de_thi dt
    LEFT JOIN nguoi_dung nd ON nd.id = dt.nguoi_tao_id
    LEFT JOIN chuong_hoc ch ON ch.id = dt.chuong_id
    ORDER BY (dt.trang_thai_duyet = "cho_duyet") DESC, dt.id DESC
')->fetchAll();

$pageTitle = 'Quản lý Đề thi & Duyệt AI – AlgoQuest Admin';
$activeNav = 'admin';
$hideRightRail = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:20px;">
  <a href="<?= e(url('admin/index.php')) ?>" style="font-size:13px;">&larr; Dashboard Admin</a>
  <h1 style="margin:4px 0 0;font-size:22px;font-weight:800;">Quản lý Đề thi &amp; Duyệt đề AI tạo</h1>
</div>

<div class="aq-card">
  <div class="table-wrap">
    <table class="aq-table">
      <thead><tr><th>Mã đề</th><th>Tên đề thi</th><th>Loại / Nguồn</th><th>Số câu / Phút</th><th>Lượt thi</th><th>Duyệt / Công khai</th><th>Thao tác</th></tr></thead>
      <tbody>
        <?php foreach ($exams as $ex): ?>
          <tr>
            <td><code><?= e($ex['ma_de']) ?></code></td>
            <td><strong><?= e($ex['ten_de_thi']) ?></strong><br><span style="font-size:12px;color:var(--text-muted);">Tạo bởi: <?= e($ex['nguoi_tao'] ?: 'Hệ thống') ?></span></td>
            <td><?= e($ex['loai_de']) ?> <?= (int) $ex['do_ai_tao'] ? '<span class="aq-badge badge-purple">AI Gemini</span>' : '' ?></td>
            <td><?= (int) $ex['so_cau_hoi'] ?> câu / <?= (int) $ex['thoi_gian_phut'] ?>p</td>
            <td><?= (int) $ex['luot_thi'] ?></td>
            <td>
              <span class="aq-badge <?= $ex['trang_thai_duyet'] === 'da_duyet' ? 'badge-success' : ($ex['trang_thai_duyet'] === 'cho_duyet' ? 'badge-warning' : 'badge-danger') ?>"><?= e($ex['trang_thai_duyet']) ?></span>
              <span class="aq-badge"><?= (int) $ex['che_do_cong_khai'] ? 'Công khai' : 'Ẩn' ?></span>
            </td>
            <td>
              <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <?php if ($ex['trang_thai_duyet'] !== 'da_duyet'): ?>
                  <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="approve"><input type="hidden" name="de_thi_id" value="<?= (int) $ex['id'] ?>"><button class="btn btn-sm btn-success">Duyệt</button></form>
                <?php endif; ?>
                <?php if ($ex['trang_thai_duyet'] === 'cho_duyet'): ?>
                  <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="de_thi_id" value="<?= (int) $ex['id'] ?>"><button class="btn btn-sm btn-warning">Từ chối</button></form>
                <?php endif; ?>
                <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_public"><input type="hidden" name="de_thi_id" value="<?= (int) $ex['id'] ?>"><button class="btn btn-sm btn-outline"><?= (int) $ex['che_do_cong_khai'] ? 'Ẩn' : 'Công khai' ?></button></form>
                <form method="POST" onsubmit="return confirm('Xóa đề thi này?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="de_thi_id" value="<?= (int) $ex['id'] ?>"><button class="btn btn-sm btn-danger">Xóa</button></form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
