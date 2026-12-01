<?php
/**
 * Sidebar điều hướng thống nhất cho toàn bộ ứng dụng.
 */
$reqUri = $_SERVER['REQUEST_URI'] ?? '';
$activeKey = $activeNav ?? '';
/** Kết xuất một liên kết điều hướng trên Sidebar và đánh dấu trạng thái active nếu khớp trang hiện tại. */
$navItem = static function (string $key, string $href, string $icon, string $label) use ($activeKey, $reqUri): void {
    $isActive = $activeKey !== '' ? ($activeKey === $key) : str_contains($reqUri, $href);
    echo '<a class="nav-link-item ' . ($isActive ? 'active' : '') . '" href="' . e(url($href)) . '">';
    echo '<i class="' . e($icon) . '"></i><span>' . e($label) . '</span></a>';
};
?>
<aside class="app-sidebar" id="appSidebar">
  <a class="sidebar-brand" href="<?= e(url($currentUser ? 'dashboard.php' : 'index.php')) ?>">
    <span class="brand-logo-badge"><i class="fa-solid fa-diagram-project"></i></span>
    <span>AlgoQuest</span>
  </a>

  <nav class="sidebar-nav">
    <div class="nav-section-label">Học tập</div>
    <?php
    if ($currentUser) {
        $navItem('dashboard', 'dashboard.php', 'fa-solid fa-gauge-high', 'Dashboard');
    } else {
        $navItem('home', 'index.php', 'fa-solid fa-house', 'Giới thiệu');
    }
    $navItem('ly_thuyet', 'pages/ly_thuyet/index.php', 'fa-solid fa-route', 'Hành trình 8 chương');
    $navItem('truc_quan', 'pages/truc_quan/index.php', 'fa-solid fa-wand-magic-sparkles', 'Trực quan thuật toán');
    $navItem('tu_hoc', 'pages/tu_hoc/index.php', 'fa-solid fa-circle-check', 'Tự học & Trắc nghiệm');

    echo '<div class="nav-section-label">Thực chiến &amp; Cộng đồng</div>';
    $navItem('tao_de', 'pages/tu_hoc/tao_de.php', 'fa-solid fa-file-circle-plus', 'Tạo đề thi & AI');
    $navItem('phong_thi', 'pages/phong_thi/index.php', 'fa-solid fa-trophy', 'Phòng thi đấu');
    $navItem('thuc_hanh', 'pages/thuc_hanh/index.php', 'fa-solid fa-code', 'Coding Arena');
    $navItem('ai_assistant', 'pages/ai_assistant/index.php', 'fa-solid fa-robot', 'Trợ lý AI Gemini');

    echo '<div class="nav-section-label">Tiến độ &amp; Thành tựu</div>';
    $navItem('thanh_tich', 'pages/thanh_tich/index.php', 'fa-solid fa-medal', 'Nhiệm vụ & Bạn bè');
    $navItem('bang_xep_hang', 'pages/bang_xep_hang/index.php', 'fa-solid fa-ranking-star', 'Bảng xếp hạng');
    $navItem('chung_chi', 'pages/chung_chi/index.php', 'fa-solid fa-certificate', 'Chứng chỉ PDF');

    if ($currentUser && is_admin($currentUser)) {
        echo '<div class="nav-section-label">Quản trị hệ thống</div>';
        $navItem('admin', 'admin/index.php', 'fa-solid fa-shield-halved', 'Trang quản trị Admin');
    }
    ?>
  </nav>

  <div class="sidebar-footer">
    <?php if ($currentUser): ?>
      <?php
      $navItem('ho_so', 'pages/cai_dat/ho_so.php', 'fa-solid fa-user', 'Hồ sơ cá nhân');
      $navItem('cai_dat', 'pages/cai_dat/index.php', 'fa-solid fa-gear', 'Cài đặt tài khoản');
      ?>
      <a class="nav-link-item" href="<?= e(url('logout.php')) ?>" data-confirm-logout="1" style="color:var(--accent-danger);">
        <i class="fa-solid fa-right-from-bracket"></i><span>Đăng xuất</span>
      </a>
    <?php else: ?>
      <a class="btn btn-primary" href="<?= e(url('login.php')) ?>" style="width:100%;margin-bottom:8px;">Đăng nhập</a>
      <a class="btn btn-outline" href="<?= e(url('register.php')) ?>" style="width:100%;">Đăng ký miễn phí</a>
    <?php endif; ?>
  </div>
</aside>
