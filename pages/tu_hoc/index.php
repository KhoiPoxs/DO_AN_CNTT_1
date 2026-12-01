<?php
/**
 * Trang Tự học & Thi trắc nghiệm: Chọn chương, chủ đề, độ khó, số câu, thời gian, chế độ luyện tập / thi thử / cuối chương.
 */
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/../../api/quiz/_draft_helper.php';

$currentUser = require_login();
$pdo = get_db();
$uid = (int) $currentUser['id'];
aq_ensure_quiz_draft_table($pdo);

$draftsStmt = $pdo->prepare('SELECT * FROM bai_lam_nhap WHERE nguoi_dung_id = ? ORDER BY updated_at DESC LIMIT 10');
$draftsStmt->execute([$uid]);
$savedDrafts = $draftsStmt->fetchAll();
$draftByExamId = [];
foreach ($savedDrafts as $dr) {
    if (!empty($dr['de_thi_id'])) {
        $draftByExamId[(int) $dr['de_thi_id']] = $dr;
    }
}

$chapters = lay_trang_thai_chuong_nguoi_dung($pdo, $uid, is_admin($currentUser));
$topics = $pdo->query('SELECT DISTINCT chu_de FROM cau_hoi WHERE trang_thai_duyet = "da_duyet" ORDER BY chu_de ASC')->fetchAll(PDO::FETCH_COLUMN);
$questionPoolCounts = $pdo->query('
    SELECT chuong_id, chu_de, muc_do, COUNT(*) AS so_luong
    FROM cau_hoi
    WHERE trang_thai_duyet = "da_duyet"
    GROUP BY chuong_id, chu_de, muc_do
')->fetchAll();
$totalApprovedQuestions = 0;
foreach ($questionPoolCounts as $qpc) {
    $totalApprovedQuestions += (int) $qpc['so_luong'];
}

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

<?php if ($savedDrafts): ?>
<div class="aq-card" style="margin-bottom:20px;border-left:4px solid var(--accent-primary);">
  <h2 class="aq-card-title" style="margin-bottom:12px;">
    <i class="fa-solid fa-cloud-arrow-up" style="color:var(--accent-primary);"></i> Bài trắc nghiệm đang làm dở
  </h2>
  <div style="display:flex;flex-direction:column;gap:8px;">
    <?php foreach ($savedDrafts as $dr):
        $qList = json_decode((string) $dr['question_ids_json'], true) ?: [];
        $aList = json_decode((string) $dr['dap_an_chon_json'], true) ?: [];
        $expired = !empty($dr['het_han_luc']) && strtotime((string) $dr['het_han_luc']) < time();
    ?>
      <div id="quiz-draft-row-<?= (int) $dr['id'] ?>" style="padding:10px 12px;border-radius:var(--radius-md);background:var(--bg-elevated);border:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
        <div style="min-width:0;flex:1;">
          <div style="font-weight:700;font-size:14px;"><?= e($dr['tieu_de']) ?></div>
          <div style="font-size:12px;color:var(--text-muted);">
            Đã chọn <strong><?= count($aList) ?>/<?= count($qList) ?></strong> câu &bull;
            Cập nhật <?= e(thoi_gian_tuong_doi($dr['updated_at'])) ?>
            <?= $expired ? ' &bull; <span style="color:var(--accent-warning);">Đã hết giờ (vào để nộp/làm lại)</span>' : '' ?>
          </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <a href="<?= e(url('pages/tu_hoc/lam_bai.php?draft_id=' . (int) $dr['id'])) ?>" class="btn btn-sm btn-primary">
            <i class="fa-solid fa-play"></i> Tiếp tục làm
          </a>
          <button type="button" class="btn btn-sm btn-danger" onclick="deleteSavedDraft(<?= (int) $dr['id'] ?>)" title="Xóa bản nháp">
            <i class="fa-solid fa-trash-can"></i>
          </button>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<div class="grid-2" style="margin-bottom:20px;">
  <!-- Tạo bài làm ngẫu nhiên tùy chỉnh -->
  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:14px;"><i class="fa-solid fa-sliders" style="color:var(--accent-primary);"></i> Tùy chỉnh bài luyện tập / Thi ngẫu nhiên</h2>
    <form id="customQuizForm" action="<?= e(url('pages/tu_hoc/lam_bai.php')) ?>" method="GET">
      <div class="form-group">
        <label class="form-label">Chế độ làm bài</label>
        <select name="che_do" class="form-select">
          <option value="luyen_tap">Chế độ Luyện tập (Không giới hạn thời gian)</option>
          <option value="thi_thu">Chế độ Thi thử (Có thời gian)</option>
        </select>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Chọn chương</label>
          <select name="chuong_id" id="customChuongSelect" class="form-select">
            <option value="">Tất cả các chương</option>
            <?php foreach ($chapters as $ch): ?>
              <option value="<?= (int) $ch['id'] ?>"><?= e($ch['ma_chuong']) ?>: <?= e($ch['ten_chuong']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Chủ đề</label>
          <select name="chu_de" id="customChuDeSelect" class="form-select">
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
          <select name="muc_do" id="customMucDoSelect" class="form-select">
            <option value="">Hỗn hợp</option>
            <option value="de">Dễ</option>
            <option value="trung_binh">Trung bình</option>
            <option value="kho">Khó</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Số lượng câu (tự nhập)</label>
          <input type="number" name="so_cau" id="customSoCauInput" class="form-control" value="<?= min(10, max(1, $totalApprovedQuestions)) ?>" min="1" max="<?= max(100, $totalApprovedQuestions) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Thời gian (phút)</label>
          <input type="number" name="thoi_gian" class="form-control" value="15" min="5" max="90">
        </div>
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin:-4px 0 12px;">
        <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
          <span style="font-size:12px;color:var(--text-muted);">Chọn nhanh:</span>
          <button type="button" class="btn btn-sm btn-outline" onclick="setCustomQuestionCount(5)">5 câu</button>
          <button type="button" class="btn btn-sm btn-outline" onclick="setCustomQuestionCount(10)">10 câu</button>
          <button type="button" class="btn btn-sm btn-outline" onclick="setCustomQuestionCount(15)">15 câu</button>
          <button type="button" class="btn btn-sm btn-outline" onclick="setCustomQuestionCount(20)">20 câu</button>
          <button type="button" class="btn btn-sm btn-outline" onclick="setCustomQuestionCount('max')">Tối đa</button>
        </div>
        <span class="aq-badge badge-info" id="customAvailableBadge">Khả dụng: <?= (int) $totalApprovedQuestions ?> câu</span>
      </div>
      <div id="customCountHint" style="display:none;font-size:12.5px;margin-bottom:12px;padding:8px 10px;border-radius:var(--radius-sm);background:rgba(240, 178, 50, 0.14);color:var(--accent-warning);border:1px solid rgba(240, 178, 50, 0.35);"></div>
      <button type="submit" class="btn btn-success" style="width:100%;">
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
          <?php elseif (isset($draftByExamId[(int) $ex['id']])): ?>
            <a href="<?= e(url('pages/tu_hoc/lam_bai.php?de_thi_id=' . (int) $ex['id'])) ?>" class="btn btn-sm btn-primary">Tiếp tục làm</a>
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

<script>
const questionPoolCounts = <?= json_encode($questionPoolCounts, JSON_UNESCAPED_UNICODE) ?>;

/** Tính tổng số câu hỏi đã duyệt khớp với bộ lọc Chương, Chủ đề và Mức độ đang chọn. */
function getMatchingQuestionCount() {
  const chVal = document.getElementById('customChuongSelect')?.value || '';
  const cdVal = document.getElementById('customChuDeSelect')?.value || '';
  const mdVal = document.getElementById('customMucDoSelect')?.value || '';
  let total = 0;
  for (const row of questionPoolCounts) {
    if (chVal && String(row.chuong_id) !== String(chVal)) continue;
    if (cdVal && String(row.chu_de) !== String(cdVal)) continue;
    if (mdVal && String(row.muc_do) !== String(mdVal)) continue;
    total += Number(row.so_luong || 0);
  }
  return total;
}

/** Cập nhật nhãn số câu khả dụng và cảnh báo nếu số câu tự nhập vượt quá số câu hiện có. */
function updateCustomQuizAvailability() {
  const avail = getMatchingQuestionCount();
  const badge = document.getElementById('customAvailableBadge');
  const inp = document.getElementById('customSoCauInput');
  const hint = document.getElementById('customCountHint');
  if (!inp || !badge || !hint) return;

  badge.textContent = 'Khả dụng: ' + avail + ' câu';
  badge.className = 'aq-badge ' + (avail > 0 ? 'badge-info' : 'badge-danger');

  const reqVal = Number(inp.value || 0);
  if (avail === 0) {
    hint.style.display = 'block';
    hint.textContent = 'Chưa có câu hỏi nào phù hợp với bộ lọc đang chọn. Hãy đổi sang "Tất cả các chương" hoặc mở rộng điều kiện lọc.';
  } else if (reqVal > avail) {
    hint.style.display = 'block';
    hint.textContent = 'Bộ lọc hiện tại chỉ có tối đa ' + avail + ' câu hỏi (bạn đang chọn ' + reqVal + ' câu). Khi vào thi hệ thống sẽ lấy tối đa ' + avail + ' câu.';
  } else {
    hint.style.display = 'none';
    hint.textContent = '';
  }
}

/** Gán nhanh số lượng câu hỏi vào ô tự nhập theo nút chọn nhanh hoặc mức tối đa khả dụng. */
function setCustomQuestionCount(val) {
  const inp = document.getElementById('customSoCauInput');
  if (!inp) return;
  const avail = getMatchingQuestionCount();
  if (val === 'max') {
    inp.value = Math.max(1, avail || 10);
  } else {
    inp.value = Number(val);
  }
  updateCustomQuizAvailability();
}

/** Xóa một bản nháp bài làm trắc nghiệm đang dở khỏi cơ sở dữ liệu. */
async function deleteSavedDraft(draftId) {
  if (!(await AlgoQuest.confirm('Xóa bản nháp bài làm này?', { title: 'Xóa bản nháp', okText: 'Xóa', danger: true }))) return;
  const res = await AlgoQuest.postJson('api/quiz/save_draft.php', { action: 'delete', draft_id: draftId });
  if (res.ok) {
    location.reload();
  } else {
    await AlgoQuest.alert(res.message || 'Không thể xóa bản nháp.');
  }
}

document.getElementById('customChuongSelect')?.addEventListener('change', updateCustomQuizAvailability);
document.getElementById('customChuDeSelect')?.addEventListener('change', updateCustomQuizAvailability);
document.getElementById('customMucDoSelect')?.addEventListener('change', updateCustomQuizAvailability);
document.getElementById('customSoCauInput')?.addEventListener('input', updateCustomQuizAvailability);

document.getElementById('customQuizForm')?.addEventListener('submit', async (e) => {
  const avail = getMatchingQuestionCount();
  const inp = document.getElementById('customSoCauInput');
  const reqVal = Number(inp?.value || 0);
  if (avail <= 0) {
    e.preventDefault();
    await AlgoQuest.alert('Không có câu hỏi nào phù hợp với bộ lọc hiện tại. Vui lòng chọn lại chương, chủ đề hoặc mức độ.', { title: 'Không đủ câu hỏi' });
    return;
  }
  if (!Number.isFinite(reqVal) || reqVal < 1) {
    e.preventDefault();
    await AlgoQuest.alert('Vui lòng nhập số lượng câu hỏi hợp lệ (ít nhất 1 câu).', { title: 'Số câu không hợp lệ' });
  }
});

updateCustomQuizAvailability();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
