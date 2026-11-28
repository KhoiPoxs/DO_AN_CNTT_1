<?php
/**
 * Header HTML chung cho toàn bộ trang (người học & quản trị).
 */
require_once __DIR__ . '/../core/permission.php';
require_once __DIR__ . '/../core/xp_engine.php';

$pageTitle = $pageTitle ?? APP_NAME . ' – ' . APP_SLOGAN;
$currentUser = $currentUser ?? current_user();
$userTheme = $currentUser['che_do_giao_dien'] ?? 'dark';
$isMinimalLayout = $isMinimalLayout ?? false;
$hideRightRail = $hideRightRail ?? false;
$hideAiBubble = $hideAiBubble ?? false;
?>
<!DOCTYPE html>
<html lang="vi" data-theme="<?= e($userTheme === 'light' ? 'light' : 'dark') ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="<?= e(url('assets/css/design-system.css')) ?>">
  <?php if (!empty($extraCss) && is_array($extraCss)): ?>
    <?php foreach ($extraCss as $cssPath): ?>
      <link rel="stylesheet" href="<?= e(str_starts_with($cssPath, 'http') ? $cssPath : url($cssPath)) ?>">
    <?php endforeach; ?>
  <?php endif; ?>
  <script>
    (function () {
      var saved = localStorage.getItem('aq_theme') || <?= json_encode($userTheme) ?>;
      var resolved = saved === 'auto'
        ? (window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark')
        : saved;
      document.documentElement.setAttribute('data-theme', resolved === 'light' ? 'light' : 'dark');
    })();
    window.AQ_BASE_URL = <?= json_encode(BASE_URL) ?>;
    window.AQ_CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;
    window.AQ_LOGGED_IN = <?= $currentUser ? 'true' : 'false' ?>;
    window.AQ_USER_THEME = <?= json_encode($userTheme) ?>;
    window.AQ_AI_CONTEXT = <?= json_encode($aiContext ?? ['page' => $pageTitle], JSON_UNESCAPED_UNICODE) ?>;
  </script>
</head>
<body>
<?php if (!$isMinimalLayout): ?>
<div class="app-shell">
  <?php include __DIR__ . '/sidebar.php'; ?>
  <div class="app-main-wrap">
    <?php include __DIR__ . '/navbar.php'; ?>
    <div class="app-content-grid">
      <main class="app-main-col">
        <?php foreach (get_flashes() as $fl): ?>
          <div class="alert alert-<?= e($fl['type'] === 'error' ? 'error' : $fl['type']) ?>">
            <i class="fa-solid fa-circle-info" style="margin-top:3px;"></i>
            <div><?= e($fl['message']) ?></div>
          </div>
        <?php endforeach; ?>
<?php endif; ?>
