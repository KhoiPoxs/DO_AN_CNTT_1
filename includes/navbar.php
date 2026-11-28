<?php
/**
 * Topbar thống nhất: Tìm kiếm toàn cục (Ctrl+K), Streak, XP, Thông báo, Theme, Avatar.
 */
$unreadNotifs = [];
$unreadCount = 0;
if ($currentUser) {
    try {
        $pdoNav = get_db();
        $stN = $pdoNav->prepare('SELECT * FROM thong_bao WHERE nguoi_dung_id = ? ORDER BY created_at DESC LIMIT 8');
        $stN->execute([(int) $currentUser['id']]);
        $unreadNotifs = $stN->fetchAll();
        foreach ($unreadNotifs as $n) {
            if ((int) $n['da_doc'] === 0) $unreadCount++;
        }
    } catch (Throwable $e) {
    }
}
?>
<header class="app-topbar">
  <div style="display:flex;align-items:center;gap:12px;">
    <button type="button" class="icon-btn mobile-menu-btn" id="mobileMenuBtn" aria-label="Mở menu">
      <i class="fa-solid fa-bars"></i>
    </button>
    <form class="topbar-search" action="<?= e(url('search.php')) ?>" method="GET">
      <i class="fa-solid fa-magnifying-glass" style="color:var(--text-muted);font-size:13px;"></i>
      <input type="text" id="globalSearchInput" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Tìm bài học, thuật toán, bài tập...">
      <span class="kbd-hint">Ctrl K</span>
    </form>
  </div>

  <div class="topbar-actions">
    <?php if ($currentUser): ?>
      <span class="stat-pill" title="Chuỗi ngày học liên tiếp">
        <i class="fa-solid fa-fire" style="color:#f97316;"></i>
        <span><?= (int) $currentUser['chuoi_ngay_hoc'] ?> ngày</span>
      </span>
      <span class="stat-pill" title="Tổng điểm kinh nghiệm (XP)">
        <i class="fa-solid fa-bolt" style="color:#0ea5e9;"></i>
        <span><?= number_format((int) $currentUser['tong_xp']) ?> XP</span>
      </span>

      <div class="dropdown-wrap">
        <button type="button" class="icon-btn" data-dropdown-toggle="notifDropdown" aria-label="Thông báo">
          <i class="fa-regular fa-bell"></i>
          <?php if ($unreadCount > 0): ?>
            <span class="badge-dot" id="notifCountBadge"><?= $unreadCount ?></span>
          <?php endif; ?>
        </button>
        <div class="dropdown-menu" id="notifDropdown">
          <div style="padding:12px 14px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;">
            <strong style="font-size:13.5px;">Thông báo</strong>
            <button type="button" id="markAllNotifRead" class="btn btn-sm btn-outline" style="padding:3px 8px;font-size:11px;">Đánh dấu đã đọc</button>
          </div>
          <div style="max-height:300px;overflow-y:auto;">
            <?php if (!$unreadNotifs): ?>
              <div style="padding:18px;text-align:center;color:var(--text-muted);font-size:13px;">Chưa có thông báo nào.</div>
            <?php else: ?>
              <?php foreach ($unreadNotifs as $tb): ?>
                <a href="<?= e($tb['duong_dan'] ? url($tb['duong_dan']) : '#') ?>"
                   class="<?= (int) $tb['da_doc'] === 0 ? 'notif-unread' : '' ?>"
                   style="display:block;padding:10px 14px;border-bottom:1px solid var(--border-color);color:var(--text-primary);<?= (int) $tb['da_doc'] === 0 ? 'background:rgba(14,165,233,0.08);' : '' ?>">
                  <div style="font-weight:600;font-size:13px;"><?= e($tb['tieu_de']) ?></div>
                  <div style="font-size:12px;color:var(--text-secondary);"><?= e($tb['noi_dung']) ?></div>
                  <div style="font-size:11px;color:var(--text-muted);margin-top:3px;"><?= e(thoi_gian_tuong_doi($tb['created_at'])) ?></div>
                </a>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <button type="button" class="icon-btn" id="themeToggleBtn" title="Chuyển Dark / Light Mode">
      <i class="fa-solid fa-sun" id="themeToggleIcon"></i>
    </button>

    <?php if ($currentUser): ?>
      <a href="<?= e(url('pages/cai_dat/ho_so.php')) ?>" style="display:flex;align-items:center;gap:8px;color:var(--text-primary);" title="Hồ sơ cá nhân">
        <img src="<?= e(url($currentUser['anh_dai_dien'])) ?>" alt="Avatar" style="width:36px;height:36px;border-radius:50%;object-fit:cover;border:2px solid var(--accent-primary);">
      </a>
    <?php endif; ?>
  </div>
</header>
