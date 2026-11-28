<?php
/**
 * Màn hình làm bài trắc nghiệm (tự ẩn AI Bubble, có đồng hồ đếm ngược & tự động nộp).
 */
require_once __DIR__ . '/../../core/permission.php';

$currentUser = require_login();
$pdo = get_db();
$uid = (int) $currentUser['id'];

$deThiId = (int) ($_GET['de_thi_id'] ?? 0);
$cheDo = $_GET['che_do'] ?? 'luyen_tap';
if (!in_array($cheDo, ['luyen_tap', 'thi_thu', 'cuoi_chuong', 'tu_tao'], true)) {
    $cheDo = 'luyen_tap';
}

$examTitle = 'Bài luyện tập ngẫu nhiên';
$chuongId = !empty($_GET['chuong_id']) ? (int) $_GET['chuong_id'] : null;
$timeMinutes = max(5, min(90, (int) ($_GET['thoi_gian'] ?? 15)));
$questions = [];

if ($deThiId > 0) {
    $exStmt = $pdo->prepare('SELECT * FROM de_thi WHERE id = ? AND is_active = 1 AND trang_thai_duyet = "da_duyet" LIMIT 1');
    $exStmt->execute([$deThiId]);
    $exam = $exStmt->fetch();
    if (!$exam) {
        set_flash('error', 'Đề thi không tồn tại hoặc chưa được duyệt.');
        redirect('pages/tu_hoc/index.php');
    }
    if ($exam['loai_de'] === 'cuoi_chuong' && !empty($exam['chuong_id'])) {
        $chapters = lay_trang_thai_chuong_nguoi_dung($pdo, $uid, is_admin($currentUser));
        $canOpen = false;
        foreach ($chapters as $ch) {
            if ((int) $ch['id'] === (int) $exam['chuong_id'] && $ch['da_mo_khoa']) {
                $canOpen = true;
                break;
            }
        }
        if (!$canOpen) {
            set_flash('warning', 'Bạn cần mở khóa chương trước để làm bài thi cuối chương này.');
            redirect('pages/tu_hoc/index.php');
        }
        $cheDo = 'cuoi_chuong';
    } else {
        $cheDo = $exam['loai_de'] === 'nguoi_dung_tao' ? 'tu_tao' : 'thi_thu';
    }
    $examTitle = $exam['ten_de_thi'];
    $chuongId = $exam['chuong_id'] ? (int) $exam['chuong_id'] : null;
    $timeMinutes = (int) $exam['thoi_gian_phut'];

    $qStmt = $pdo->prepare('
        SELECT ch.* FROM cau_hoi ch
        INNER JOIN de_thi_cau_hoi dtch ON dtch.cau_hoi_id = ch.id
        WHERE dtch.de_thi_id = ?
        ORDER BY dtch.thu_tu ASC
    ');
    $qStmt->execute([$deThiId]);
    $questions = $qStmt->fetchAll();
} else {
    $soCau = max(3, min(30, (int) ($_GET['so_cau'] ?? 10)));
    $where = ['trang_thai_duyet = "da_duyet"'];
    $params = [];
    if ($chuongId) {
        $where[] = 'chuong_id = ?';
        $params[] = $chuongId;
    }
    if (!empty($_GET['chu_de'])) {
        $where[] = 'chu_de = ?';
        $params[] = trim((string) $_GET['chu_de']);
    }
    if (!empty($_GET['muc_do']) && in_array($_GET['muc_do'], ['de', 'trung_binh', 'kho'], true)) {
        $where[] = 'muc_do = ?';
        $params[] = $_GET['muc_do'];
    }
    $sql = 'SELECT * FROM cau_hoi WHERE ' . implode(' AND ', $where) . ' ORDER BY RAND() LIMIT ' . $soCau;
    $qStmt = $pdo->prepare($sql);
    $qStmt->execute($params);
    $questions = $qStmt->fetchAll();
}

if (!$questions) {
    set_flash('warning', 'Không tìm thấy đủ câu hỏi phù hợp bộ lọc bạn chọn.');
    redirect('pages/tu_hoc/index.php');
}

// Lấy đáp án cho từng câu hỏi (xáo trộn nhẹ hoặc giữ thứ tự, không gửi cờ la_dap_an_dung ra client!)
$qIds = array_column($questions, 'id');
$inMarks = implode(',', array_fill(0, count($qIds), '?'));
$ansStmt = $pdo->prepare("SELECT id, cau_hoi_id, noi_dung FROM dap_an WHERE cau_hoi_id IN ($inMarks) ORDER BY thu_tu ASC");
$ansStmt->execute($qIds);
$ansMap = [];
foreach ($ansStmt->fetchAll() as $a) {
    $ansMap[(int) $a['cau_hoi_id']][] = $a;
}

// Lưu phiên thi vào Session để xác thực thời gian & đề thi phía server chống gian lận
$attemptToken = bin2hex(random_bytes(16));
$unlimited = ($cheDo === 'luyen_tap');
$_SESSION['quiz_attempts'][$attemptToken] = [
    'user_id' => $uid,
    'de_thi_id' => $deThiId ?: null,
    'chuong_id' => $chuongId,
    'che_do' => $cheDo,
    'question_ids' => $qIds,
    'started_at' => time(),
    'deadline' => $unlimited ? null : (time() + $timeMinutes * 60),
    'submitted' => false,
];

$pageTitle = $examTitle . ' – AlgoQuest';
$activeNav = 'tu_hoc';
$hideRightRail = true;
$hideAiBubble = true; // Quy tắc bắt buộc: Ẩn AI khi đang làm bài thi!
include __DIR__ . '/../../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:18px;position:sticky;top:72px;z-index:20;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
  <div>
    <span class="aq-badge badge-info"><?= e(strtoupper($cheDo)) ?></span>
    <h1 style="margin:4px 0 0;font-size:19px;font-weight:800;"><?= e($examTitle) ?></h1>
  </div>
  <div style="display:flex;align-items:center;gap:14px;">
    <?php if (!$unlimited): ?>
      <div class="stat-pill" style="border-color:var(--accent-warning);color:var(--accent-warning);font-size:15px;">
        <i class="fa-regular fa-clock"></i>
        <span id="quizTimerDisplay">--:--</span>
      </div>
    <?php else: ?>
      <span class="aq-badge badge-success">Luyện tập tự do (Không giới hạn giờ)</span>
    <?php endif; ?>
    <button type="button" class="btn btn-primary" onclick="submitQuizNow(false)">
      <i class="fa-solid fa-paper-plane"></i> Nộp bài
    </button>
  </div>
</div>

<form id="quizForm" action="<?= e(url('api/quiz/submit.php')) ?>" method="POST">
  <?= csrf_field() ?>
  <input type="hidden" name="attempt_token" value="<?= e($attemptToken) ?>">

  <div style="display:flex;flex-direction:column;gap:16px;">
    <?php foreach ($questions as $idx => $q):
        $qid = (int) $q['id'];
        $isMulti = ($q['loai_cau_hoi'] === 'nhieu_dap_an');
        $options = $ansMap[$qid] ?? [];
    ?>
      <div class="aq-card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;gap:8px;">
          <span class="aq-badge badge-info">Câu <?= $idx + 1 ?> / <?= count($questions) ?></span>
          <div style="display:flex;gap:6px;">
            <span class="aq-badge"><?= e($q['chu_de']) ?></span>
            <span class="aq-badge <?= $q['muc_do'] === 'kho' ? 'badge-danger' : ($q['muc_do'] === 'trung_binh' ? 'badge-warning' : 'badge-success') ?>"><?= e($q['muc_do']) ?></span>
          </div>
        </div>
        <div style="font-size:15.5px;font-weight:600;margin-bottom:10px;"><?= e($q['noi_dung']) ?></div>
        <?php if ($isMulti): ?>
          <div style="font-size:12px;color:var(--accent-warning);margin-bottom:8px;"><i class="fa-solid fa-check-double"></i> Câu hỏi nhiều đáp án — chọn tất cả phương án đúng</div>
        <?php endif; ?>
        <?php if (!empty($q['doan_ma_nguon'])): ?>
          <pre style="margin-bottom:12px;"><?= e($q['doan_ma_nguon']) ?></pre>
        <?php endif; ?>

        <div style="display:flex;flex-direction:column;gap:8px;">
          <?php foreach ($options as $opt): ?>
            <label style="display:flex;align-items:center;gap:10px;padding:11px 14px;border-radius:10px;background:var(--bg-elevated);border:1px solid var(--border-color);cursor:pointer;">
              <input type="<?= $isMulti ? 'checkbox' : 'radio' ?>" name="answers[<?= $qid ?>]<?= $isMulti ? '[]' : '' ?>" value="<?= (int) $opt['id'] ?>">
              <span><?= e($opt['noi_dung']) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div style="margin-top:20px;text-align:right;">
    <button type="button" class="btn btn-primary" style="padding:12px 26px;" onclick="submitQuizNow(false)">
      <i class="fa-solid fa-check-to-slot"></i> Hoàn tất &amp; Nộp bài
    </button>
  </div>
</form>

<script>
let isSubmitting = false;
function submitQuizNow(autoSubmit) {
  if (isSubmitting) return;
  if (!autoSubmit && !confirm('Bạn chắc chắn muốn nộp bài ngay?')) return;
  isSubmitting = true;
  document.getElementById('quizForm').submit();
}

<?php if (!$unlimited): ?>
(function () {
  let remain = <?= (int) ($timeMinutes * 60) ?>;
  const el = document.getElementById('quizTimerDisplay');
  function tick() {
    const m = String(Math.floor(remain / 60)).padStart(2, '0');
    const s = String(remain % 60).padStart(2, '0');
    el.textContent = m + ':' + s;
    if (remain <= 0) {
      submitQuizNow(true);
      return;
    }
    remain--;
  }
  tick();
  setInterval(tick, 1000);
})();
<?php endif; ?>
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
