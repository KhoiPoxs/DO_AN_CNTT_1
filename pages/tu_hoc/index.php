<?php
/**
 * Trang Tự học & Thi trắc nghiệm: Chọn chương, chủ đề, độ khó, số câu, thời gian, chế độ luyện tập / thi thử / cuối chương.
 */
require_once __DIR__ . '/../../core/permission.php';

$currentUser = require_login();
$pdo = get_db();
$uid = (int) $currentUser['id'];

$chapters = lay_trang_thai_chuong_nguoi_dung($pdo, $uid, is_admin($currentUser));
$topics = $pdo->query('SELECT DISTINCT chu_de FROM cau_hoi WHERE trang_thai_duyet = "da_duyet" ORDER BY chu_de ASC')->fetchAll(PDO::FETCH_COLUMN);

$examsStmt = $pdo->prepare('
    SELECT dt.*, ch.ma_chuong
    FROM de_thi dt
    LEFT JOIN chuong_hoc ch ON ch.id = dt.chuong_id
    WHERE dt.is_active = 1 AND dt.trang_thai_duyet = "da_duyet"
      AND (dt.che_do_cong_khai = 1 OR dt.nguoi_tao_id = ?)
    ORDER BY dt.loai_de ASC, dt.chuong_id ASC, dt.id DESC
');
$examsStmt->execute([$uid]);
$exams = $examsStmt->fetchAll();

$histStmt = $pdo->prepare('
    SELECT kq.*, dt.ten_de_thi, ch.ma_chuong
    FROM ket_qua_thi kq
    LEFT JOIN de_thi dt ON dt.id = kq.de_thi_id
    LEFT JOIN chuong_hoc ch ON ch.id = kq.chuong_id
    WHERE kq.nguoi_dung_id = ?
    ORDER BY kq.created_at DESC LIMIT 8
');
$histStmt->execute([$uid]);
$history = $histStmt->fetchAll();

$pageTitle = 'Tự học & Thi trắc nghiệm – AlgoQuest';
$activeNav = 'tu_hoc';
include __DIR__ . '/../../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
  <div>
    <h1 style="margin:0 0 4px;font-size:23px;font-weight:800;">Tự học &amp; Thi trắc nghiệm</h1>
    <p style="margin:0;color:var(--text-secondary);font-size:13.5px;">Ôn tập theo chương, luyện tập không giới hạn thời gian hoặc thi cuối chương đạt &ge; 8/10 để mở khóa chương mới.</p>
  </div>
  <a href="<?= e(url('pages/tu_hoc/tao_de.php')) ?>" class="btn btn-primary">
    <i class="fa-solid fa-plus"></i> Tự tạo đề thi / Tạo bằng AI
  </a>
</div>

<div class="grid-2" style="margin-bottom:20px;">
  <!-- Tạo bài làm ngẫu nhiên tùy chỉnh -->
  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:14px;"><i class="fa-solid fa-sliders" style="color:var(--accent-primary);"></i> Tùy chỉnh bài luyện tập / Thi ngẫu nhiên</h2>
    <form action="<?= e(url('pages/tu_hoc/lam_bai.php')) ?>" method="GET">
      <div class="form-group">
        <label class="form-label">Chế độ làm bài</label>
        <select name="che_do" class="form-select">
          <option value="luyen_tap">Chế độ Luyện tập (Không giới hạn thời gian)</option>
          <option value="thi_thu">Chế độ Thi thử (Có đồng hồ đếm ngược)</option>
        </select>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Chọn chương</label>
          <select name="chuong_id" class="form-select">
            <option value="">Tất cả các chương</option>
            <?php foreach ($chapters as $ch): ?>
              <option value="<?= (int) $ch['id'] ?>"><?= e($ch['ma_chuong']) ?>: <?= e($ch['ten_chuong']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Chủ đề</label>
          <select name="chu_de" class="form-select">
            <option value="">Mọi chủ đề</option>
            <?php foreach ($topics as $t): ?>
              <option value="<?= e($t) ?>"><?= e($t) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="grid-3">
        <div class="form-group">
          <label class="form-label">Mức độ khó</label>
          <select name="muc_do" class="form-select">
            <option value="">Hỗn hợp</option>
            <option value="de">Dễ</option>
            <option value="trung_binh">Trung bình</option>
            <option value="kho">Khó</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Số lượng câu</label>
          <select name="so_cau" class="form-select">
            <option value="5">5 câu</option>
            <option value="10" selected>10 câu</option>
            <option value="15">15 câu</option>
            <option value="20">20 câu</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Thời gian (phút)</label>
          <input type="number" name="thoi_gian" class="form-control" value="15" min="5" max="90">
        </div>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;">
        <i class="fa-solid fa-play"></i> Bắt đầu làm bài ngay
      </button>
    </form>
  </div>

  <!-- Danh sách đề cuối chương & Đề thi thử -->
  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:14px;"><i class="fa-solid fa-unlock-keyhole" style="color:var(--accent-success);"></i> Bài thi cuối chương &amp; Đề thi chuẩn</h2>
    <div style="display:flex;flex-direction:column;gap:10px;max-height:360px;overflow-y:auto;">
      <?php
      $unlockMap = [];
      foreach ($chapters as $ch) $unlockMap[(int) $ch['id']] = $ch['da_mo_khoa'];
      foreach ($exams as $ex):
          $isLocked = $ex['loai_de'] === 'cuoi_chuong' && !empty($ex['chuong_id']) && empty($unlockMap[(int) $ex['chuong_id']]);
      ?>
        <div style="padding:12px;border-radius:12px;background:var(--bg-elevated);border:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;gap:10px;opacity:<?= $isLocked ? '0.55' : '1' ?>;">
          <div>
            <div style="font-weight:700;font-size:14px;"><?= e($ex['ten_de_thi']) ?></div>
            <div style="font-size:12px;color:var(--text-muted);">
              <?= (int) $ex['so_cau_hoi'] ?> câu &bull; <?= (int) $ex['thoi_gian_phut'] ?> phút
              <?= $ex['loai_de'] === 'cuoi_chuong' ? '&bull; Cần &ge; 8/10 để mở khóa' : '' ?>
            </div>
          </div>
          <?php if ($isLocked): ?>
            <span class="aq-badge"><i class="fa-solid fa-lock"></i> Khóa</span>
          <?php else: ?>
            <a href="<?= e(url('pages/tu_hoc/lam_bai.php?de_thi_id=' . (int) $ex['id'])) ?>" class="btn btn-sm btn-success">Thi ngay</a>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Lịch sử làm bài -->
<div class="aq-card">
  <h2 class="aq-card-title" style="margin-bottom:12px;"><i class="fa-solid fa-clock-rotate-left" style="color:var(--accent-info);"></i> Lịch sử làm bài gần đây</h2>
  <div class="table-wrap">
    <table class="aq-table">
      <thead>
        <tr>
          <th>Bài thi / Chương</th>
          <th>Chế độ</th>
          <th>Đúng / Tổng</th>
          <th>Điểm (10)</th>
          <th>Thời gian</th>
          <th>Kết quả</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$history): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--text-muted);">Chưa có lịch sử làm bài.</td></tr>
        <?php else: ?>
          <?php foreach ($history as $h): ?>
            <tr>
              <td><strong><?= e($h['ten_de_thi'] ?: ($h['ma_chuong'] ? 'Ôn tập ' . $h['ma_chuong'] : 'Bài luyện tập ngẫu nhiên')) ?></strong></td>
              <td><span class="aq-badge"><?= e($h['che_do_thi']) ?></span></td>
              <td><?= (int) $h['so_cau_dung'] ?> / <?= (int) $h['tong_cau'] ?></td>
              <td><strong><?= number_format((float) $h['thang_diem_10'], 1) ?></strong></td>
              <td><?= (int) $h['thoi_gian_lam_giay'] ?> giây</td>
              <td>
                <a href="<?= e(url('pages/tu_hoc/ket_qua.php?id=' . (int) $h['id'])) ?>" class="btn btn-sm btn-outline">Xem chi tiết</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
