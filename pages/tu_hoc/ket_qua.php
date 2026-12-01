<?php
/**
 * Trang xem chi tiết kết quả bài thi, giải thích đáp án, phân tích câu sai & gợi ý ôn tập.
 */
require_once __DIR__ . '/../../core/permission.php';

$currentUser = require_login();
$pdo = get_db();
$uid = (int) $currentUser['id'];
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('
    SELECT kq.*, dt.ten_de_thi, ch.ten_chuong, ch.id AS c_id
    FROM ket_qua_thi kq
    LEFT JOIN de_thi dt ON dt.id = kq.de_thi_id
    LEFT JOIN chuong_hoc ch ON ch.id = kq.chuong_id
    WHERE kq.id = ? AND kq.nguoi_dung_id = ?
    LIMIT 1
');
$stmt->execute([$id, $uid]);
$kq = $stmt->fetch();

if (!$kq) {
    set_flash('error', 'Không tìm thấy kết quả bài thi.');
    redirect('pages/tu_hoc/index.php');
}

$details = json_decode((string) $kq['chi_tiet_tra_loi_json'], true) ?: [];
$qIds = array_column($details, 'cau_hoi_id');
$questionsMap = [];
$answersMap = [];

if ($qIds) {
    $inMarks = implode(',', array_fill(0, count($qIds), '?'));
    $qStmt = $pdo->prepare("SELECT * FROM cau_hoi WHERE id IN ($inMarks)");
    $qStmt->execute($qIds);
    foreach ($qStmt->fetchAll() as $q) $questionsMap[(int) $q['id']] = $q;

    $aStmt = $pdo->prepare("SELECT * FROM dap_an WHERE cau_hoi_id IN ($inMarks) ORDER BY thu_tu ASC");
    $aStmt->execute($qIds);
    foreach ($aStmt->fetchAll() as $a) $answersMap[(int) $a['cau_hoi_id']][] = $a;
}

// Gợi ý bài học nếu chưa đạt
$reviewLessons = [];
if (!(int) $kq['da_dat'] && !empty($kq['c_id'])) {
    $lStmt = $pdo->prepare('SELECT id, tieu_de FROM bai_hoc WHERE chuong_id = ? AND is_active = 1 ORDER BY thu_tu ASC');
    $lStmt->execute([(int) $kq['c_id']]);
    $reviewLessons = $lStmt->fetchAll();
}

$pageTitle = 'Kết quả bài thi – AlgoQuest';
$activeNav = 'tu_hoc';
$aiContext = ['page' => 'Xem kết quả thi đạt ' . $kq['thang_diem_10'] . '/10', 'chuong_id' => $kq['c_id'] ?: null];
include __DIR__ . '/../../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:20px;border-left:4px solid <?= (int) $kq['da_dat'] ? 'var(--accent-success)' : 'var(--accent-warning)' ?>;">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
    <div>
      <span class="aq-badge <?= (int) $kq['da_dat'] ? 'badge-success' : 'badge-warning' ?>">
        <?= (int) $kq['da_dat'] ? 'ĐẠT YÊU CẦU' : 'CHƯA ĐẠT (Cần >= 8.0)' ?>
      </span>
      <h1 style="margin:8px 0 4px;font-size:24px;font-weight:800;">
        Điểm số: <?= number_format((float) $kq['thang_diem_10'], 1) ?> / 10
      </h1>
      <div style="color:var(--text-secondary);font-size:14px;">
        Đúng <strong><?= (int) $kq['so_cau_dung'] ?>/<?= (int) $kq['tong_cau'] ?></strong> câu &bull;
        Thời gian: <strong><?= (int) $kq['thoi_gian_lam_giay'] ?>s</strong> &bull;
        Nhận <strong>+<?= (int) $kq['xp_nhan_duoc'] ?> XP</strong>
      </div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <button type="button" class="btn btn-outline" data-ask-ai="Tôi vừa làm bài thi đạt <?= number_format((float) $kq['thang_diem_10'], 1) ?>/10 (đúng <?= (int) $kq['so_cau_dung'] ?>/<?= (int) $kq['tong_cau'] ?>). Hãy gợi ý chiến lược ôn tập hiệu quả.">
        <i class="fa-solid fa-robot"></i> Nhờ AI phân tích kết quả
      </button>
      <a href="<?= e(url('pages/tu_hoc/index.php')) ?>" class="btn btn-primary">Thi lại / Bài khác</a>
    </div>
  </div>
</div>

<?php if (!(int) $kq['da_dat'] && $reviewLessons): ?>
<div class="alert alert-warning" style="margin-bottom:20px;">
  <i class="fa-solid fa-book-open"></i>
  <div>
    <strong>Gợi ý ôn tập trước khi thi lại:</strong> Tiến trình đã học của bạn vẫn được giữ nguyên. Hãy xem lại các bài trong chương:
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;">
      <?php foreach ($reviewLessons as $rl): ?>
        <a href="<?= e(url('pages/ly_thuyet/bai_hoc.php?id=' . (int) $rl['id'])) ?>" class="aq-badge badge-info"><?= e($rl['tieu_de']) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<div style="display:flex;flex-direction:column;gap:14px;">
  <?php foreach ($details as $idx => $d):
      $qid = (int) $d['cau_hoi_id'];
      $q = $questionsMap[$qid] ?? null;
      if (!$q) continue;
      $opts = $answersMap[$qid] ?? [];
      $userSel = $d['chon'] ?? [];
      $ok = !empty($d['ket_qua']);
  ?>
    <div class="aq-card" style="border-color:<?= $ok ? 'var(--accent-success)' : 'var(--accent-danger)' ?>;">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
        <strong>Câu <?= $idx + 1 ?>: <?= e($q['noi_dung']) ?></strong>
        <span class="aq-badge <?= $ok ? 'badge-success' : 'badge-danger' ?>"><?= $ok ? 'Chính xác' : 'Sai' ?></span>
      </div>
      <?php if (!empty($q['doan_ma_nguon'])): ?>
        <pre style="margin-bottom:10px;"><?= e($q['doan_ma_nguon']) ?></pre>
      <?php endif; ?>
      <div style="display:flex;flex-direction:column;gap:6px;margin-bottom:10px;">
        <?php foreach ($opts as $opt):
            $oid = (int) $opt['id'];
            $isChosen = in_array($oid, $userSel, true);
            $isTrue = (int) $opt['la_dap_an_dung'] === 1;
            $bg = $isTrue ? 'rgba(35, 165, 90, 0.16)' : ($isChosen ? 'rgba(218, 55, 60, 0.16)' : 'var(--bg-elevated)');
        ?>
          <div style="padding:8px 12px;border-radius:8px;background:<?= $bg ?>;font-size:13.5px;display:flex;justify-content:space-between;">
            <span><?= e($opt['noi_dung']) ?></span>
            <span>
              <?= $isTrue ? '<strong style="color:var(--accent-success);">✓ Đáp án đúng</strong>' : ($isChosen ? '<strong style="color:var(--accent-danger);">✗ Bạn chọn</strong>' : '') ?>
            </span>
          </div>
        <?php endforeach; ?>
      </div>
      <div style="font-size:13px;color:var(--text-secondary);background:var(--bg-elevated);padding:10px 12px;border-radius:8px;">
        <strong>Giải thích:</strong> <?= e($q['giai_thich']) ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
