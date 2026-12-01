<?php
/**
 * Quản lý Tài khoản Người dùng (Admin): Tìm kiếm, lọc, thêm, sửa, khóa/mở khóa, phân quyền, xóa an toàn.
 */
require_once __DIR__ . '/../core/permission.php';

$currentUser = require_admin();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    $tid = (int) ($_POST['user_id'] ?? 0);

    if ($act === 'create') {
        $uname = trim((string) $_POST['ten_tai_khoan']);
        $hoTen = trim((string) $_POST['ho_ten']);
        $email = strtolower(trim((string) $_POST['email']));
        $pass = (string) $_POST['mat_khau'];
        $roleId = (int) $_POST['vai_tro_id'];
        if ($uname && $hoTen && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($pass) >= 6) {
            $pdo->prepare('INSERT INTO nguoi_dung (vai_tro_id, ten_tai_khoan, ho_ten, email, mat_khau_hash, da_xac_thuc_email, trang_thai) VALUES (?, ?, ?, ?, ?, 1, "hoat_dong")')
                ->execute([$roleId, $uname, $hoTen, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            set_flash('success', 'Đã thêm tài khoản mới.');
        } else {
            set_flash('error', 'Dữ liệu thêm tài khoản chưa hợp lệ.');
        }
    } elseif ($tid > 0 && $tid !== (int) $currentUser['id']) {
        if ($act === 'toggle_lock') {
            $newStatus = ($_POST['trang_thai'] === 'bi_khoa') ? 'hoat_dong' : 'bi_khoa';
            $pdo->prepare('UPDATE nguoi_dung SET trang_thai = ? WHERE id = ?')->execute([$newStatus, $tid]);
            ghi_nhat_ky($pdo, (int) $currentUser['id'], 'admin_doi_trang_thai_user', 'nguoi_dung', $tid, "Chuyển sang $newStatus", 'security');
            set_flash('success', 'Đã cập nhật trạng thái tài khoản.');
        } elseif ($act === 'activate') {
            $pdo->prepare('UPDATE nguoi_dung SET trang_thai = "hoat_dong", da_xac_thuc_email = 1 WHERE id = ?')->execute([$tid]);
            set_flash('success', 'Đã kích hoạt tài khoản.');
        } elseif ($act === 'set_role') {
            $pdo->prepare('UPDATE nguoi_dung SET vai_tro_id = ? WHERE id = ?')->execute([(int) $_POST['vai_tro_id'], $tid]);
            set_flash('success', 'Đã phân quyền lại cho tài khoản.');
        } elseif ($act === 'delete') {
            $pdo->prepare('DELETE FROM nguoi_dung WHERE id = ?')->execute([$tid]);
            ghi_nhat_ky($pdo, (int) $currentUser['id'], 'admin_xoa_user', 'nguoi_dung', $tid, 'Xóa tài khoản', 'security');
            set_flash('success', 'Đã xóa tài khoản an toàn.');
        }
    }
    redirect('admin/nguoi_dung.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$filterStatus = $_GET['trang_thai'] ?? '';
$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(nd.ten_tai_khoan LIKE ? OR nd.ho_ten LIKE ? OR nd.email LIKE ?)';
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
if (in_array($filterStatus, ['hoat_dong', 'cho_xac_thuc', 'bi_khoa'], true)) {
    $where[] = 'nd.trang_thai = ?';
    $params[] = $filterStatus;
}

$st = $pdo->prepare('SELECT nd.*, vt.ten_vai_tro FROM nguoi_dung nd INNER JOIN vai_tro vt ON vt.id = nd.vai_tro_id WHERE ' . implode(' AND ', $where) . ' ORDER BY nd.id DESC');
$st->execute($params);
$users = $st->fetchAll();

$pageTitle = 'Quản lý Người dùng – AlgoQuest Admin';
$activeNav = 'admin';
$hideRightRail = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
  <div>
    <a href="<?= e(url('admin/index.php')) ?>" style="font-size:13px;">&larr; Quay lại Dashboard Admin</a>
    <h1 style="margin:4px 0 0;font-size:22px;font-weight:800;">Quản lý Tài khoản Người dùng</h1>
  </div>
  <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;">
    <input type="text" name="q" class="form-control" style="flex:1;min-width:160px;max-width:240px;" value="<?= e($q) ?>" placeholder="Tìm tên, username, email...">
    <select name="trang_thai" class="form-select" style="width:auto;">
      <option value="">Mọi trạng thái</option>
      <option value="hoat_dong" <?= $filterStatus === 'hoat_dong' ? 'selected' : '' ?>>Hoạt động</option>
      <option value="cho_xac_thuc" <?= $filterStatus === 'cho_xac_thuc' ? 'selected' : '' ?>>Chờ xác thực</option>
      <option value="bi_khoa" <?= $filterStatus === 'bi_khoa' ? 'selected' : '' ?>>Bị khóa</option>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Lọc</button>
  </form>
</div>

<div class="aq-card" style="margin-bottom:20px;">
  <h3 class="aq-card-title" style="margin-bottom:10px;">Thêm tài khoản nhanh</h3>
  <form method="POST" class="grid-3" style="gap:10px;align-items:end;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">
    <div><label class="form-label">Username</label><input type="text" name="ten_tai_khoan" class="form-control" required></div>
    <div><label class="form-label">Họ tên</label><input type="text" name="ho_ten" class="form-control" required></div>
    <div><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
    <div><label class="form-label">Mật khẩu</label><input type="password" name="mat_khau" class="form-control" required minlength="6"></div>
    <div><label class="form-label">Vai trò</label>
      <select name="vai_tro_id" class="form-select"><option value="2">Học viên</option><option value="1">Admin</option></select>
    </div>
    <div><button type="submit" class="btn btn-success" style="width:100%;">+ Tạo tài khoản</button></div>
  </form>
</div>

<div class="aq-card">
  <div class="table-wrap">
    <table class="aq-table">
      <thead><tr><th>ID</th><th>Tài khoản</th><th>Email</th><th>Vai trò</th><th>XP / Cấp</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td>#<?= (int) $u['id'] ?></td>
            <td><strong><?= e($u['ho_ten']) ?></strong><br><span style="font-size:12px;color:var(--text-muted);">@<?= e($u['ten_tai_khoan']) ?></span></td>
            <td><?= e($u['email']) ?></td>
            <td>
              <form method="POST" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="set_role">
                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                <select name="vai_tro_id" class="form-select" style="width:auto;padding:4px 8px;font-size:12px;" onchange="this.form.submit()" <?= (int) $u['id'] === (int) $currentUser['id'] ? 'disabled' : '' ?>>
                  <option value="2" <?= (int) $u['vai_tro_id'] === 2 ? 'selected' : '' ?>>Học viên</option>
                  <option value="1" <?= (int) $u['vai_tro_id'] === 1 ? 'selected' : '' ?>>Admin</option>
                </select>
              </form>
            </td>
            <td><?= (int) $u['tong_xp'] ?> XP (Lv.<?= (int) $u['cap_do'] ?>)</td>
            <td><span class="aq-badge <?= $u['trang_thai'] === 'hoat_dong' ? 'badge-success' : ($u['trang_thai'] === 'bi_khoa' ? 'badge-danger' : 'badge-warning') ?>"><?= e($u['trang_thai']) ?></span></td>
            <td>
              <?php if ((int) $u['id'] !== (int) $currentUser['id']): ?>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                  <?php if ($u['trang_thai'] === 'cho_xac_thuc'): ?>
                    <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="activate"><input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>"><button class="btn btn-sm btn-success">Kích hoạt</button></form>
                  <?php endif; ?>
                  <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_lock"><input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>"><input type="hidden" name="trang_thai" value="<?= e($u['trang_thai']) ?>"><button class="btn btn-sm <?= $u['trang_thai'] === 'bi_khoa' ? 'btn-success' : 'btn-warning' ?>"><?= $u['trang_thai'] === 'bi_khoa' ? 'Mở khóa' : 'Khóa' ?></button></form>
                  <form method="POST" data-confirm="Xóa tài khoản này?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>"><button class="btn btn-sm btn-danger">Xóa</button></form>
                </div>
              <?php else: ?>
                <span style="font-size:12px;color:var(--text-muted);">Đang đăng nhập</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
