<?php
/**
 * Bảng xếp hạng toàn hệ thống (6 phân loại: XP tổng, Trắc nghiệm, Phòng thi, Coding Arena, Tuần, Tháng).
 * Không công khai email và thông tin cá nhân nhạy cảm.
 */
require_once __DIR__ . '/../../core/permission.php';

$currentUser = current_user();
$pdo = get_db();
$tab = $_GET['tab'] ?? 'xp';

$rows = [];
$colLabel = 'Điểm';
if ($tab === 'quiz') {
    $colLabel = 'Điểm TB (10)';
    $rows = $pdo->query('
        SELECT nd.id, nd.ho_ten, nd.ten_tai_khoan, nd.anh_dai_dien, nd.cap_do, nd.hien_thanh_tich,
               ROUND(AVG(kq.thang_diem_10), 2) AS score,
               (SELECT COUNT(*) FROM nguoi_dung_thanh_tich nt WHERE nt.nguoi_dung_id = nd.id) AS so_huy_hieu
        FROM ket_qua_thi kq
        INNER JOIN nguoi_dung nd ON nd.id = kq.nguoi_dung_id
        WHERE nd.trang_thai = "hoat_dong" AND nd.ho_so_cong_khai = 1
        GROUP BY nd.id
        ORDER BY score DESC, COUNT(kq.id) DESC LIMIT 30
    ')->fetchAll();
} elseif ($tab === 'room') {
    $colLabel = 'Tổng điểm phòng thi';
    $rows = $pdo->query('
        SELECT nd.id, nd.ho_ten, nd.ten_tai_khoan, nd.anh_dai_dien, nd.cap_do, nd.hien_thanh_tich,
               ROUND(SUM(tv.diem_so), 1) AS score,
               (SELECT COUNT(*) FROM nguoi_dung_thanh_tich nt WHERE nt.nguoi_dung_id = nd.id) AS so_huy_hieu
        FROM thanh_vien_phong tv
        INNER JOIN nguoi_dung nd ON nd.id = tv.nguoi_dung_id
        WHERE tv.da_nop_bai = 1 AND nd.trang_thai = "hoat_dong" AND nd.ho_so_cong_khai = 1
        GROUP BY nd.id
        ORDER BY score DESC LIMIT 30
    ')->fetchAll();
} elseif ($tab === 'coding') {
    $colLabel = 'Tổng điểm Coding';
    $rows = $pdo->query('
        SELECT nd.id, nd.ho_ten, nd.ten_tai_khoan, nd.anh_dai_dien, nd.cap_do, nd.hien_thanh_tich,
               COALESCE(SUM(best_sub.max_diem), 0) AS score,
               (SELECT COUNT(*) FROM nguoi_dung_thanh_tich nt WHERE nt.nguoi_dung_id = nd.id) AS so_huy_hieu
        FROM (
            SELECT nguoi_dung_id, bai_tap_id, MAX(diem_so) AS max_diem
            FROM bai_nop GROUP BY nguoi_dung_id, bai_tap_id
        ) best_sub
        INNER JOIN nguoi_dung nd ON nd.id = best_sub.nguoi_dung_id
        WHERE nd.trang_thai = "hoat_dong" AND nd.ho_so_cong_khai = 1
        GROUP BY nd.id
        ORDER BY score DESC LIMIT 30
    ')->fetchAll();
} elseif ($tab === 'week') {
    $colLabel = 'XP tuần này';
    $rows = $pdo->query('
        SELECT nd.id, nd.ho_ten, nd.ten_tai_khoan, nd.anh_dai_dien, nd.cap_do, nd.hien_thanh_tich,
               SUM(lx.so_xp) AS score,
               (SELECT COUNT(*) FROM nguoi_dung_thanh_tich nt WHERE nt.nguoi_dung_id = nd.id) AS so_huy_hieu
        FROM lich_su_xp lx
        INNER JOIN nguoi_dung nd ON nd.id = lx.nguoi_dung_id
        WHERE YEARWEEK(lx.created_at, 1) = YEARWEEK(CURDATE(), 1) AND nd.trang_thai = "hoat_dong" AND nd.ho_so_cong_khai = 1
        GROUP BY nd.id
        ORDER BY score DESC LIMIT 30
    ')->fetchAll();
} elseif ($tab === 'month') {
    $colLabel = 'XP tháng này';
    $rows = $pdo->query('
        SELECT nd.id, nd.ho_ten, nd.ten_tai_khoan, nd.anh_dai_dien, nd.cap_do, nd.hien_thanh_tich,
               SUM(lx.so_xp) AS score,
               (SELECT COUNT(*) FROM nguoi_dung_thanh_tich nt WHERE nt.nguoi_dung_id = nd.id) AS so_huy_hieu
        FROM lich_su_xp lx
        INNER JOIN nguoi_dung nd ON nd.id = lx.nguoi_dung_id
        WHERE YEAR(lx.created_at) = YEAR(CURDATE()) AND MONTH(lx.created_at) = MONTH(CURDATE()) AND nd.trang_thai = "hoat_dong" AND nd.ho_so_cong_khai = 1
        GROUP BY nd.id
        ORDER BY score DESC LIMIT 30
    ')->fetchAll();
} else {
    $tab = 'xp';
    $colLabel = 'Tổng XP';
    $rows = $pdo->query('
        SELECT nd.id, nd.ho_ten, nd.ten_tai_khoan, nd.anh_dai_dien, nd.cap_do, nd.hien_thanh_tich,
               nd.tong_xp AS score,
               (SELECT COUNT(*) FROM nguoi_dung_thanh_tich nt WHERE nt.nguoi_dung_id = nd.id) AS so_huy_hieu
        FROM nguoi_dung nd
        WHERE nd.trang_thai = "hoat_dong" AND nd.ho_so_cong_khai = 1
        ORDER BY nd.tong_xp DESC LIMIT 30
    ')->fetchAll();
}

$tabs = [
    'xp' => 'XP Tổng',
    'quiz' => 'Điểm trắc nghiệm',
    'room' => 'Thi đấu phòng',
    'coding' => 'Thực hành Coding',
    'week' => 'Theo tuần',
    'month' => 'Theo tháng',
];

$pageTitle = 'Bảng xếp hạng – AlgoQuest';
$activeNav = 'bang_xep_hang';
include __DIR__ . '/../../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:20px;">
  <h1 style="margin:0 0 12px;font-size:23px;font-weight:800;"><i class="fa-solid fa-ranking-star" style="color:#fbbf24;"></i> Bảng xếp hạng Toàn hệ thống</h1>
  <div style="display:flex;flex-wrap:wrap;gap:8px;">
    <?php foreach ($tabs as $k => $label): ?>
      <a href="<?= e(url('pages/bang_xep_hang/index.php?tab=' . $k)) ?>" class="btn btn-sm <?= $tab === $k ? 'btn-primary' : 'btn-outline' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="aq-card">
  <div class="table-wrap">
    <table class="aq-table">
      <thead>
        <tr>
          <th>Hạng</th>
          <th>Người chơi</th>
          <th>Cấp độ</th>
          <th>Thành tích</th>
          <th><?= e($colLabel) ?></th>
          <th>Hồ sơ</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--text-muted);">Chưa có dữ liệu xếp hạng cho mục này.</td></tr>
        <?php else: ?>
          <?php foreach ($rows as $idx => $r): ?>
            <tr>
              <td>
                <strong style="font-size:16px;color:<?= $idx === 0 ? '#fbbf24' : ($idx === 1 ? '#94a3b8' : ($idx === 2 ? '#d97706' : 'var(--text-secondary)')) ?>;">
                  #<?= $idx + 1 ?>
                </strong>
              </td>
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  <img src="<?= e(url($r['anh_dai_dien'])) ?>" alt="Avatar" style="width:36px;height:36px;border-radius:50%;object-fit:cover;">
                  <div>
                    <div style="font-weight:700;"><?= e($r['ho_ten']) ?></div>
                    <div style="font-size:12px;color:var(--text-muted);">@<?= e($r['ten_tai_khoan']) ?></div>
                  </div>
                </div>
              </td>
              <td><span class="aq-badge badge-info">Cấp <?= (int) $r['cap_do'] ?></span></td>
              <td><?= (int) $r['hien_thanh_tich'] ? (int) $r['so_huy_hieu'] . ' huy hiệu' : '<span style="color:var(--text-muted);">Ẩn</span>' ?></td>
              <td><strong style="color:var(--accent-primary);font-size:15px;"><?= number_format((float) $r['score'], $tab === 'quiz' ? 2 : 0) ?></strong></td>
              <td>
                <a href="<?= e(url('pages/cai_dat/ho_so.php?id=' . (int) $r['id'])) ?>" class="btn btn-sm btn-outline">Xem hồ sơ</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
