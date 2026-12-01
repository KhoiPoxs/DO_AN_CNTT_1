<?php
/**
 * Cột phải Gamification (Level, Nhiệm vụ hằng ngày, Bảng xếp hạng mini).
 */
if ($currentUser && !$hideRightRail):
    $lvl = tinh_cap_do_tu_xp((int) $currentUser['tong_xp']);
    $dailyMissions = [];
    $topUsers = [];
    try {
        $pdoRail = get_db();
        $todayKey = date('Y-m-d');
        $stM = $pdoRail->prepare('
            SELECT nv.*, COALESCE(td.gia_tri_hien_tai, 0) AS gia_tri_hien_tai, COALESCE(td.da_hoan_thanh, 0) AS da_hoan_thanh
            FROM nhiem_vu nv
            LEFT JOIN tien_do_nhiem_vu td ON td.nhiem_vu_id = nv.id AND td.nguoi_dung_id = ? AND td.ky_ap_dung = ?
            WHERE nv.is_active = 1 AND nv.chu_ky = "hang_ngay"
            ORDER BY nv.id ASC LIMIT 3
        ');
        $stM->execute([(int) $currentUser['id'], $todayKey]);
        $dailyMissions = $stM->fetchAll();

        $topUsers = $pdoRail->query('
            SELECT id, ho_ten, ten_tai_khoan, anh_dai_dien, tong_xp, cap_do
            FROM nguoi_dung
            WHERE trang_thai = "hoat_dong" AND ho_so_cong_khai = 1
            ORDER BY tong_xp DESC LIMIT 5
        ')->fetchAll();
    } catch (Throwable $e) {
    }
?>
<aside class="app-right-rail">
  <div class="aq-card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
      <div>
        <div style="font-size:12px;color:var(--text-muted);font-weight:600;">CẤP ĐỘ <?= $lvl['cap_do'] ?></div>
        <div style="font-weight:700;font-size:15px;"><?= e($lvl['danh_hieu']) ?></div>
      </div>
      <span class="aq-badge badge-info">Còn <?= number_format($lvl['xp_can_tiep']) ?> XP</span>
    </div>
    <div class="progress-track">
      <div class="progress-fill" style="width:<?= $lvl['phan_tram'] ?>%;"></div>
    </div>
    <div style="font-size:12px;color:var(--text-muted);margin-top:6px;display:flex;justify-content:space-between;">
      <span><?= number_format($lvl['xp_hien_tai']) ?> XP</span>
      <span>Mục tiêu: <?= number_format($lvl['xp_muc_ke']) ?> XP</span>
    </div>
  </div>

  <div class="aq-card">
    <div class="aq-card-header" style="margin-bottom:10px;">
      <h3 class="aq-card-title" style="font-size:14.5px;"><i class="fa-solid fa-bullseye" style="color:var(--accent-warning);"></i> Nhiệm vụ hằng ngày</h3>
      <a href="<?= e(url('pages/thanh_tich/index.php')) ?>" style="font-size:12px;">Xem tất cả</a>
    </div>
    <div style="display:flex;flex-direction:column;gap:12px;">
      <?php foreach ($dailyMissions as $m):
          $pct = min(100, (int) round(((int) $m['gia_tri_hien_tai'] / max(1, (int) $m['gia_tri_muc_tieu'])) * 100));
          $isDone = ((int) $m['da_hoan_thanh'] === 1);
      ?>
        <div>
          <div style="display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:4px;gap:6px;">
            <span style="font-weight:500;"><?= e($m['ten_nhiem_vu']) ?></span>
            <span style="color:var(--accent-primary);font-weight:600;white-space:nowrap;">+<?= (int) $m['xp_thuong'] ?> XP</span>
          </div>
          <div class="progress-track" style="height:7px;">
            <div class="progress-fill" style="width:<?= $pct ?>%;background:<?= $isDone ? 'var(--accent-success)' : '' ?>;"></div>
          </div>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-top:6px;">
            <span style="font-size:11px;color:var(--text-muted);"><?= (int) $m['gia_tri_hien_tai'] ?>/<?= (int) $m['gia_tri_muc_tieu'] ?></span>
            <?php if (!$isDone): ?>
              <a href="<?= e(url(aq_mission_action_url((string) $m['loai_muc_tieu']))) ?>" class="btn btn-sm btn-success" style="padding:2px 9px;min-height:24px;font-size:11.5px;">
                <i class="fa-solid fa-play"></i> Làm ngay
              </a>
            <?php else: ?>
              <span class="aq-badge badge-success" style="font-size:10.5px;">Đã xong</span>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="aq-card">
    <div class="aq-card-header" style="margin-bottom:10px;">
      <h3 class="aq-card-title" style="font-size:14.5px;"><i class="fa-solid fa-crown" style="color:#fbbf24;"></i> Bảng xếp hạng</h3>
      <a href="<?= e(url('pages/bang_xep_hang/index.php')) ?>" style="font-size:12px;">Chi tiết</a>
    </div>
    <div style="display:flex;flex-direction:column;gap:10px;">
      <?php foreach ($topUsers as $idx => $u): ?>
        <a href="<?= e(url('pages/cai_dat/ho_so.php?id=' . (int) $u['id'])) ?>" style="display:flex;align-items:center;gap:10px;color:var(--text-primary);">
          <span style="width:20px;font-weight:700;font-size:13px;color:<?= $idx === 0 ? '#fbbf24' : ($idx === 1 ? '#94a3b8' : ($idx === 2 ? '#d97706' : 'var(--text-muted)')) ?>;">#<?= $idx + 1 ?></span>
          <img src="<?= e(url($u['anh_dai_dien'])) ?>" alt="Avatar" style="width:30px;height:30px;border-radius:50%;object-fit:cover;">
          <div style="flex:1;min-width:0;">
            <div style="font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($u['ho_ten']) ?></div>
            <div style="font-size:11px;color:var(--text-muted);">Cấp <?= (int) $u['cap_do'] ?></div>
          </div>
          <span style="font-size:12.5px;font-weight:700;color:var(--accent-primary);"><?= number_format((int) $u['tong_xp']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</aside>
<?php endif; ?>
