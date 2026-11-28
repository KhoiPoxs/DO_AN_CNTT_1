<?php
/**
 * Dashboard người dùng sau khi đăng nhập.
 */
require_once __DIR__ . '/core/permission.php';
require_once __DIR__ . '/core/xp_engine.php';

$currentUser = require_login();
$pdo = get_db();
$uid = (int) $currentUser['id'];
$lvl = tinh_cap_do_tu_xp((int) $currentUser['tong_xp']);

$chapters = lay_trang_thai_chuong_nguoi_dung($pdo, $uid, is_admin($currentUser));
$tongChuong = count($chapters);
$chuongHoanThanh = 0;
$tongBaiHoc = 0;
$baiDaHoc = 0;
foreach ($chapters as $ch) {
    if ($ch['da_vuot_qua']) $chuongHoanThanh++;
    $tongBaiHoc += $ch['tong_bai_hoc'];
    $baiDaHoc += $ch['so_bai_da_hoc'];
}
$tyLeHoanThanh = $tongBaiHoc > 0 ? (int) round(($baiDaHoc / $tongBaiHoc) * 100) : 0;

// Thống kê bài kiểm tra
$quizStat = $pdo->prepare('SELECT COUNT(*) AS tong_bai, COALESCE(AVG(thang_diem_10), 0) AS diem_tb FROM ket_qua_thi WHERE nguoi_dung_id = ?');
$quizStat->execute([$uid]);
$qStat = $quizStat->fetch();

// Tìm bài học tiếp theo để nút "Tiếp tục học" trỏ đúng chỗ
$nextLessonStmt = $pdo->prepare('
    SELECT bh.id, bh.tieu_de, ch.ten_chuong
    FROM bai_hoc bh
    INNER JOIN chuong_hoc ch ON ch.id = bh.chuong_id
    INNER JOIN mo_khoa_chuong mk ON mk.chuong_id = ch.id AND mk.nguoi_dung_id = ? AND mk.da_mo_khoa = 1
    LEFT JOIN tien_do_hoc td ON td.bai_hoc_id = bh.id AND td.nguoi_dung_id = ?
    WHERE bh.is_active = 1 AND COALESCE(td.da_hoan_thanh, 0) = 0
    ORDER BY ch.thu_tu ASC, bh.thu_tu ASC
    LIMIT 1
');
$nextLessonStmt->execute([$uid, $uid]);
$nextLesson = $nextLessonStmt->fetch();

// Lịch sử học gần đây
$recentLessonsStmt = $pdo->prepare('
    SELECT td.lan_cuoi_truy_cap, td.da_hoan_thanh, bh.id AS bai_id, bh.tieu_de, ch.ma_chuong
    FROM tien_do_hoc td
    INNER JOIN bai_hoc bh ON bh.id = td.bai_hoc_id
    INNER JOIN chuong_hoc ch ON ch.id = td.chuong_id
    WHERE td.nguoi_dung_id = ?
    ORDER BY td.lan_cuoi_truy_cap DESC LIMIT 5
');
$recentLessonsStmt->execute([$uid]);
$recentLessons = $recentLessonsStmt->fetchAll();

// Thành tích mới đạt được
$recentBadgesStmt = $pdo->prepare('
    SELECT tt.*, ndtt.dat_duoc_luc
    FROM nguoi_dung_thanh_tich ndtt
    INNER JOIN thanh_tich tt ON tt.id = ndtt.thanh_tich_id
    WHERE ndtt.nguoi_dung_id = ?
    ORDER BY ndtt.dat_duoc_luc DESC LIMIT 4
');
$recentBadgesStmt->execute([$uid]);
$recentBadges = $recentBadgesStmt->fetchAll();

// Điểm trung bình từng chương để vẽ biểu đồ Chart.js & phát hiện điểm yếu
$chapterScoresStmt = $pdo->prepare('
    SELECT ch.ma_chuong, ch.ten_chuong, COALESCE(MAX(kq.thang_diem_10), 0) AS diem_cao_nhat
    FROM chuong_hoc ch
    LEFT JOIN ket_qua_thi kq ON kq.chuong_id = ch.id AND kq.nguoi_dung_id = ?
    WHERE ch.is_active = 1
    GROUP BY ch.id, ch.ma_chuong, ch.ten_chuong, ch.thu_tu
    ORDER BY ch.thu_tu ASC
');
$chapterScoresStmt->execute([$uid]);
$chapterScores = $chapterScoresStmt->fetchAll();

// Đề xuất bài học ôn tập (nếu có chương đã mở nhưng điểm < 8)
$weakChapter = null;
foreach ($chapters as $ch) {
    if ($ch['da_mo_khoa'] && !$ch['da_vuot_qua']) {
        $weakChapter = $ch;
        break;
    }
}

$pageTitle = 'Dashboard – AlgoQuest';
$activeNav = 'dashboard';
$extraJs = ['https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js'];
include __DIR__ . '/includes/header.php';
?>

<!-- Banner Chào Mừng & Nút Tiếp Tục Học -->
<div class="aq-card" style="background:linear-gradient(135deg, rgba(14,165,233,0.18), rgba(99,102,241,0.14)), var(--bg-surface);margin-bottom:20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:18px;">
  <div style="display:flex;align-items:center;gap:16px;">
    <img src="<?= e(url($currentUser['anh_dai_dien'])) ?>" alt="Avatar" style="width:64px;height:64px;border-radius:50%;object-fit:cover;border:3px solid var(--accent-primary);">
    <div>
      <div style="font-size:12.5px;color:var(--accent-primary);font-weight:700;">CẤP ĐỘ <?= $lvl['cap_do'] ?> &bull; <?= e($lvl['danh_hieu']) ?></div>
      <h1 style="margin:2px 0 4px;font-size:22px;font-weight:800;">Xin chào, <?= e($currentUser['ho_ten']) ?>!</h1>
      <div style="font-size:13.5px;color:var(--text-secondary);">
        Tỷ lệ hoàn thành khóa học: <strong><?= $tyLeHoanThanh ?>%</strong> (<?= $baiDaHoc ?>/<?= $tongBaiHoc ?> bài học)
      </div>
    </div>
  </div>
  <div>
    <?php if ($nextLesson): ?>
      <a href="<?= e(url('pages/ly_thuyet/bai_hoc.php?id=' . (int) $nextLesson['id'])) ?>" class="btn btn-primary" style="padding:11px 20px;">
        <i class="fa-solid fa-play"></i> Tiếp tục học: <?= e($nextLesson['tieu_de']) ?>
      </a>
    <?php else: ?>
      <a href="<?= e(url('pages/ly_thuyet/index.php')) ?>" class="btn btn-primary">
        <i class="fa-solid fa-route"></i> Xem lộ trình học
      </a>
    <?php endif; ?>
  </div>
</div>

<!-- 4 Thẻ chỉ số nhanh -->
<div class="grid-4" style="margin-bottom:20px;">
  <div class="aq-card">
    <div style="font-size:12px;color:var(--text-muted);font-weight:600;">TỔNG XP</div>
    <div style="font-size:24px;font-weight:800;color:var(--accent-primary);margin-top:4px;"><?= number_format((int) $currentUser['tong_xp']) ?></div>
    <div style="font-size:12px;color:var(--text-secondary);margin-top:2px;">Chuỗi <?= (int) $currentUser['chuoi_ngay_hoc'] ?> ngày liên tiếp</div>
  </div>
  <div class="aq-card">
    <div style="font-size:12px;color:var(--text-muted);font-weight:600;">CHƯƠNG ĐÃ VƯỢT QUA</div>
    <div style="font-size:24px;font-weight:800;color:var(--accent-success);margin-top:4px;"><?= $chuongHoanThanh ?> / <?= $tongChuong ?></div>
    <div style="font-size:12px;color:var(--text-secondary);margin-top:2px;">Đạt &ge; 8/10 để mở khóa</div>
  </div>
  <div class="aq-card">
    <div style="font-size:12px;color:var(--text-muted);font-weight:600;">BÀI KIỂM TRA ĐÃ LÀM</div>
    <div style="font-size:24px;font-weight:800;color:var(--accent-warning);margin-top:4px;"><?= (int) $qStat['tong_bai'] ?></div>
    <div style="font-size:12px;color:var(--text-secondary);margin-top:2px;">Tự học &amp; Cuối chương</div>
  </div>
  <div class="aq-card">
    <div style="font-size:12px;color:var(--text-muted);font-weight:600;">ĐIỂM TRUNG BÌNH</div>
    <div style="font-size:24px;font-weight:800;color:var(--accent-purple);margin-top:4px;"><?= number_format((float) $qStat['diem_tb'], 1) ?> / 10</div>
    <div style="font-size:12px;color:var(--text-secondary);margin-top:2px;">Trên toàn bộ lượt thi</div>
  </div>
</div>

<!-- Biểu đồ tiến trình & Đề xuất học tập -->
<div class="grid-2" style="margin-bottom:20px;">
  <div class="aq-card">
    <div class="aq-card-header">
      <h2 class="aq-card-title"><i class="fa-solid fa-chart-column" style="color:var(--accent-primary);"></i> Điểm cao nhất theo Chương</h2>
    </div>
    <canvas id="chapterChart" height="190"></canvas>
  </div>

  <div class="aq-card">
    <div class="aq-card-header">
      <h2 class="aq-card-title"><i class="fa-solid fa-compass" style="color:var(--accent-success);"></i> Các chương đang học</h2>
      <a href="<?= e(url('pages/ly_thuyet/index.php')) ?>" style="font-size:13px;">Xem tất cả</a>
    </div>
    <div style="display:flex;flex-direction:column;gap:12px;max-height:245px;overflow-y:auto;">
      <?php foreach ($chapters as $ch):
          $pct = $ch['tong_bai_hoc'] > 0 ? (int) round(($ch['so_bai_da_hoc'] / $ch['tong_bai_hoc']) * 100) : 0;
      ?>
        <div style="padding:10px 12px;border-radius:10px;background:var(--bg-elevated);border:1px solid var(--border-color);opacity:<?= $ch['da_mo_khoa'] ? '1' : '0.55' ?>;">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
            <a href="<?= $ch['da_mo_khoa'] ? e(url('pages/ly_thuyet/chuong.php?id=' . (int) $ch['id'])) : '#' ?>" style="font-weight:600;font-size:13.5px;color:var(--text-primary);">
              <?= e($ch['ma_chuong']) ?>: <?= e($ch['ten_chuong']) ?>
            </a>
            <?php if ($ch['da_vuot_qua']): ?>
              <span class="aq-badge badge-success">Đã đạt</span>
            <?php elseif ($ch['da_mo_khoa']): ?>
              <span class="aq-badge badge-info"><?= $pct ?>%</span>
            <?php else: ?>
              <span class="aq-badge"><i class="fa-solid fa-lock"></i> Khóa</span>
            <?php endif; ?>
          </div>
          <div class="progress-track" style="height:6px;"><div class="progress-fill" style="width:<?= $pct ?>%;"></div></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Lịch sử gần đây & Thành tích mới -->
<div class="grid-2">
  <div class="aq-card">
    <div class="aq-card-header">
      <h2 class="aq-card-title"><i class="fa-solid fa-clock-rotate-left" style="color:var(--accent-info);"></i> Lịch sử học gần đây</h2>
    </div>
    <?php if (!$recentLessons): ?>
      <p style="color:var(--text-muted);font-size:13.5px;">Bạn chưa mở bài học nào. Hãy bắt đầu từ Chương 1!</p>
    <?php else: ?>
      <div style="display:flex;flex-direction:column;gap:10px;">
        <?php foreach ($recentLessons as $rl): ?>
          <a href="<?= e(url('pages/ly_thuyet/bai_hoc.php?id=' . (int) $rl['bai_id'])) ?>" style="display:flex;justify-content:space-between;align-items:center;padding:10px 12px;border-radius:10px;background:var(--bg-elevated);color:var(--text-primary);">
            <div>
              <div style="font-weight:600;font-size:13.5px;"><?= e($rl['ma_chuong']) ?> &bull; <?= e($rl['tieu_de']) ?></div>
              <div style="font-size:12px;color:var(--text-muted);"><?= e(thoi_gian_tuong_doi($rl['lan_cuoi_truy_cap'])) ?></div>
            </div>
            <span class="aq-badge <?= (int) $rl['da_hoan_thanh'] ? 'badge-success' : 'badge-warning' ?>">
              <?= (int) $rl['da_hoan_thanh'] ? 'Hoàn thành' : 'Đang học' ?>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="aq-card">
    <div class="aq-card-header">
      <h2 class="aq-card-title"><i class="fa-solid fa-award" style="color:var(--accent-warning);"></i> Thành tích mới đạt được</h2>
      <a href="<?= e(url('pages/thanh_tich/index.php')) ?>" style="font-size:13px;">Xem huy hiệu</a>
    </div>
    <?php if (!$recentBadges): ?>
      <p style="color:var(--text-muted);font-size:13.5px;">Hoàn thành bài học đầu tiên hoặc thi trắc nghiệm để mở khóa huy hiệu đầu tay!</p>
    <?php else: ?>
      <div class="grid-2" style="gap:10px;">
        <?php foreach ($recentBadges as $b): ?>
          <div style="padding:12px;border-radius:12px;background:var(--bg-elevated);border:1px solid var(--border-color);display:flex;align-items:center;gap:10px;">
            <i class="fa-solid <?= e($b['bieu_tuong']) ?>" style="font-size:20px;color:<?= e($b['mau_sac']) ?>;"></i>
            <div>
              <div style="font-weight:700;font-size:13px;"><?= e($b['ten_thanh_tich']) ?></div>
              <div style="font-size:11.5px;color:var(--text-muted);">+<?= (int) $b['xp_thuong'] ?> XP</div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($weakChapter): ?>
      <div class="alert alert-info" style="margin-top:14px;margin-bottom:0;">
        <i class="fa-solid fa-lightbulb"></i>
        <div>
          <strong>Đề xuất học tập:</strong> Hãy ôn lại <a href="<?= e(url('pages/ly_thuyet/chuong.php?id=' . (int) $weakChapter['id'])) ?>" style="font-weight:700;"><?= e($weakChapter['ten_chuong']) ?></a> và làm bài kiểm tra cuối chương để mở khóa chương kế tiếp!
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var ctx = document.getElementById('chapterChart');
  if (!ctx || typeof Chart === 'undefined') return;
  var labels = <?= json_encode(array_column($chapterScores, 'ma_chuong')) ?>;
  var scores = <?= json_encode(array_map('floatval', array_column($chapterScores, 'diem_cao_nhat'))) ?>;
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: labels,
      datasets: [{
        label: 'Điểm cao nhất (thang 10)',
        data: scores,
        backgroundColor: scores.map(s => s >= 8 ? 'rgba(16,185,129,0.78)' : 'rgba(14,165,233,0.72)'),
        borderRadius: 8
      }]
    },
    options: {
      responsive: true,
      scales: {
        y: { min: 0, max: 10, grid: { color: 'rgba(148,163,184,0.12)' } },
        x: { grid: { display: false } }
      },
      plugins: { legend: { display: false } }
    }
  });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
