<?php
/**
 * Sảnh Phòng thi đấu nhiều người: Tạo phòng mới hoặc nhập mã phòng để tham gia.
 */
require_once __DIR__ . '/../../core/permission.php';

$currentUser = require_login();
$pdo = get_db();
$uid = (int) $currentUser['id'];

$chapters = $pdo->query('SELECT id, ma_chuong, ten_chuong FROM chuong_hoc WHERE is_active = 1 ORDER BY thu_tu ASC')->fetchAll();
$openRooms = $pdo->query('
    SELECT pt.*, nd.ho_ten AS chu_phong, ch.ma_chuong,
           (SELECT COUNT(*) FROM thanh_vien_phong tv WHERE tv.phong_thi_id = pt.id) AS so_nguoi
    FROM phong_thi pt
    INNER JOIN nguoi_dung nd ON nd.id = pt.chu_phong_id
    LEFT JOIN chuong_hoc ch ON ch.id = pt.chuong_id
    WHERE pt.trang_thai = "cho"
    ORDER BY pt.created_at DESC LIMIT 12
')->fetchAll();

$myRoomsStmt = $pdo->prepare('
    SELECT pt.*, tv.diem_so, tv.thu_hang
    FROM thanh_vien_phong tv
    INNER JOIN phong_thi pt ON pt.id = tv.phong_thi_id
    WHERE tv.nguoi_dung_id = ?
    ORDER BY pt.created_at DESC LIMIT 8
');
$myRoomsStmt->execute([$uid]);
$myRooms = $myRoomsStmt->fetchAll();

$pageTitle = 'Phòng thi đấu nhiều người – AlgoQuest';
$activeNav = 'phong_thi';
include __DIR__ . '/../../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:20px;">
  <h1 style="margin:0 0 6px;font-size:23px;font-weight:800;"><i class="fa-solid fa-trophy" style="color:var(--accent-warning);"></i> Đấu trường Phòng thi nhiều người</h1>
  <p style="margin:0;color:var(--text-secondary);font-size:13.5px;">Tạo phòng thi đấu theo chương, chia sẻ mã phòng cho bạn bè và tranh hạng theo điểm số &amp; thời gian thực.</p>
</div>

<div class="grid-2" style="margin-bottom:20px;">
  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:14px;"><i class="fa-solid fa-plus-circle" style="color:var(--accent-primary);"></i> Tạo phòng thi đấu mới</h2>
    <form action="<?= e(url('api/room/create.php')) ?>" method="POST">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Tên phòng thi</label>
        <input type="text" name="ten_phong" class="form-control" required value="Đấu trường CTDL&GT của <?= e($currentUser['ho_ten']) ?>">
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Chương kiến thức</label>
          <select name="chuong_id" class="form-select">
            <option value="">Tổng hợp mọi chương</option>
            <?php foreach ($chapters as $c): ?>
              <option value="<?= (int) $c['id'] ?>"><?= e($c['ma_chuong']) ?>: <?= e($c['ten_chuong']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Độ khó</label>
          <select name="muc_do" class="form-select">
            <option value="hon_hop">Hỗn hợp</option>
            <option value="de">Dễ</option>
            <option value="trung_binh">Trung bình</option>
            <option value="kho">Khó</option>
          </select>
        </div>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Số lượng câu hỏi</label>
          <select name="so_cau_hoi" class="form-select">
            <option value="5">5 câu</option>
            <option value="10" selected>10 câu</option>
            <option value="15">15 câu</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Thời gian làm bài (phút)</label>
          <input type="number" name="thoi_gian_phut" class="form-control" value="10" min="3" max="45">
        </div>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;"><i class="fa-solid fa-wand-sparkles"></i> Tạo phòng &amp; Lấy mã</button>
    </form>
  </div>

  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:14px;"><i class="fa-solid fa-door-open" style="color:var(--accent-success);"></i> Tham gia bằng Mã phòng</h2>
    <form action="<?= e(url('api/room/join.php')) ?>" method="POST" style="margin-bottom:18px;">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Nhập mã phòng (VD: AQ12AB)</label>
        <div style="display:flex;gap:10px;">
          <input type="text" name="ma_phong" class="form-control" required placeholder="Nhập mã phòng..." style="text-transform:uppercase;font-weight:700;letter-spacing:1px;">
          <button type="submit" class="btn btn-success" style="white-space:nowrap;">Vào phòng</button>
        </div>
      </div>
    </form>

    <h3 style="font-size:14px;margin:0 0 10px;color:var(--text-secondary);">Phòng đang chờ người chơi</h3>
    <?php if (!$openRooms): ?>
      <p style="font-size:13px;color:var(--text-muted);">Chưa có phòng nào đang chờ. Hãy là người đầu tiên tạo phòng!</p>
    <?php else: ?>
      <div style="display:flex;flex-direction:column;gap:8px;max-height:220px;overflow-y:auto;">
        <?php foreach ($openRooms as $rm): ?>
          <form action="<?= e(url('api/room/join.php')) ?>" method="POST" style="display:flex;justify-content:space-between;align-items:center;padding:10px 12px;border-radius:10px;background:var(--bg-elevated);border:1px solid var(--border-color);">
            <?= csrf_field() ?>
            <input type="hidden" name="ma_phong" value="<?= e($rm['ma_phong']) ?>">
            <div>
              <div style="font-weight:700;font-size:13.5px;"><?= e($rm['ten_phong']) ?></div>
              <div style="font-size:12px;color:var(--text-muted);">Mã: <code><?= e($rm['ma_phong']) ?></code> &bull; Chủ phòng: <?= e($rm['chu_phong']) ?> &bull; <?= (int) $rm['so_nguoi'] ?> người</div>
            </div>
            <button type="submit" class="btn btn-sm btn-outline">Tham gia</button>
          </form>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="aq-card">
  <h3 class="aq-card-title" style="margin-bottom:12px;">Lịch sử phòng thi của bạn</h3>
  <div class="table-wrap">
    <table class="aq-table">
      <thead><tr><th>Mã phòng</th><th>Tên phòng</th><th>Trạng thái</th><th>Điểm</th><th>Hạng</th><th>Chi tiết</th></tr></thead>
      <tbody>
        <?php if (!$myRooms): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--text-muted);">Bạn chưa tham gia phòng thi nào.</td></tr>
        <?php else: ?>
          <?php foreach ($myRooms as $mr): ?>
            <tr>
              <td><code><?= e($mr['ma_phong']) ?></code></td>
              <td><?= e($mr['ten_phong']) ?></td>
              <td><span class="aq-badge"><?= e($mr['trang_thai']) ?></span></td>
              <td><strong><?= number_format((float) $mr['diem_so'], 1) ?></strong></td>
              <td><?= $mr['thu_hang'] ? '#' . (int) $mr['thu_hang'] : '—' ?></td>
              <td><a href="<?= e(url('pages/phong_thi/phong.php?ma=' . urlencode($mr['ma_phong']))) ?>" class="btn btn-sm btn-outline">Mở phòng</a></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
