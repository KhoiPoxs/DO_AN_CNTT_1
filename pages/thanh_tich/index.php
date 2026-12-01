<?php
/**
 * Trang Nhiệm vụ hằng ngày/tuần, Huy hiệu Thành tích & Hệ thống Kết bạn.
 */
require_once __DIR__ . '/../../core/permission.php';

$currentUser = require_login();
$pdo = get_db();
$uid = (int) $currentUser['id'];

$todayKey = date('Y-m-d');
$weekKey = date('o-\WW');

$mStmt = $pdo->prepare('
    SELECT nv.*, COALESCE(td.gia_tri_hien_tai, 0) AS hien_tai, COALESCE(td.da_hoan_thanh, 0) AS xong
    FROM nhiem_vu nv
    LEFT JOIN tien_do_nhiem_vu td ON td.nhiem_vu_id = nv.id AND td.nguoi_dung_id = ?
      AND td.ky_ap_dung = IF(nv.chu_ky = "hang_tuan", ?, ?)
    WHERE nv.is_active = 1
    ORDER BY nv.chu_ky ASC, nv.id ASC
');
$mStmt->execute([$uid, $weekKey, $todayKey]);
$missions = $mStmt->fetchAll();

$badgesStmt = $pdo->prepare('
    SELECT tt.*, nt.dat_duoc_luc
    FROM thanh_tich tt
    LEFT JOIN nguoi_dung_thanh_tich nt ON nt.thanh_tich_id = tt.id AND nt.nguoi_dung_id = ?
    ORDER BY (nt.dat_duoc_luc IS NOT NULL) DESC, tt.id ASC
');
$badgesStmt->execute([$uid]);
$badges = $badgesStmt->fetchAll();

// Danh sách bạn bè & lời mời đang chờ
$friendsStmt = $pdo->prepare('
    SELECT kb.*, nd.id AS friend_id, nd.ho_ten, nd.ten_tai_khoan, nd.anh_dai_dien, nd.cap_do, nd.tong_xp
    FROM ket_ban kb
    INNER JOIN nguoi_dung nd ON nd.id = IF(kb.nguoi_gui_id = ?, kb.nguoi_nhan_id, kb.nguoi_gui_id)
    WHERE (kb.nguoi_gui_id = ? OR kb.nguoi_nhan_id = ?)
    ORDER BY kb.updated_at DESC
');
$friendsStmt->execute([$uid, $uid, $uid]);
$friendLinks = $friendsStmt->fetchAll();

$searchFriend = trim((string) ($_GET['tim_ban'] ?? ''));
$foundPeople = [];
if ($searchFriend !== '') {
    $like = '%' . $searchFriend . '%';
    $sf = $pdo->prepare('
        SELECT id, ho_ten, ten_tai_khoan, anh_dai_dien, cap_do, tong_xp
        FROM nguoi_dung
        WHERE id != ? AND trang_thai = "hoat_dong" AND ho_so_cong_khai = 1 AND (ho_ten LIKE ? OR ten_tai_khoan LIKE ?)
        LIMIT 10
    ');
    $sf->execute([$uid, $like, $like]);
    $foundPeople = $sf->fetchAll();
}

$pageTitle = 'Nhiệm vụ, Thành tích & Bạn bè – AlgoQuest';
$activeNav = 'thanh_tich';
include __DIR__ . '/../../includes/header.php';
?>

<div class="grid-2" style="margin-bottom:20px;">
  <!-- Nhiệm vụ hằng ngày & hằng tuần -->
  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:14px;"><i class="fa-solid fa-bullseye" style="color:var(--accent-warning);"></i> Nhiệm vụ hằng ngày &amp; tuần</h2>
    <div style="display:flex;flex-direction:column;gap:12px;">
      <?php foreach ($missions as $m):
          $pct = min(100, (int) round(((int) $m['hien_tai'] / max(1, (int) $m['gia_tri_muc_tieu'])) * 100));
      ?>
        <div style="padding:12px;border-radius:12px;background:var(--bg-elevated);border:1px solid var(--border-color);">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
            <strong style="font-size:14px;"><?= e($m['ten_nhiem_vu']) ?></strong>
            <span class="aq-badge <?= (int) $m['xong'] ? 'badge-success' : 'badge-info' ?>">
              <?= (int) $m['xong'] ? 'Đã nhận +' . (int) $m['xp_thuong'] . ' XP' : '+' . (int) $m['xp_thuong'] . ' XP' ?>
            </span>
          </div>
          <div style="font-size:12.5px;color:var(--text-secondary);margin-bottom:8px;">
            <span class="aq-badge" style="font-size:11px;"><?= $m['chu_ky'] === 'hang_tuan' ? 'Hằng tuần' : 'Hằng ngày' ?></span>
            <?= e($m['mo_ta']) ?>
          </div>
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <div class="progress-track" style="flex:1;min-width:120px;height:7px;"><div class="progress-fill" style="width:<?= $pct ?>%;background:<?= (int) $m['xong'] ? 'var(--accent-success)' : '' ?>;"></div></div>
            <span style="font-size:12px;"><?= (int) $m['hien_tai'] ?> / <?= (int) $m['gia_tri_muc_tieu'] ?></span>
            <?php if (!(int) $m['xong']): ?>
              <a href="<?= e(url(aq_mission_action_url((string) $m['loai_muc_tieu']))) ?>" class="btn btn-sm btn-success">
                <i class="fa-solid fa-play"></i> Làm ngay
              </a>
            <?php else: ?>
              <span class="aq-badge badge-success"><i class="fa-solid fa-check"></i> Đã xong</span>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Kết bạn với người khác -->
  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:14px;"><i class="fa-solid fa-user-group" style="color:var(--accent-primary);"></i> Kết bạn &amp; Cộng đồng học tập</h2>
    <form method="GET" style="display:flex;gap:8px;margin-bottom:14px;">
      <input type="text" name="tim_ban" class="form-control" value="<?= e($searchFriend) ?>" placeholder="Tìm theo tên hoặc @username...">
      <button type="submit" class="btn btn-primary btn-sm">Tìm bạn</button>
    </form>

    <?php if ($foundPeople): ?>
      <div style="margin-bottom:14px;padding:10px;border-radius:10px;background:var(--bg-elevated);">
        <div style="font-size:12px;color:var(--text-muted);margin-bottom:8px;">Kết quả tìm kiếm:</div>
        <?php foreach ($foundPeople as $fp): ?>
          <div style="display:flex;align-items:center;justify-content:space-between;padding:6px 0;">
            <div style="display:flex;align-items:center;gap:8px;">
              <img src="<?= e(url($fp['anh_dai_dien'])) ?>" style="width:30px;height:30px;border-radius:50%;">
              <div><strong><?= e($fp['ho_ten']) ?></strong> <span style="font-size:12px;color:var(--text-muted);">@<?= e($fp['ten_tai_khoan']) ?></span></div>
            </div>
            <button type="button" class="btn btn-sm btn-success" onclick="friendAction('send', <?= (int) $fp['id'] ?>)">+ Kết bạn</button>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div style="display:flex;flex-direction:column;gap:8px;max-height:260px;overflow-y:auto;">
      <?php if (!$friendLinks): ?>
        <p style="color:var(--text-muted);font-size:13px;">Chưa có bạn bè hoặc lời mời kết bạn nào.</p>
      <?php else: ?>
        <?php foreach ($friendLinks as $fl):
            $isIncoming = ($fl['trang_thai'] === 'cho_duyet' && (int) $fl['nguoi_nhan_id'] === $uid);
        ?>
          <div style="display:flex;align-items:center;justify-content:space-between;padding:10px;border-radius:10px;background:var(--bg-elevated);border:1px solid var(--border-color);">
            <a href="<?= e(url('pages/cai_dat/ho_so.php?id=' . (int) $fl['friend_id'])) ?>" style="display:flex;align-items:center;gap:10px;color:var(--text-primary);">
              <img src="<?= e(url($fl['anh_dai_dien'])) ?>" style="width:34px;height:34px;border-radius:50%;">
              <div>
                <div style="font-weight:700;font-size:13.5px;"><?= e($fl['ho_ten']) ?></div>
                <div style="font-size:11.5px;color:var(--text-muted);">Cấp <?= (int) $fl['cap_do'] ?> &bull; <?= number_format((int) $fl['tong_xp']) ?> XP</div>
              </div>
            </a>
            <div style="display:flex;gap:6px;">
              <?php if ($isIncoming): ?>
                <button type="button" class="btn btn-sm btn-success" onclick="friendAction('accept', <?= (int) $fl['friend_id'] ?>)">Chấp nhận</button>
                <button type="button" class="btn btn-sm btn-danger" onclick="friendAction('remove', <?= (int) $fl['friend_id'] ?>)">Từ chối</button>
              <?php elseif ($fl['trang_thai'] === 'cho_duyet'): ?>
                <span class="aq-badge badge-warning">Đã gửi lời mời</span>
              <?php else: ?>
                <span class="aq-badge badge-success">Bạn bè</span>
                <button type="button" class="btn btn-sm btn-danger" onclick="friendAction('remove', <?= (int) $fl['friend_id'] ?>)" title="Hủy kết bạn"><i class="fa-solid fa-xmark"></i></button>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Bộ sưu tập Huy hiệu -->
<div class="aq-card">
  <h2 class="aq-card-title" style="margin-bottom:14px;"><i class="fa-solid fa-medal" style="color:var(--accent-warning);"></i> Bộ sưu tập Huy hiệu &amp; Thành tích</h2>
  <div class="grid-3">
    <?php foreach ($badges as $b):
        $owned = !empty($b['dat_duoc_luc']);
    ?>
      <div style="padding:12px;border-radius:var(--radius-md);background:var(--bg-elevated);border:1px solid <?= $owned ? e($b['mau_sac']) : 'var(--border-color)' ?>;opacity:<?= $owned ? '1' : '0.52' ?>;display:flex;gap:12px;align-items:center;">
        <div style="width:46px;height:46px;border-radius:12px;background:<?= e($b['mau_sac']) ?>22;color:<?= e($b['mau_sac']) ?>;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;">
          <i class="fa-solid <?= e($b['bieu_tuong']) ?>"></i>
        </div>
        <div>
          <div style="font-weight:700;font-size:14.5px;"><?= e($b['ten_thanh_tich']) ?></div>
          <div style="font-size:12.5px;color:var(--text-secondary);"><?= e($b['mo_ta']) ?></div>
          <div style="font-size:11.5px;margin-top:4px;color:<?= $owned ? 'var(--accent-success)' : 'var(--text-muted)' ?>;">
            <?= $owned ? 'Đã đạt (+' . (int) $b['xp_thuong'] . ' XP)' : 'Thưởng: +' . (int) $b['xp_thuong'] . ' XP' ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<script>
/** Gửi hành động kết bạn (gửi lời mời, chấp nhận hoặc hủy kết bạn) và tải lại trang. */
async function friendAction(action, targetId) {
  const res = await AlgoQuest.postJson('api/social/friends.php', { action, target_id: targetId });
  await AlgoQuest.alert(res.message);
  if (res.ok) location.reload();
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
