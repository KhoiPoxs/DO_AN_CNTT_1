/**
 * Script dùng chung toàn hệ thống AlgoQuest:
 * - Dark / Light / Auto theme switcher
 * - Mobile sidebar drawer
 * - Phím tắt Ctrl+K tìm kiếm
 * - Dropdown thông báo & đánh dấu đã đọc
 * - Bong bóng AI Gemini theo ngữ cảnh trang
 */
window.AlgoQuest = (function () {
  const baseUrl = window.AQ_BASE_URL || '';
  const csrfToken = window.AQ_CSRF_TOKEN || '';

  function url(path) {
    const clean = String(path || '').replace(/^\/+/, '');
    return (baseUrl ? baseUrl : '') + '/' + clean;
  }

  async function postJson(endpoint, body) {
    const res = await fetch(url(endpoint), {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      body: JSON.stringify(Object.assign({ csrf_token: csrfToken }, body || {})),
    });
    return await res.json();
  }

  function applyTheme(mode) {
    let resolved = mode;
    if (mode === 'auto') {
      resolved = window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
    }
    document.documentElement.setAttribute('data-theme', resolved === 'light' ? 'light' : 'dark');
    localStorage.setItem('aq_theme', mode);
    const icon = document.getElementById('themeToggleIcon');
    if (icon) {
      icon.className = resolved === 'light' ? 'fa-solid fa-moon' : 'fa-solid fa-sun';
    }
  }

  function initTheme() {
    const saved = localStorage.getItem('aq_theme') || window.AQ_USER_THEME || 'dark';
    applyTheme(saved);

    const btn = document.getElementById('themeToggleBtn');
    if (btn) {
      btn.addEventListener('click', function () {
        const cur = document.documentElement.getAttribute('data-theme') || 'dark';
        const next = cur === 'dark' ? 'light' : 'dark';
        applyTheme(next);
        if (window.AQ_LOGGED_IN) {
          postJson('api/auth/profile.php', { action: 'save_theme', che_do_giao_dien: next }).catch(() => {});
        }
      });
    }
  }

  function initSidebarAndShortcuts() {
    const menuBtn = document.getElementById('mobileMenuBtn');
    const sidebar = document.getElementById('appSidebar');
    if (menuBtn && sidebar) {
      menuBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        sidebar.classList.toggle('open');
      });
      document.addEventListener('click', (e) => {
        if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && e.target !== menuBtn) {
          sidebar.classList.remove('open');
        }
      });
    }

    // Ctrl+K nhảy tới ô tìm kiếm toàn cục
    document.addEventListener('keydown', (e) => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        const inp = document.getElementById('globalSearchInput');
        if (inp) {
          e.preventDefault();
          inp.focus();
          inp.select();
        }
      }
    });

    // Dropdown thông báo và hồ sơ
    document.querySelectorAll('[data-dropdown-toggle]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const targetId = btn.getAttribute('data-dropdown-toggle');
        const target = document.getElementById(targetId);
        document.querySelectorAll('.dropdown-menu.open').forEach((m) => {
          if (m !== target) m.classList.remove('open');
        });
        if (target) target.classList.toggle('open');
      });
    });

    document.addEventListener('click', () => {
      document.querySelectorAll('.dropdown-menu.open').forEach((m) => m.classList.remove('open'));
    });

    const markReadBtn = document.getElementById('markAllNotifRead');
    if (markReadBtn) {
      markReadBtn.addEventListener('click', async () => {
        const res = await postJson('api/progress/notification_read.php', {});
        if (res.ok) {
          const dot = document.getElementById('notifCountBadge');
          if (dot) dot.remove();
          document.querySelectorAll('.notif-unread').forEach((el) => el.classList.remove('notif-unread'));
        }
      });
    }
  }

  function initAiBubble() {
    const fab = document.getElementById('aiFabBtn');
    const panel = document.getElementById('aiChatPanel');
    const closeBtn = document.getElementById('aiCloseBtn');
    const minBtn = document.getElementById('aiMinBtn');
    const form = document.getElementById('aiChatForm');
    const input = document.getElementById('aiChatInput');
    const body = document.getElementById('aiChatBody');

    if (!fab || !panel || !form) return;

    fab.addEventListener('click', () => {
      panel.classList.toggle('open');
      panel.classList.remove('minimized');
      if (panel.classList.contains('open') && input) input.focus();
    });

    if (closeBtn) closeBtn.addEventListener('click', () => panel.classList.remove('open'));
    if (minBtn) minBtn.addEventListener('click', () => panel.classList.toggle('minimized'));

    function appendMsg(role, text) {
      const div = document.createElement('div');
      div.className = 'ai-msg ' + role;
      div.textContent = text;
      body.appendChild(div);
      body.scrollTop = body.scrollHeight;
      return div;
    }

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const msg = (input.value || '').trim();
      if (!msg) return;
      input.value = '';
      appendMsg('user', msg);
      const loading = appendMsg('assistant', 'Đang suy nghĩ...');

      try {
        const ctx = window.AQ_AI_CONTEXT || {};
        const res = await postJson('api/ai/chat.php', {
          message: msg,
          ngu_canh_trang: ctx.page || document.title,
          chuong_id: ctx.chuong_id || null,
          bai_hoc_id: ctx.bai_hoc_id || null,
          bai_tap_id: ctx.bai_tap_id || null,
          cau_hoi_id: ctx.cau_hoi_id || null,
          code_hien_tai: typeof window.getArenaCode === 'function' ? window.getArenaCode() : '',
        });
        loading.textContent = res.ok ? res.reply : (res.message || 'Không thể kết nối AI.');
      } catch (err) {
        loading.textContent = 'Lỗi kết nối máy chủ khi gọi Trợ lý AI.';
      }
      body.scrollTop = body.scrollHeight;
    });

    // Nút hỏi nhanh trong bài học
    document.querySelectorAll('[data-ask-ai]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const prompt = btn.getAttribute('data-ask-ai');
        panel.classList.add('open');
        panel.classList.remove('minimized');
        input.value = prompt;
        form.dispatchEvent(new Event('submit'));
      });
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    initSidebarAndShortcuts();
    initAiBubble();
  });

  return { url, postJson, applyTheme };
})();
