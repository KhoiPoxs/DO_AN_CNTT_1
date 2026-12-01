<?php
/**
 * Màn hình làm bài trắc nghiệm (tự ẩn AI Bubble, lưu tự động các lựa chọn đa thiết bị, có đồng hồ đếm ngược & tự động nộp).
 */
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/../../api/quiz/_draft_helper.php';

$currentUser = require_login();
$pdo = get_db();
$uid = (int) $currentUser['id'];
aq_ensure_quiz_draft_table($pdo);

$draftIdParam = (int) ($_GET['draft_id'] ?? 0);
$deThiId = (int) ($_GET['de_thi_id'] ?? 0);
$cheDo = $_GET['che_do'] ?? 'luyen_tap';
if (!in_array($cheDo, ['luyen_tap', 'thi_thu', 'cuoi_chuong', 'tu_tao'], true)) {
    $cheDo = 'luyen_tap';
}

$examTitle = 'Bài luyện tập ngẫu nhiên';
$chuongId = !empty($_GET['chuong_id']) ? (int) $_GET['chuong_id'] : null;
$chuDe = trim((string) ($_GET['chu_de'] ?? ''));
$mucDo = trim((string) ($_GET['muc_do'] ?? ''));
$soCau = max(1, min(100, (int) ($_GET['so_cau'] ?? 10)));
$timeMinutes = max(5, min(90, (int) ($_GET['thoi_gian'] ?? 15)));
$questions = [];
$existingDraft = null;
$savedAnswers = [];

// 1. Nếu mở trực tiếp từ một bản nháp đã lưu trên thiết bị khác
if ($draftIdParam > 0) {
    $dStmt = $pdo->prepare('SELECT * FROM bai_lam_nhap WHERE id = ? AND nguoi_dung_id = ? LIMIT 1');
    $dStmt->execute([$draftIdParam, $uid]);
    $existingDraft = $dStmt->fetch();
    if (!$existingDraft) {
        set_flash('warning', 'Bản nháp bài làm không tồn tại hoặc đã được nộp.');
        redirect('pages/tu_hoc/index.php');
    }
    $deThiId = (int) ($existingDraft['de_thi_id'] ?? 0);
    $chuongId = !empty($existingDraft['chuong_id']) ? (int) $existingDraft['chuong_id'] : null;
    $cheDo = (string) $existingDraft['che_do_thi'];
    $examTitle = (string) $existingDraft['tieu_de'];
    $timeMinutes = max(1, (int) $existingDraft['thoi_gian_phut']);
    $draftKey = (string) $existingDraft['khoa_bai_lam'];
} else {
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
    }
    $draftKey = aq_tao_khoa_bai_lam($deThiId, $cheDo, $chuongId, $chuDe, $mucDo, $soCau, $timeMinutes);
    $dStmt = $pdo->prepare('SELECT * FROM bai_lam_nhap WHERE nguoi_dung_id = ? AND khoa_bai_lam = ? LIMIT 1');
    $dStmt->execute([$uid, $draftKey]);
    $existingDraft = $dStmt->fetch() ?: null;
}

// 2. Khôi phục danh sách câu hỏi đúng thứ tự từ bản nháp (nếu có) hoặc nạp mới từ CSDL
if ($existingDraft) {
    $draftQIds = array_values(array_filter(array_map('intval', json_decode((string) $existingDraft['question_ids_json'], true) ?: [])));
    if ($draftQIds && ($draftIdParam > 0 || $deThiId > 0 || count($draftQIds) === $soCau)) {
        $inMarks = implode(',', array_fill(0, count($draftQIds), '?'));
        $qStmt = $pdo->prepare("SELECT * FROM cau_hoi WHERE id IN ($inMarks)");
        $qStmt->execute($draftQIds);
        $qMap = [];
        foreach ($qStmt->fetchAll() as $row) {
            $qMap[(int) $row['id']] = $row;
        }
        foreach ($draftQIds as $qid) {
            if (isset($qMap[$qid])) {
                $questions[] = $qMap[$qid];
            }
        }
    }
    if ($questions) {
        $decodedAns = json_decode((string) $existingDraft['dap_an_chon_json'], true);
        if (is_array($decodedAns)) {
            foreach ($decodedAns as $qk => $vals) {
                $savedAnswers[(int) $qk] = array_map('intval', (array) $vals);
            }
        }
    }
}

if (!$questions) {
    if ($deThiId > 0) {
        $qStmt = $pdo->prepare('
            SELECT ch.* FROM cau_hoi ch
            INNER JOIN de_thi_cau_hoi dtch ON dtch.cau_hoi_id = ch.id
            WHERE dtch.de_thi_id = ?
            ORDER BY dtch.thu_tu ASC
        ');
        $qStmt->execute([$deThiId]);
        $questions = $qStmt->fetchAll();
    } else {
        $where = ['trang_thai_duyet = "da_duyet"'];
        $params = [];
        if ($chuongId) {
            $where[] = 'chuong_id = ?';
            $params[] = $chuongId;
        }
        if ($chuDe !== '') {
            $where[] = 'chu_de = ?';
            $params[] = $chuDe;
        }
        if ($mucDo !== '' && in_array($mucDo, ['de', 'trung_binh', 'kho'], true)) {
            $where[] = 'muc_do = ?';
            $params[] = $mucDo;
        }
        $sql = 'SELECT * FROM cau_hoi WHERE ' . implode(' AND ', $where) . ' ORDER BY RAND() LIMIT ' . $soCau;
        $qStmt = $pdo->prepare($sql);
        $qStmt->execute($params);
        $questions = $qStmt->fetchAll();
    }
    $existingDraft = null;
    $savedAnswers = [];
}

if (!$questions) {
    set_flash('warning', 'Không tìm thấy đủ câu hỏi phù hợp bộ lọc bạn chọn.');
    redirect('pages/tu_hoc/index.php');
}

// Lấy đáp án cho từng câu hỏi (không gửi cờ la_dap_an_dung ra client!)
$qIds = array_map('intval', array_column($questions, 'id'));
$inMarks = implode(',', array_fill(0, count($qIds), '?'));
$ansStmt = $pdo->prepare("SELECT id, cau_hoi_id, noi_dung FROM dap_an WHERE cau_hoi_id IN ($inMarks) ORDER BY thu_tu ASC");
$ansStmt->execute($qIds);
$ansMap = [];
foreach ($ansStmt->fetchAll() as $a) {
    $ansMap[(int) $a['cau_hoi_id']][] = $a;
}

// Đồng bộ thời gian làm bài & tạo bản nháp ban đầu nếu chưa có
$unlimited = ($cheDo === 'luyen_tap');
$startedAt = $existingDraft && !empty($existingDraft['bat_dau_luc']) ? (int) strtotime((string) $existingDraft['bat_dau_luc']) : time();
$deadline = $unlimited
    ? null
    : ($existingDraft && !empty($existingDraft['het_han_luc']) ? (int) strtotime((string) $existingDraft['het_han_luc']) : ($startedAt + $timeMinutes * 60));
$remainSeconds = $deadline !== null ? max(0, $deadline - time()) : null;

if (!$existingDraft) {
    aq_luu_nhap_bai_lam($pdo, $uid, $draftKey, $deThiId ?: null, $chuongId, $cheDo, $examTitle, $qIds, [], $timeMinutes, $startedAt, $deadline);
}

// Lưu phiên thi vào Session để xác thực thời gian & đề thi phía server chống gian lận
$attemptToken = bin2hex(random_bytes(16));
$_SESSION['quiz_attempts'][$attemptToken] = [
    'user_id' => $uid,
    'draft_key' => $draftKey,
    'de_thi_id' => $deThiId ?: null,
    'chuong_id' => $chuongId,
    'che_do' => $cheDo,
    'title' => $examTitle,
    'time_minutes' => $timeMinutes,
    'question_ids' => $qIds,
    'started_at' => $startedAt,
    'deadline' => $deadline,
    'submitted' => false,
];

$pageTitle = $examTitle . ' – AlgoQuest';
$activeNav = 'tu_hoc';
$hideRightRail = true;
$hideAiBubble = true; // Quy tắc bắt buộc: Ẩn AI khi đang làm bài thi!
include __DIR__ . '/../../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:18px;position:sticky;top:64px;z-index:20;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
  <div>
    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
      <span class="aq-badge badge-info"><?= e(strtoupper($cheDo)) ?></span>
      <span class="aq-badge <?= $savedAnswers ? 'badge-success' : '' ?>" id="draftSaveStatus">
        <i class="fa-solid fa-cloud-arrow-up"></i>
        <?= $savedAnswers ? 'Đã khôi phục ' . count($savedAnswers) . '/' . count($questions) . ' câu đã chọn' : 'Tự động lưu đa thiết bị' ?>
      </span>
    </div>
    <h1 style="margin:6px 0 0;font-size:19px;font-weight:800;"><?= e($examTitle) ?></h1>
  </div>
  <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
    <?php if (!$unlimited): ?>
      <div class="stat-pill" style="color:var(--accent-warning);font-size:15px;">
        <i class="fa-regular fa-clock"></i>
        <span id="quizTimerDisplay">--:--</span>
      </div>
    <?php else: ?>
      <span class="aq-badge badge-success">Luyện tập tự do (Không giới hạn giờ)</span>
    <?php endif; ?>
    <button type="button" class="btn btn-danger btn-sm" onclick="resetQuizDraft()" title="Xóa các lựa chọn đang lưu và làm lại đề mới">
      <i class="fa-solid fa-rotate-left"></i> Làm lại
    </button>
    <button type="button" class="btn btn-success" onclick="submitQuizNow(false)">
      <i class="fa-solid fa-paper-plane"></i> Nộp bài
    </button>
  </div>
</div>

<form id="quizForm" action="<?= e(url('api/quiz/submit.php')) ?>" method="POST">
  <?= csrf_field() ?>
  <input type="hidden" name="attempt_token" value="<?= e($attemptToken) ?>">

  <?php if ($deThiId === 0 && $draftIdParam === 0 && count($questions) < $soCau): ?>
    <div class="alert alert-warning" style="margin-bottom:16px;">
      <i class="fa-solid fa-circle-info" style="margin-top:3px;"></i>
      <div>Bộ lọc hiện tại chỉ có <strong><?= count($questions) ?></strong> câu hỏi hợp lệ trong ngân hàng (bạn yêu cầu <?= (int) $soCau ?> câu), nên hệ thống đã nạp toàn bộ <?= count($questions) ?> câu khả dụng.</div>
    </div>
  <?php endif; ?>

  <div class="quiz-layout-split">
    <div>
      <div style="display:flex;flex-direction:column;gap:16px;">
        <?php foreach ($questions as $idx => $q):
            $qid = (int) $q['id'];
            $isMulti = ($q['loai_cau_hoi'] === 'nhieu_dap_an');
            $options = $ansMap[$qid] ?? [];
            $qSaved = $savedAnswers[$qid] ?? [];
        ?>
          <div class="aq-card quiz-question-card" id="quiz-q-<?= $idx + 1 ?>" data-qid="<?= $qid ?>">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;gap:8px;flex-wrap:wrap;">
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
              <?php foreach ($options as $opt):
                  $oid = (int) $opt['id'];
                  $checked = in_array($oid, $qSaved, true);
              ?>
                <label class="quiz-option-label">
                  <input type="<?= $isMulti ? 'checkbox' : 'radio' ?>" name="answers[<?= $qid ?>]<?= $isMulti ? '[]' : '' ?>" value="<?= $oid ?>" <?= $checked ? 'checked' : '' ?>>
                  <span><?= e($opt['noi_dung']) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div style="margin-top:20px;text-align:right;">
        <button type="button" class="btn btn-success" style="padding:12px 26px;" onclick="submitQuizNow(false)">
          <i class="fa-solid fa-check-to-slot"></i> Hoàn tất &amp; Nộp bài
        </button>
      </div>
    </div>

    <!-- Ô box vuông điều hướng câu hỏi & thời gian làm bài còn lại -->
    <aside class="quiz-nav-aside">
      <div class="aq-card quiz-nav-box">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:12px;">
          <strong style="font-size:14px;"><i class="fa-solid fa-table-cells" style="color:var(--accent-primary);"></i> Danh sách câu hỏi</strong>
          <span class="aq-badge badge-success" id="quizNavAnsweredCount"><?= count($savedAnswers) ?>/<?= count($questions) ?></span>
        </div>
        <div class="quiz-nav-grid" id="quizNavGrid">
          <?php foreach ($questions as $idx => $q):
              $qid = (int) $q['id'];
              $isAnswered = !empty($savedAnswers[$qid]);
          ?>
            <button type="button"
                    class="quiz-nav-cell <?= $isAnswered ? 'answered' : '' ?>"
                    data-qid="<?= $qid ?>"
                    data-qnum="<?= $idx + 1 ?>"
                    onclick="jumpToQuizQuestion(<?= $idx + 1 ?>)"
                    title="Đi tới câu <?= $idx + 1 ?>">
              <?= $idx + 1 ?>
            </button>
          <?php endforeach; ?>
        </div>
        <div class="quiz-nav-legend">
          <span><span class="quiz-legend-dot"></span>Chưa chọn</span>
          <span><span class="quiz-legend-dot answered"></span>Đã chọn</span>
        </div>
      </div>

      <div class="aq-card quiz-nav-timer-box">
        <div class="quiz-timer-label"><i class="fa-regular fa-clock"></i> Thời gian làm bài còn lại</div>
        <div id="quizSideTimerDisplay" class="quiz-timer-value <?= $unlimited ? 'unlimited' : '' ?>">
          <?= $unlimited ? 'Không giới hạn' : '--:--' ?>
        </div>
      </div>
    </aside>
  </div>
</form>

<script>
let isSubmitting = false;
const attemptToken = <?= json_encode($attemptToken) ?>;
const draftKey = <?= json_encode($draftKey) ?>;
const totalQuestions = <?= count($questions) ?>;
let draftDirty = false;
let draftTimer = null;

/** Gom toàn bộ đáp án người dùng đang chọn trên form thành đối tượng { cau_hoi_id: [dap_an_id, ...] }. */
function collectQuizAnswers() {
  const form = document.getElementById('quizForm');
  const fd = new FormData(form);
  const answers = {};
  for (const [k, v] of fd.entries()) {
    const m = k.match(/^answers\[(\d+)\](\[\])?$/);
    if (m) {
      const qid = m[1];
      if (!answers[qid]) answers[qid] = [];
      answers[qid].push(Number(v));
    }
  }
  return answers;
}

/** Gửi và lưu ngay bản nháp lựa chọn hiện tại lên máy chủ để đồng bộ khi đổi thiết bị. */
async function saveQuizDraft(useKeepalive) {
  if (isSubmitting) return;
  draftDirty = false;
  const statusEl = document.getElementById('draftSaveStatus');
  if (statusEl && !useKeepalive) {
    statusEl.className = 'aq-badge badge-warning';
    statusEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang lưu...';
  }
  try {
    const res = await fetch(AlgoQuest.url('api/quiz/save_draft.php'), {
      method: 'POST',
      keepalive: !!useKeepalive,
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': window.AQ_CSRF_TOKEN || '',
      },
      body: JSON.stringify({
        csrf_token: window.AQ_CSRF_TOKEN || '',
        action: 'save',
        attempt_token: attemptToken,
        answers: collectQuizAnswers(),
      }),
    });
    if (!useKeepalive) {
      const data = await res.json();
      if (data.ok && statusEl) {
        statusEl.className = 'aq-badge badge-success';
        statusEl.innerHTML = '<i class="fa-solid fa-cloud-arrow-up"></i> Đã lưu ' + data.answered_count + '/' + totalQuestions + ' câu (' + data.saved_at + ')';
      }
    }
  } catch (e) {
    if (statusEl && !useKeepalive) {
      statusEl.className = 'aq-badge badge-danger';
      statusEl.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> Lỗi đồng bộ';
    }
  }
}

/** Cập nhật trạng thái tô đậm các ô vuông câu hỏi theo đáp án người dùng đang chọn. */
function syncQuizNavCells() {
  const answers = collectQuizAnswers();
  const cells = document.querySelectorAll('#quizNavGrid .quiz-nav-cell');
  let answeredTotal = 0;
  cells.forEach((cell) => {
    const qid = cell.getAttribute('data-qid');
    const isAnswered = !!(qid && answers[qid] && answers[qid].length > 0);
    cell.classList.toggle('answered', isAnswered);
    if (isAnswered) answeredTotal++;
  });
  const countBadge = document.getElementById('quizNavAnsweredCount');
  if (countBadge) {
    countBadge.textContent = answeredTotal + '/' + totalQuestions;
  }
}

/** Cuộn nhanh tới thẻ câu hỏi tương ứng và tô màu viền nổi bật câu hỏi đó khi người dùng bấm vào ô vuông. */
function jumpToQuizQuestion(qNum) {
  const targetId = 'quiz-q-' + qNum;
  const card = document.getElementById(targetId);
  document.querySelectorAll('#quizNavGrid .quiz-nav-cell').forEach((c) => {
    c.classList.toggle('active', Number(c.getAttribute('data-qnum')) === Number(qNum));
  });
  document.querySelectorAll('.quiz-question-card.quiz-card-focus').forEach((el) => {
    el.classList.remove('quiz-card-focus');
  });
  if (card) {
    void card.offsetWidth;
    card.classList.add('quiz-card-focus');
    card.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
}

document.getElementById('quizForm')?.addEventListener('change', () => {
  syncQuizNavCells();
  draftDirty = true;
  clearTimeout(draftTimer);
  draftTimer = setTimeout(() => saveQuizDraft(false), 220);
});

syncQuizNavCells();

window.addEventListener('pagehide', () => {
  if (draftDirty && !isSubmitting) {
    saveQuizDraft(true);
  }
});

/** Xóa bản nháp đang lưu và tải lại bài thi mới từ đầu theo cấu hình hiện tại. */
async function resetQuizDraft() {
  if (!(await AlgoQuest.confirm('Xóa toàn bộ lựa chọn đã lưu và bắt đầu lại bài này từ đầu?', { title: 'Làm lại bài thi', okText: 'Làm lại', danger: true }))) return;
  await AlgoQuest.postJson('api/quiz/save_draft.php', { action: 'delete', draft_key: draftKey });
  <?php if ($deThiId > 0): ?>
    location.href = AlgoQuest.url('pages/tu_hoc/lam_bai.php?de_thi_id=<?= (int) $deThiId ?>');
  <?php else: ?>
    location.href = AlgoQuest.url('pages/tu_hoc/lam_bai.php?che_do=<?= urlencode($cheDo) ?>&chuong_id=<?= (int) ($chuongId ?? 0) ?>&chu_de=<?= urlencode($chuDe) ?>&muc_do=<?= urlencode($mucDo) ?>&so_cau=<?= (int) $soCau ?>&thoi_gian=<?= (int) $timeMinutes ?>');
  <?php endif; ?>
}

/** Xác nhận và gửi biểu mẫu nộp bài kiểm tra trắc nghiệm (thủ công hoặc tự động khi hết giờ). */
async function submitQuizNow(autoSubmit) {
  if (isSubmitting) return;
  if (!autoSubmit && !(await AlgoQuest.confirm('Bạn chắc chắn muốn nộp bài ngay?', { title: 'Nộp bài kiểm tra', okText: 'Nộp bài' }))) return;
  isSubmitting = true;
  document.getElementById('quizForm').submit();
}

<?php if (!$unlimited): ?>
(function () {
  let remain = <?= (int) $remainSeconds ?>;
  const el = document.getElementById('quizTimerDisplay');
  const sideEl = document.getElementById('quizSideTimerDisplay');
  /** Cập nhật đồng hồ đếm ngược mỗi giây ở thanh trên và ô bên phải, tự động nộp bài khi hết giờ. */
  function tick() {
    const m = String(Math.floor(remain / 60)).padStart(2, '0');
    const s = String(remain % 60).padStart(2, '0');
    const timeText = m + ':' + s;
    if (el) el.textContent = timeText;
    if (sideEl) {
      sideEl.textContent = timeText;
      sideEl.classList.toggle('urgent', remain <= 60);
    }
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
