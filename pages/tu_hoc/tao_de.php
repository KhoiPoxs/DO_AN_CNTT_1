<?php
/**
 * Trang Tự tạo đề thi:
 * 1. Tạo thủ công bằng cách chọn câu hỏi từ ngân hàng.
 * 2. Nhờ Google Gemini AI sinh đề (lưu ở trạng thái chờ Admin phê duyệt).
 */
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/../../core/ai_client.php';

$currentUser = require_login();
$pdo = get_db();
$uid = (int) $currentUser['id'];

$chapters = $pdo->query('SELECT id, ma_chuong, ten_chuong FROM chuong_hoc WHERE is_active = 1 ORDER BY thu_tu ASC')->fetchAll();
$questions = $pdo->query('
    SELECT ch.id, ch.chuong_id, ch.chu_de, ch.muc_do, ch.noi_dung, c.ma_chuong
    FROM cau_hoi ch INNER JOIN chuong_hoc c ON c.id = ch.chuong_id
    WHERE ch.trang_thai_duyet = "da_duyet"
    ORDER BY ch.chuong_id ASC, ch.id ASC
')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['mode'] ?? '') === 'manual') {
    require_csrf();
    $tenDe = trim((string) ($_POST['ten_de_thi'] ?? ''));
    $chuongId = !empty($_POST['chuong_id']) ? (int) $_POST['chuong_id'] : null;
    $mucDo = $_POST['muc_do'] ?? 'hon_hop';
    $thoiGian = max(5, min(120, (int) ($_POST['thoi_gian_phut'] ?? 15)));
    $congKhai = !empty($_POST['che_do_cong_khai']) ? 1 : 0;
    $selectedQs = array_values(array_unique(array_map('intval', $_POST['cau_hoi_ids'] ?? [])));

    if ($tenDe === '' || count($selectedQs) < 3) {
        set_flash('error', 'Vui lòng nhập tên đề thi và chọn ít nhất 3 câu hỏi.');
    } else {
        $maDe = 'USR-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare('
                INSERT INTO de_thi (ma_de, ten_de_thi, chuong_id, muc_do, so_cau_hoi, thoi_gian_phut, loai_de, che_do_cong_khai, do_ai_tao, trang_thai_duyet, nguoi_tao_id)
                VALUES (?, ?, ?, ?, ?, ?, "nguoi_dung_tao", ?, 0, "da_duyet", ?)
            ');
            $ins->execute([$maDe, $tenDe, $chuongId, $mucDo, count($selectedQs), $thoiGian, $congKhai, $uid]);
            $newDeId = (int) $pdo->lastInsertId();

            $insQ = $pdo->prepare('INSERT INTO de_thi_cau_hoi (de_thi_id, cau_hoi_id, thu_tu) VALUES (?, ?, ?)');
            foreach ($selectedQs as $i => $qid) {
                $insQ->execute([$newDeId, $qid, $i + 1]);
            }
            $pdo->commit();
            set_flash('success', 'Đã tạo đề thi thủ công thành công! Mã đề: ' . $maDe);
            redirect('pages/tu_hoc/lam_bai.php?de_thi_id=' . $newDeId);
        } catch (Throwable $e) {
            $pdo->rollBack();
            set_flash('error', 'Lỗi tạo đề: ' . $e->getMessage());
        }
    }
}

$myExamsStmt = $pdo->prepare('SELECT * FROM de_thi WHERE nguoi_tao_id = ? ORDER BY created_at DESC LIMIT 10');
$myExamsStmt->execute([$uid]);
$myExams = $myExamsStmt->fetchAll();

$pageTitle = 'Tự tạo đề thi & Sinh đề AI – AlgoQuest';
$activeNav = 'tao_de';
include __DIR__ . '/../../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:20px;">
  <h1 style="margin:0 0 6px;font-size:23px;font-weight:800;">Hệ thống Tự tạo đề thi</h1>
  <p style="margin:0;color:var(--text-secondary);font-size:13.5px;">Chọn câu hỏi thủ công từ ngân hàng câu hỏi hợp lệ hoặc nhờ Gemini AI tạo đề (đề AI sẽ gửi Admin phê duyệt trước khi công khai).</p>
</div>

<div class="grid-2" style="margin-bottom:20px;">
  <!-- Phương thức 1: Thủ công -->
  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:14px;"><i class="fa-solid fa-list-check" style="color:var(--accent-primary);"></i> 1. Tạo đề thủ công từ Ngân hàng câu hỏi</h2>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="mode" value="manual">
      <div class="form-group">
        <label class="form-label">Tên đề thi</label>
        <input type="text" name="ten_de_thi" class="form-control" required placeholder="VD: Ôn tập Stack, Queue & Đệ quy">
      </div>
      <div class="grid-3">
        <div class="form-group">
          <label class="form-label">Chương chính</label>
          <select name="chuong_id" class="form-select">
            <option value="">Tổng hợp</option>
            <?php foreach ($chapters as $c): ?>
              <option value="<?= (int) $c['id'] ?>"><?= e($c['ma_chuong']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Độ khó</label>
          <select name="muc_do" class="form-select">
            <option value="hon_hop">Hỗn hợp</option>
            <option value="de">Dễ</option>
            <option value="trung_binh">Trung bình</option>
            <option value="kho">Khó</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Thời gian (phút)</label>
          <input type="number" name="thoi_gian_phut" class="form-control" value="15" min="5" max="120">
        </div>
      </div>
      <div class="form-group">
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
          <input type="checkbox" name="che_do_cong_khai" value="1" checked> Công khai đề thi cho bạn bè cùng làm
        </label>
      </div>
      <div class="form-group">
        <label class="form-label">Chọn câu hỏi (tối thiểu 3 câu)</label>
        <div style="max-height:240px;overflow-y:auto;border:1px solid var(--border-color);border-radius:10px;padding:10px;background:var(--bg-elevated);">
          <?php foreach ($questions as $q): ?>
            <label style="display:flex;gap:8px;align-items:flex-start;padding:6px 4px;border-bottom:1px solid var(--border-color);font-size:13px;cursor:pointer;">
              <input type="checkbox" name="cau_hoi_ids[]" value="<?= (int) $q['id'] ?>" style="margin-top:3px;">
              <span><strong style="color:var(--accent-primary);">[<?= e($q['ma_chuong']) ?> - <?= e($q['muc_do']) ?>]</strong> <?= e($q['noi_dung']) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
      <button type="submit" class="btn btn-success" style="width:100%;">Tạo đề &amp; Làm bài ngay</button>
    </form>
  </div>

  <!-- Phương thức 2: Gemini AI tạo đề -->
  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:14px;"><i class="fa-solid fa-wand-magic-sparkles" style="color:var(--accent-purple);"></i> 2. Nhờ Gemini AI hỗ trợ tạo đề</h2>
    <?php if (!gemini_san_sang()): ?>
      <div class="alert alert-warning">
        <i class="fa-solid fa-key"></i>
        <div>Hiện chưa cấu hình <code>GEMINI_API_KEY</code> trong <code>config/env.local.php</code>. Khi điền API Key thực tế, tính năng này sẽ gọi Google Gemini sinh đề chuẩn JSON và gửi Admin phê duyệt.</div>
      </div>
    <?php endif; ?>
    <form id="aiGenForm">
      <div class="form-group">
        <label class="form-label">Tên đề thi đề xuất</label>
        <input type="text" id="aiTenDe" class="form-control" required placeholder="VD: Đề luyện nâng cao Cây AVL & Dijkstra">
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Chương kiến thức</label>
          <select id="aiChuongId" class="form-select">
            <?php foreach ($chapters as $c): ?>
              <option value="<?= (int) $c['id'] ?>"><?= e($c['ma_chuong']) ?>: <?= e($c['ten_chuong']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Chủ đề cụ thể</label>
          <input type="text" id="aiChuDe" class="form-control" value="Độ phức tạp và thuật toán trọng tâm" required>
        </div>
      </div>
      <div class="grid-3">
        <div class="form-group">
          <label class="form-label">Độ khó</label>
          <select id="aiMucDo" class="form-select">
            <option value="de">Dễ</option>
            <option value="trung_binh" selected>Trung bình</option>
            <option value="kho">Khó</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Số câu hỏi</label>
          <select id="aiSoCau" class="form-select">
            <option value="5" selected>5 câu</option>
            <option value="8">8 câu</option>
            <option value="10">10 câu</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Thời gian (phút)</label>
          <input type="number" id="aiThoiGian" class="form-control" value="10" min="5" max="60">
        </div>
      </div>
      <button type="submit" class="btn btn-primary" id="aiGenBtn" style="width:100%;">
        <i class="fa-solid fa-robot"></i> Gọi Gemini AI tạo đề (Chờ Admin duyệt)
      </button>
    </form>
    <div id="aiGenResult" style="margin-top:14px;"></div>
  </div>
</div>

<!-- Đề của tôi -->
<div class="aq-card">
  <h3 class="aq-card-title" style="margin-bottom:12px;">Đề thi bạn đã tạo</h3>
  <div class="table-wrap">
    <table class="aq-table">
      <thead><tr><th>Mã đề</th><th>Tên đề thi</th><th>Số câu</th><th>Nguồn</th><th>Trạng thái duyệt</th><th>Thao tác</th></tr></thead>
      <tbody>
        <?php if (!$myExams): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--text-muted);">Bạn chưa tạo đề thi nào.</td></tr>
        <?php else: ?>
          <?php foreach ($myExams as $me): ?>
            <tr>
              <td><code><?= e($me['ma_de']) ?></code></td>
              <td><strong><?= e($me['ten_de_thi']) ?></strong></td>
              <td><?= (int) $me['so_cau_hoi'] ?> câu</td>
              <td><?= (int) $me['do_ai_tao'] ? '<span class="aq-badge badge-purple">AI Gemini</span>' : '<span class="aq-badge">Thủ công</span>' ?></td>
              <td>
                <?php if ($me['trang_thai_duyet'] === 'da_duyet'): ?>
                  <span class="aq-badge badge-success">Đã duyệt</span>
                <?php elseif ($me['trang_thai_duyet'] === 'cho_duyet'): ?>
                  <span class="aq-badge badge-warning">Chờ Admin duyệt</span>
                <?php else: ?>
                  <span class="aq-badge badge-danger">Từ chối</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($me['trang_thai_duyet'] === 'da_duyet'): ?>
                  <a href="<?= e(url('pages/tu_hoc/lam_bai.php?de_thi_id=' . (int) $me['id'])) ?>" class="btn btn-sm btn-success">Làm bài</a>
                <?php else: ?>
                  <span style="font-size:12px;color:var(--text-muted);">Đang chờ</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
document.getElementById('aiGenForm')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = document.getElementById('aiGenBtn');
  const box = document.getElementById('aiGenResult');
  box.innerHTML = '<div class="alert alert-info">Đang gọi Google Gemini API để biên soạn câu hỏi...</div>';

  try {
    const res = await AlgoQuest.postJson('api/ai/generate_quiz.php', {
      ten_de_thi: document.getElementById('aiTenDe').value,
      chuong_id: Number(document.getElementById('aiChuongId').value),
      chu_de: document.getElementById('aiChuDe').value,
      muc_do: document.getElementById('aiMucDo').value,
      so_cau: Number(document.getElementById('aiSoCau').value),
      thoi_gian: Number(document.getElementById('aiThoiGian').value),
    }, {
      loadingButton: btn,
      loadingButtonText: 'Đang gọi AI tạo đề...',
      loadingOverlay: 'Gemini AI đang biên soạn đề thi...',
    });
    box.innerHTML = res.ok
      ? `<div class="alert alert-success">${res.message}</div>`
      : `<div class="alert alert-error">${res.message}</div>`;
  } catch (err) {
    box.innerHTML = '<div class="alert alert-error">Lỗi kết nối máy chủ.</div>';
  }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
