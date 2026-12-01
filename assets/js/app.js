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

  let activeOverlayCount = 0;
  let pendingFormTimer = null;

  /** Hiển thị lớp phủ vòng xoay loading toàn màn hình kèm thông điệp tùy chọn. */
  function showLoading(text) {
    const overlay = document.getElementById('aqLoadingOverlay');
    const textEl = document.getElementById('aqLoadingText');
    if (textEl) {
      textEl.textContent = text || 'Đang xử lý, vui lòng chờ...';
    }
    if (overlay) {
      overlay.classList.add('open');
      overlay.setAttribute('aria-hidden', 'false');
    }
  }

  /** Ẩn lớp phủ vòng xoay loading toàn màn hình. */
  function hideLoading() {
    activeOverlayCount = 0;
    const overlay = document.getElementById('aqLoadingOverlay');
    if (overlay) {
      overlay.classList.remove('open');
      overlay.setAttribute('aria-hidden', 'true');
    }
  }

  /** Chuyển một nút bấm sang trạng thái đang tải kèm vòng xoay loading và giữ lại nhãn gốc để khôi phục. */
  function setButtonLoading(btn, loadingText, deferDisable) {
    if (!btn) return;
    if (!btn.dataset.aqOrigHtml) {
      btn.dataset.aqOrigHtml = btn.innerHTML;
    }
    btn.classList.add('is-loading');
    const label = loadingText || btn.getAttribute('data-loading-text') || 'Đang xử lý...';
    btn.innerHTML = '<span class="aq-spinner" aria-hidden="true"></span> <span>' + String(label) + '</span>';
    if (deferDisable) {
      setTimeout(() => { btn.disabled = true; }, 0);
    } else {
      btn.disabled = true;
    }
  }

  /** Khôi phục nội dung và trạng thái bấm ban đầu của nút sau khi thao tác loading kết thúc. */
  function resetButtonLoading(btn) {
    if (!btn) return;
    btn.classList.remove('is-loading');
    btn.disabled = false;
    if (btn.dataset.aqOrigHtml) {
      btn.innerHTML = btn.dataset.aqOrigHtml;
      delete btn.dataset.aqOrigHtml;
    }
  }

  /** Khôi phục toàn bộ nút đang ở trạng thái loading trên trang (hữu ích khi nhấn Quay lại trình duyệt). */
  function resetAllLoadingButtons() {
    document.querySelectorAll('.is-loading').forEach((btn) => resetButtonLoading(btn));
  }

  /** Tạo URL đầy đủ nội bộ bằng cách ghép BASE_URL với đường dẫn tương đối. */
  function url(path) {
    const clean = String(path || '').replace(/^\/+/, '');
    return (baseUrl ? baseUrl : '') + '/' + clean;
  }

  /** Gửi yêu cầu HTTP POST dạng JSON kèm CSRF token tới API nội bộ, tự hiện vòng xoay loading nếu thao tác chậm. */
  async function postJson(endpoint, body, options) {
    const opts = options || {};
    if (opts.loadingButton) {
      setButtonLoading(opts.loadingButton, opts.loadingButtonText || opts.loadingText);
    }

    let slowTimer = null;
    let overlayShown = false;
    if (!opts.silentLoading) {
      slowTimer = setTimeout(() => {
        overlayShown = true;
        activeOverlayCount++;
        showLoading(opts.loadingOverlay || opts.loadingText || 'Đang xử lý yêu cầu, vui lòng chờ...');
      }, 360);
    }

    try {
      const res = await fetch(url(endpoint), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify(Object.assign({ csrf_token: csrfToken }, body || {})),
      });
      return await res.json();
    } finally {
      if (slowTimer) clearTimeout(slowTimer);
      if (overlayShown) {
        activeOverlayCount = Math.max(0, activeOverlayCount - 1);
        if (activeOverlayCount === 0) {
          hideLoading();
        }
      }
      if (opts.loadingButton) {
        resetButtonLoading(opts.loadingButton);
      }
    }
  }

  /** Áp dụng giao diện sáng/tối (dark/light/auto), lưu localStorage và đổi biểu tượng nút chuyển theme. */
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

  /** Khởi tạo giao diện ban đầu và gắn sự kiện chuyển đổi Dark/Light cho nút trên thanh tiêu đề. */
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
          postJson('api/auth/profile.php', { action: 'save_theme', che_do_giao_dien: next }, { silentLoading: true }).catch(() => {});
        }
      });
    }
  }

  /** Khởi tạo drawer menu mobile, phím tắt tìm kiếm Ctrl+K, dropdown thông báo và đánh dấu đã đọc. */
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
        const res = await postJson('api/progress/notification_read.php', {}, { silentLoading: true });
        if (res.ok) {
          const dot = document.getElementById('notifCountBadge');
          if (dot) dot.remove();
          document.querySelectorAll('.notif-unread').forEach((el) => el.classList.remove('notif-unread'));
        }
      });
    }
  }

  /** Khởi tạo bong bóng chat Trợ lý AI Gemini nổi ở góc màn hình và xử lý gửi câu hỏi theo ngữ cảnh. */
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

    /** Thêm một tin nhắn mới vào khung chat của bong bóng AI và tự cuộn xuống cuối. */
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
        }, { silentLoading: true });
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

  /** Hiển thị hộp thoại thông báo hoặc xác nhận tùy biến (thay thế alert/confirm trình duyệt). */
  function showDialog(options) {
    const modal = document.getElementById('aqDialogModal');
    const titleEl = document.getElementById('aqDialogTitleText');
    const iconEl = document.getElementById('aqDialogIcon');
    const msgEl = document.getElementById('aqDialogMessage');
    const cancelBtn = document.getElementById('aqDialogCancelBtn');
    const okBtn = document.getElementById('aqDialogOkBtn');

    if (!modal || !titleEl || !msgEl || !okBtn || !cancelBtn) {
      return Promise.resolve(true);
    }

    const isConfirm = options.mode === 'confirm';
    titleEl.textContent = options.title || (isConfirm ? 'Xác nhận' : 'Thông báo');
    msgEl.textContent = String(options.message || '');

    if (iconEl) {
      if (options.danger) {
        iconEl.className = 'fa-solid fa-triangle-exclamation';
        iconEl.style.color = 'var(--accent-danger)';
      } else if (isConfirm) {
        iconEl.className = 'fa-solid fa-circle-question';
        iconEl.style.color = 'var(--accent-warning)';
      } else {
        iconEl.className = 'fa-solid fa-circle-info';
        iconEl.style.color = 'var(--accent-primary)';
      }
    }

    cancelBtn.style.display = isConfirm ? 'inline-flex' : 'none';
    cancelBtn.textContent = options.cancelText || 'Hủy';
    okBtn.textContent = options.okText || (isConfirm ? 'Xác nhận' : 'Đóng');
    okBtn.className = 'btn ' + (options.danger ? 'btn-danger' : 'btn-primary');

    modal.classList.add('open');
    setTimeout(() => okBtn.focus(), 20);

    return new Promise((resolve) => {
      /** Đóng hộp thoại, gỡ sự kiện lắng nghe tạm thời và trả về kết quả lựa chọn. */
      function cleanup(result) {
        modal.classList.remove('open');
        okBtn.removeEventListener('click', onOk);
        cancelBtn.removeEventListener('click', onCancel);
        modal.removeEventListener('click', onBackdrop);
        document.removeEventListener('keydown', onKey);
        resolve(result);
      }
      /** Xử lý khi người dùng nhấn nút đồng ý/xác nhận. */
      function onOk() { cleanup(true); }
      /** Xử lý khi người dùng nhấn hủy hoặc đóng hộp thoại. */
      function onCancel() { cleanup(false); }
      /** Đóng hộp thoại khi người dùng nhấn ra vùng nền tối bên ngoài. */
      function onBackdrop(e) {
        if (e.target === modal) cleanup(false);
      }
      /** Đóng hộp thoại khi người dùng nhấn phím Escape. */
      function onKey(e) {
        if (e.key === 'Escape') cleanup(false);
      }

      okBtn.addEventListener('click', onOk);
      cancelBtn.addEventListener('click', onCancel);
      modal.addEventListener('click', onBackdrop);
      document.addEventListener('keydown', onKey);
    });
  }

  /** Hiển thị hộp thoại thông báo một nút bấm (Promise) thay thế window.alert. */
  function alertDialog(message, opts) {
    return showDialog(Object.assign({ mode: 'alert', message: message }, opts || {})).then(() => {});
  }

  /** Hiển thị hộp thoại xác nhận Hai lựa chọn (Promise<boolean>) thay thế window.confirm. */
  function confirmDialog(message, opts) {
    return showDialog(Object.assign({ mode: 'confirm', message: message }, opts || {}));
  }

  /** Khởi tạo xử lý hộp thoại xác nhận cho đăng xuất, biểu mẫu data-confirm và nút data-alert. */
  function initLogoutConfirm() {
    document.addEventListener('click', async (e) => {
      const logoutTrigger = e.target.closest('[data-confirm-logout]');
      if (logoutTrigger) {
        e.preventDefault();
        const targetHref = logoutTrigger.getAttribute('href') || logoutTrigger.getAttribute('data-logout-href') || url('logout.php');
        const ok = await confirmDialog('Bạn có chắc muốn đăng xuất khỏi tài khoản hiện tại không?', {
          title: 'Đăng xuất',
          okText: 'Đăng xuất',
          danger: true,
        });
        if (ok) location.href = targetHref;
        return;
      }

      const alertTrigger = e.target.closest('[data-alert]');
      if (alertTrigger) {
        e.preventDefault();
        await alertDialog(alertTrigger.getAttribute('data-alert') || '', {
          title: alertTrigger.getAttribute('data-alert-title') || 'Thông báo',
        });
      }
    });

    document.addEventListener('submit', async (e) => {
      const form = e.target;
      if (!(form instanceof HTMLFormElement)) return;
      const msg = form.getAttribute('data-confirm');
      if (!msg || form.dataset.confirmed === '1') return;
      e.preventDefault();
      const ok = await confirmDialog(msg, {
        title: form.getAttribute('data-confirm-title') || 'Xác nhận thao tác',
        okText: form.getAttribute('data-confirm-ok') || 'Xác nhận',
        danger: true,
      });
      if (ok) {
        form.dataset.confirmed = '1';
        showLoading('Đang xử lý, vui lòng chờ...');
        form.submit();
      }
    });
  }

  /** Tự động gắn vòng xoay loading cho nút bấm và hiện lớp phủ toàn màn hình nếu form xử lý chậm hoặc bị treo. */
  function initFormLoading() {
    document.addEventListener('submit', (e) => {
      if (e.defaultPrevented) return;
      const form = e.target;
      if (!(form instanceof HTMLFormElement)) return;
      const method = (form.getAttribute('method') || 'GET').toUpperCase();
      const submitBtn = e.submitter || form.querySelector('button[type="submit"], button:not([type])');
      const hasCustomLoading = !!(submitBtn && (submitBtn.hasAttribute('data-loading-text') || submitBtn.hasAttribute('data-loading-overlay')));
      if (method !== 'POST' && !hasCustomLoading) return;

      if (submitBtn && submitBtn.tagName === 'BUTTON') {
        const btnText = submitBtn.getAttribute('data-loading-text') || 'Đang xử lý...';
        setButtonLoading(submitBtn, btnText, true);
      }

      clearTimeout(pendingFormTimer);
      const overlayText = (submitBtn && (submitBtn.getAttribute('data-loading-overlay') || submitBtn.getAttribute('data-loading-text')))
        || form.getAttribute('data-loading-overlay')
        || 'Đang xử lý, vui lòng chờ...';

      if (submitBtn && submitBtn.hasAttribute('data-loading-immediate')) {
        showLoading(overlayText);
      } else {
        pendingFormTimer = setTimeout(() => {
          showLoading(overlayText);
        }, 380);
      }
    });

    window.addEventListener('pagehide', () => {
      clearTimeout(pendingFormTimer);
    });

    window.addEventListener('pageshow', () => {
      clearTimeout(pendingFormTimer);
      hideLoading();
      resetAllLoadingButtons();
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    initSidebarAndShortcuts();
    initAiBubble();
    initLogoutConfirm();
    initFormLoading();
  });

  return {
    url,
    postJson,
    applyTheme,
    alert: alertDialog,
    confirm: confirmDialog,
    showLoading,
    hideLoading,
    setButtonLoading,
    resetButtonLoading,
  };
})();
