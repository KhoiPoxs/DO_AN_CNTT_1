<?php
/**
 * Sảnh Phòng thi đấu nhiều người: Tạo phòng mới, tham gia bằng mã/link, quản lý & xem lại trận đấu.
 */
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/../../api/room/_helper.php';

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
    SELECT pt.*, nd.ho_ten AS chu_phong, tv.diem_so, tv.so_cau_dung, tv.so_cau_sai, tv.thu_hang, tv.da_nop_bai, tv.thoi_gian_hoan_thanh_giay
    FROM thanh_vien_phong tv
    INNER JOIN phong_thi pt ON pt.id = tv.phong_thi_id
    INNER JOIN nguoi_dung nd ON nd.id = pt.chu_phong_id
    WHERE tv.nguoi_dung_id = ?
    ORDER BY pt.created_at DESC LIMIT 20
');
$myRoomsStmt->execute([$uid]);
$myRooms = $myRoomsStmt->fetchAll();

$pageTitle = 'Phòng thi đấu nhiều người – AlgoQuest';
$activeNav = 'phong_thi';
include __DIR__ . '/../../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:20px;">
  <h1 style="margin:0 0 6px;font-size:23px;font-weight:800;"><i class="fa-solid fa-trophy" style="color:var(--accent-warning);"></i> Đấu trường Phòng thi nhiều người</h1>
  <p style="margin:0;color:var(--text-secondary);font-size:13.5px;">Tạo phòng thi đấu, gửi liên kết mời bạn bè vào thẳng phòng, quản lý thành viên và xem lại lịch sử trận đấu bất kỳ lúc nào.</p>
</div>

<div class="grid-2" style="margin-bottom:20px;">
  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:14px;"><i class="fa-solid fa-plus-circle" style="color:var(--accent-primary);"></i> Tạo phòng thi đấu mới</h2>
    <form action="<?= e(url('api/room/create.php')) ?>" method="POST">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Tên phòng thi</label>
        <input type="text" name="ten_phong" class="form-control" required value="Đấu trường CTDL&amp;GT của <?= e($currentUser['ho_ten']) ?>">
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
      <button type="submit" class="btn btn-success" style="width:100%;"><i class="fa-solid fa-wand-sparkles"></i> Tạo phòng &amp; Lấy liên kết mời</button>
    </form>
  </div>

  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:14px;"><i class="fa-solid fa-door-open" style="color:var(--accent-success);"></i> Tham gia bằng Mã phòng</h2>
    <form action="<?= e(url('api/room/join.php')) ?>" method="POST" style="margin-bottom:18px;">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Nhập mã phòng (hoặc mở trực tiếp link mời)</label>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
          <input type="text" name="ma_phong" class="form-control" required placeholder="VD: AQ12AB" style="flex:1;min-width:150px;text-transform:uppercase;font-weight:700;letter-spacing:1px;">
          <button type="submit" class="btn btn-success" style="white-space:nowrap;">Vào phòng</button>
        </div>
      </div>
    </form>

    <h3 style="font-size:14px;margin:0 0 10px;color:var(--text-secondary);">Phòng đang chờ người chơi</h3>
    <?php if (!$openRooms): ?>
      <p style="font-size:13px;color:var(--text-muted);">Chưa có phòng nào đang chờ. Hãy là người đầu tiên tạo phòng!</p>
    <?php else: ?>
      <div style="display:flex;flex-direction:column;gap:8px;max-height:240px;overflow-y:auto;">
        <?php foreach ($openRooms as $rm):
            $inviteLink = full_url('pages/phong_thi/phong.php?ma=' . urlencode($rm['ma_phong']));
        ?>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;padding:10px 12px;border-radius:8px;background:var(--bg-elevated);border:1px solid var(--border-color);">
            <div style="min-width:0;flex:1;">
              <div style="font-weight:700;font-size:13.5px;"><?= e($rm['ten_phong']) ?></div>
              <div style="font-size:12px;color:var(--text-muted);">Mã: <code><?= e($rm['ma_phong']) ?></code> &bull; Chủ phòng: <?= e($rm['chu_phong']) ?> &bull; <?= (int) $rm['so_nguoi'] ?>/<?= (int) $rm['so_nguoi_toi_da'] ?> người</div>
            </div>
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
              <button type="button" class="btn btn-sm btn-outline" onclick="copyRoomUrl(<?= e(json_encode($inviteLink, JSON_UNESCAPED_UNICODE)) ?>, this)" title="Sao chép link vào thẳng phòng"><i class="fa-solid fa-link"></i></button>
              <a href="<?= e(url('pages/phong_thi/phong.php?ma=' . urlencode($rm['ma_phong']))) ?>" class="btn btn-sm btn-success">Tham gia</a>
              <?php if ((int) $rm['chu_phong_id'] === $uid): ?>
                <button type="button" class="btn btn-sm btn-danger" onclick="closeRoomFromLobby(<?= (int) $rm['id'] ?>, <?= e(json_encode($rm['ma_phong'], JSON_UNESCAPED_UNICODE)) ?>)" title="Đóng phòng"><i class="fa-solid fa-xmark"></i></button>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="aq-card">
  <h3 class="aq-card-title" style="margin-bottom:12px;"><i class="fa-solid fa-clock-rotate-left" style="color:var(--accent-primary);"></i> Lịch sử phòng thi &amp; Trận đấu đã lưu</h3>
  <div class="table-wrap">
    <table class="aq-table">
      <thead><tr><th>Mã phòng</th><th>Tên phòng</th><th>Trạng thái</th><th>Đúng / Sai</th><th>Điểm</th><th>Hạng</th><th>Thao tác</th></tr></thead>
      <tbody>
        <?php if (!$myRooms): ?>
          <tr><td colspan="7" style="text-align:center;color:var(--text-muted);">Bạn chưa tham gia phòng thi nào.</td></tr>
        <?php else: ?>
          <?php foreach ($myRooms as $mr):
              $meta = aq_room_status_meta((string) $mr['trang_thai']);
              $isMyHost = ((int) $mr['chu_phong_id'] === $uid);
              $isActiveRoom = in_array($mr['trang_thai'], ['cho', 'dang_thi'], true);
          ?>
            <tr>
              <td><code><?= e($mr['ma_phong']) ?></code></td>
              <td>
                <strong><?= e($mr['ten_phong']) ?></strong>
                <div style="font-size:11.5px;color:var(--text-muted);"><?= $isMyHost ? 'Chủ phòng' : 'Thành viên (' . e($mr['chu_phong']) . ')' ?> &bull; <?= date('d/m/Y H:i', strtotime((string) $mr['created_at'])) ?></div>
              </td>
              <td><span class="aq-badge <?= e($meta['badge']) ?>"><?= e($meta['label']) ?></span></td>
              <td><?= (int) $mr['da_nop_bai'] ? ((int) $mr['so_cau_dung'] . ' / ' . (int) $mr['so_cau_sai']) : '—' ?></td>
              <td><strong><?= number_format((float) $mr['diem_so'], 1) ?></strong></td>
              <td><?= $mr['thu_hang'] ? '#' . (int) $mr['thu_hang'] : '—' ?></td>
              <td>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                  <?php if ($mr['trang_thai'] === 'ket_thuc' || ($mr['trang_thai'] === 'da_dong' && (int) $mr['da_nop_bai'] === 1)): ?>
                    <a href="<?= e(url('pages/phong_thi/phong.php?ma=' . urlencode($mr['ma_phong']))) ?>" class="btn btn-sm btn-outline"><i class="fa-solid fa-eye"></i> Xem lại trận đấu</a>
                  <?php elseif ($isActiveRoom): ?>
                    <a href="<?= e(url('pages/phong_thi/phong.php?ma=' . urlencode($mr['ma_phong']))) ?>" class="btn btn-sm btn-success">Vào phòng</a>
                    <?php if ($isMyHost): ?>
                      <button type="button" class="btn btn-sm btn-danger" onclick="closeRoomFromLobby(<?= (int) $mr['id'] ?>, <?= e(json_encode($mr['ma_phong'], JSON_UNESCAPED_UNICODE)) ?>)">Đóng</button>
                    <?php endif; ?>
                  <?php else: ?>
                    <a href="<?= e(url('pages/phong_thi/phong.php?ma=' . urlencode($mr['ma_phong']))) ?>" class="btn btn-sm btn-outline">Chi tiết</a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
/** Sao chép đường dẫn mời vào phòng thi vào clipboard và đổi icon báo đã chép. */
async function copyRoomUrl(link, btn) {
  try {
    await navigator.clipboard.writeText(link);
  } catch (e) {
    const tmp = document.createElement('input');
    tmp.value = link;
    document.body.appendChild(tmp);
    tmp.select();
    document.execCommand('copy');
    tmp.remove();
  }
  const orig = btn.innerHTML;
  btn.innerHTML = '<i class="fa-solid fa-check"></i>';
  setTimeout(() => { btn.innerHTML = orig; }, 1600);
}

/** Gửi yêu cầu đóng phòng thi đấu trực tiếp từ sảnh khi người dùng là chủ phòng. */
async function closeRoomFromLobby(roomId, maPhong) {
  if (!(await AlgoQuest.confirm('Xác nhận đóng phòng thi đấu ' + maPhong + '?', { title: 'Đóng phòng thi', okText: 'Đóng phòng', danger: true }))) return;
  const res = await AlgoQuest.postJson('api/room/manage.php', { action: 'close_room', room_id: roomId });
  if (res.ok) {
    location.reload();
  } else {
    await AlgoQuest.alert(res.message || 'Không thể đóng phòng.');
  }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
