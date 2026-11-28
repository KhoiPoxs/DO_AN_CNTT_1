<?php
/**
 * Bong bóng Trợ lý AI Gemini (tự động ẩn trong lúc thi hoặc làm bài Coding Arena).
 */
if ($currentUser && !$hideAiBubble):
?>
<button type="button" class="ai-fab no-print" id="aiFabBtn" title="Trợ lý AI Gemini CTDL&GT">
  <i class="fa-solid fa-robot"></i>
</button>

<div class="ai-chat-panel no-print" id="aiChatPanel" aria-label="Cửa sổ Trợ lý AI Gemini">
  <div class="ai-chat-head">
    <div style="display:flex;align-items:center;gap:8px;">
      <i class="fa-solid fa-sparkles" style="color:var(--accent-primary);"></i>
      <div>
        <div style="font-weight:700;font-size:14px;">AlgoAI (Gemini)</div>
        <div style="font-size:11px;color:var(--text-muted);">Trợ lý học tập CTDL&amp;GT theo ngữ cảnh</div>
      </div>
    </div>
    <div style="display:flex;gap:6px;">
      <button type="button" class="icon-btn" id="aiMinBtn" style="width:28px;height:28px;" title="Thu nhỏ"><i class="fa-solid fa-minus"></i></button>
      <button type="button" class="icon-btn" id="aiCloseBtn" style="width:28px;height:28px;" title="Đóng"><i class="fa-solid fa-xmark"></i></button>
    </div>
  </div>

  <div class="ai-chat-body" id="aiChatBody">
    <div class="ai-msg assistant">Xin chào <?= e($currentUser['ho_ten']) ?>! Tôi là trợ lý AI chuyên về Cấu trúc dữ liệu &amp; Giải thuật. Bạn cần giải thích khái niệm, phân tích Big-O hay gợi ý sửa lỗi code?</div>
  </div>

  <form class="ai-chat-foot" id="aiChatForm">
    <input type="text" class="form-control" id="aiChatInput" placeholder="Hỏi AI về bài học hiện tại..." autocomplete="off" style="padding:8px 12px;font-size:13.5px;">
    <button type="submit" class="btn btn-primary btn-sm" title="Gửi câu hỏi"><i class="fa-solid fa-paper-plane"></i></button>
  </form>
</div>
<?php endif; ?>
