<?php
/**
 * Trang AI Assistant chuyên biệt (Gemini API theo ngữ cảnh + Lịch sử hội thoại).
 */
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/../../core/ai_client.php';

$currentUser = require_login();
$pdo = get_db();
$uid = (int) $currentUser['id'];

$chapters = $pdo->query('SELECT id, ma_chuong, ten_chuong FROM chuong_hoc WHERE is_active = 1 ORDER BY thu_tu ASC')->fetchAll();
$quota = kiem_tra_gioi_han_ai($pdo, $uid);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'clear_history') {
    require_csrf();
    $pdo->prepare('DELETE FROM lich_su_ai WHERE nguoi_dung_id = ?')->execute([$uid]);
    set_flash('success', 'Đã xóa lịch sử trò chuyện AI của bạn.');
    redirect('pages/ai_assistant/index.php');
}

$histStmt = $pdo->prepare('
    SELECT vai_tro_tin_nhan, noi_dung, model_su_dung, created_at
    FROM lich_su_ai
    WHERE nguoi_dung_id = ?
    ORDER BY id DESC LIMIT 30
');
$histStmt->execute([$uid]);
$history = array_reverse($histStmt->fetchAll());

$pageTitle = 'Trợ lý AI Gemini – AlgoQuest';
$activeNav = 'ai_assistant';
$hideRightRail = true;
$hideAiBubble = true; // Đang ở trang AI toàn màn hình nên ẩn bong bóng nhỏ tránh trùng lặp
include __DIR__ . '/../../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
  <div>
    <span class="aq-badge badge-purple"><i class="fa-solid fa-sparkles"></i> GOOGLE GEMINI API</span>
    <h1 style="margin:6px 0 2px;font-size:23px;font-weight:800;">Trợ lý Học tập AI chuyên sâu CTDL&amp;GT</h1>
    <div style="font-size:13px;color:var(--text-secondary);">
      Lượt sử dụng hôm nay: <strong><?= (int) $quota['used'] ?> / <?= (int) $quota['limit'] ?></strong>
      &bull; Model: <code><?= e(GEMINI_MODEL) ?></code>
    </div>
  </div>
  <div style="display:flex;gap:8px;align-items:center;">
    <span class="aq-badge <?= gemini_san_sang() ? 'badge-success' : 'badge-warning' ?>">
      <?= gemini_san_sang() ? 'API Key đã sẵn sàng' : 'Chưa cấu hình GEMINI_API_KEY' ?>
    </span>
    <form method="POST" data-confirm="Xóa toàn bộ lịch sử trò chuyện AI?">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="clear_history">
      <button type="submit" class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i> Xóa lịch sử</button>
    </form>
  </div>
</div>

<?php if (!gemini_san_sang()): ?>
  <div class="alert alert-warning" style="margin-bottom:18px;">
    <i class="fa-solid fa-key"></i>
    <div>
      Quản trị viên chưa điền <code>GEMINI_API_KEY</code> trong <code>config/env.local.php</code> (mẫu tại <code>config/env.example.php</code>). Hệ thống chỉ gọi Google Gemini API thực tế và không giả lập câu trả lời.
    </div>
  </div>
<?php endif; ?>

<div class="split-aside">
  <!-- Ngữ cảnh & Gợi ý nhanh -->
  <div class="aq-card">
    <h3 class="aq-card-title" style="margin-bottom:12px;"><i class="fa-solid fa-sliders" style="color:var(--accent-primary);"></i> Ngữ cảnh học tập</h3>
    <div class="form-group">
      <label class="form-label">Chọn chương cần hỏi</label>
      <select id="aiPageChuong" class="form-select">
        <option value="">Tổng hợp CTDL &amp; GT</option>
        <?php foreach ($chapters as $c): ?>
          <option value="<?= (int) $c['id'] ?>"><?= e($c['ma_chuong']) ?>: <?= e($c['ten_chuong']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group">
      <label class="form-label">Đính kèm đoạn mã nguồn (nếu cần sửa lỗi / tính Big-O)</label>
      <textarea id="aiPageCode" class="form-control" rows="6" placeholder="Dán code C++ / Python / Java vào đây..." style="font-family:'JetBrains Mono',monospace;font-size:12.5px;"></textarea>
    </div>

    <div style="font-size:12.5px;font-weight:700;color:var(--text-muted);margin-bottom:8px;">GỢI Ý CÂU HỎI NHANH</div>
    <div style="display:flex;flex-direction:column;gap:7px;">
      <button type="button" class="btn btn-sm btn-outline" style="justify-content:flex-start;text-align:left;" onclick="fillAiPrompt('Giải thích sự khác nhau giữa Big-O, Big-Omega và Big-Theta kèm ví dụ dễ hiểu.')">So sánh Big-O, Omega, Theta</button>
      <button type="button" class="btn btn-sm btn-outline" style="justify-content:flex-start;text-align:left;" onclick="fillAiPrompt('So sánh mảng và danh sách liên kết đơn về bộ nhớ và độ phức tạp thao tác.')">So sánh Mảng &amp; Linked List</button>
      <button type="button" class="btn btn-sm btn-outline" style="justify-content:flex-start;text-align:left;" onclick="fillAiPrompt('Phân tích thuật toán Quick Sort và cách tránh trường hợp xấu nhất O(n²).')">Tối ưu Quick Sort</button>
      <button type="button" class="btn btn-sm btn-outline" style="justify-content:flex-start;text-align:left;" onclick="fillAiPrompt('Hãy phân tích lỗi logic và độ phức tạp Big-O cho đoạn mã nguồn tôi đính kèm.')">Phân tích &amp; sửa lỗi mã nguồn</button>
      <button type="button" class="btn btn-sm btn-outline" style="justify-content:flex-start;text-align:left;" onclick="fillAiPrompt('Tạo cho tôi 3 câu hỏi ôn tập tự luận ngắn về chương đang chọn.')">Tạo câu hỏi ôn tập nhanh</button>
    </div>
  </div>

  <!-- Khung trò chuyện chính -->
  <div class="aq-card" style="display:flex;flex-direction:column;height:clamp(380px, 68vh, 600px);padding:0;overflow:hidden;">
    <div id="aiPageChatBox" style="flex:1;overflow-y:auto;padding:18px;display:flex;flex-direction:column;gap:12px;">
      <?php if (!$history): ?>
        <div class="ai-msg assistant">Xin chào <?= e($currentUser['ho_ten']) ?>! Bạn có thể chọn chương ở cột trái, dán mã nguồn cần sửa lỗi và đặt câu hỏi ngay tại đây.</div>
      <?php else: ?>
        <?php foreach ($history as $h): ?>
          <div class="ai-msg <?= e($h['vai_tro_tin_nhan']) ?>"><?= e($h['noi_dung']) ?></div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <form id="aiPageForm" style="padding:12px 16px;border-top:1px solid var(--border-color);display:flex;gap:10px;background:var(--bg-elevated);">
      <input type="text" id="aiPageInput" class="form-control" placeholder="Nhập câu hỏi về Cấu trúc dữ liệu &amp; Giải thuật..." autocomplete="off" required>
      <button type="submit" class="btn btn-primary" id="aiPageSendBtn"><i class="fa-solid fa-paper-plane"></i> Gửi</button>
    </form>
  </div>
</div>

<script>
/** Điền nhanh câu hỏi gợi ý vào ô nhập và đưa con trỏ vào ô chat AI. */
function fillAiPrompt(text) {
  const inp = document.getElementById('aiPageInput');
  if (inp) { inp.value = text; inp.focus(); }
}

document.addEventListener('DOMContentLoaded', () => {
  const box = document.getElementById('aiPageChatBox');
  const form = document.getElementById('aiPageForm');
  const input = document.getElementById('aiPageInput');
  const sendBtn = document.getElementById('aiPageSendBtn');
  if (box) box.scrollTop = box.scrollHeight;

  /** Thêm một bong bóng tin nhắn (người dùng hoặc trợ lý AI) vào khung chat và cuộn xuống cuối. */
  function addBubble(role, text) {
    const d = document.createElement('div');
    d.className = 'ai-msg ' + role;
    d.textContent = text;
    box.appendChild(d);
    box.scrollTop = box.scrollHeight;
    return d;
  }

  form?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const msg = (input.value || '').trim();
    if (!msg) return;
    input.value = '';
    sendBtn.disabled = true;
    addBubble('user', msg);
    const pending = addBubble('assistant', 'Gemini đang phân tích câu hỏi...');

    try {
      const chVal = document.getElementById('aiPageChuong').value;
      const res = await AlgoQuest.postJson('api/ai/chat.php', {
        message: msg,
        ngu_canh_trang: 'Trang AI Assistant chuyên sâu',
        chuong_id: chVal ? Number(chVal) : null,
        code_hien_tai: document.getElementById('aiPageCode').value || ''
      });
      pending.textContent = res.ok ? res.reply : (res.message || 'Không thể kết nối Gemini API.');
    } catch (err) {
      pending.textContent = 'Lỗi kết nối máy chủ.';
    } finally {
      sendBtn.disabled = false;
      box.scrollTop = box.scrollHeight;
    }
  });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
