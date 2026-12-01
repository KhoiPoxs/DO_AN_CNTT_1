<?php
/**
 * Footer chung của hệ thống AlgoQuest.
 */
if (!($isMinimalLayout ?? false)):
?>
      </main>
      <?php include __DIR__ . '/right_rail.php'; ?>
    </div>
    <footer class="app-footer">
      <div class="footer-container">
        <div class="footer-grid">
          <!-- Cột thương hiệu & mô tả -->
          <div class="footer-brand-col">
            <a href="<?= e(url('index.php')) ?>" class="footer-brand">
              <span class="brand-logo-badge"><i class="fa-solid fa-diagram-project"></i></span>
              <span>ALGOQUEST</span>
            </a>
            <p class="footer-desc">
              AlgoQuest là nền tảng tương tác trực tuyến hỗ trợ học lý thuyết Cấu trúc dữ liệu &amp; Giải thuật, trực quan hóa thuật toán, thi đấu và đánh giá kỹ năng lập trình một cách nhanh chóng và chính xác.
            </p>
            <div class="footer-socials">
              <a href="<?= e(url('index.php')) ?>" class="footer-social-btn social-fb" title="Cộng đồng Facebook" aria-label="Facebook">
                <i class="fa-brands fa-facebook-f"></i>
              </a>
              <a href="<?= e(url('pages/truc_quan/index.php')) ?>" class="footer-social-btn social-yt" title="Trực quan hóa thuật toán" aria-label="YouTube">
                <i class="fa-brands fa-youtube"></i>
              </a>
              <a href="<?= e(url('pages/phong_thi/index.php')) ?>" class="footer-social-btn social-dc" title="Phòng thi đấu AlgoQuest" aria-label="Discord">
                <i class="fa-brands fa-discord"></i>
              </a>
              <a href="mailto:algoquest.hotro@gmail.com" class="footer-social-btn social-mail" title="Gửi email hỗ trợ" aria-label="Email hỗ trợ">
                <i class="fa-solid fa-envelope"></i>
              </a>
            </div>
          </div>

          <!-- Cột 1: Hỗ trợ học viên -->
          <div class="footer-col">
            <h4 class="footer-heading">Hỗ trợ học viên</h4>
            <ul class="footer-links">
              <li><a href="<?= e(url('pages/ly_thuyet/index.php')) ?>">Lộ trình học tập</a></li>
              <li><a href="<?= e(url('pages/tu_hoc/index.php')) ?>">Quy định kiểm tra 8/10</a></li>
              <li><a href="<?= e(url('pages/phong_thi/index.php')) ?>">Hướng dẫn thi đấu</a></li>
              <li><a href="<?= e(url('pages/chung_chi/xac_minh.php')) ?>">Xác minh chứng chỉ</a></li>
              <li><a href="<?= e(url('pages/cai_dat/index.php')) ?>">Bảo mật &amp; Tài khoản</a></li>
              <li><a href="<?= e(url('forgot_password.php')) ?>">Khôi phục mật khẩu</a></li>
            </ul>
          </div>

          <!-- Cột 2: Tính năng -->
          <div class="footer-col">
            <h4 class="footer-heading">Tính năng</h4>
            <ul class="footer-links">
              <li><a href="<?= e(url('pages/ly_thuyet/index.php')) ?>">Học tập</a></li>
              <li><a href="<?= e(url('pages/tu_hoc/index.php')) ?>">Luyện tập</a></li>
              <li><a href="<?= e(url('pages/phong_thi/index.php')) ?>">Thi đấu</a></li>
              <li><a href="<?= e(url('pages/thuc_hanh/index.php')) ?>">Coding Arena</a></li>
              <li><a href="<?= e(url('pages/bang_xep_hang/index.php')) ?>">Xếp hạng</a></li>
              <li><a href="<?= e(url('pages/truc_quan/index.php')) ?>">Trực quan hóa</a></li>
            </ul>
          </div>

          <!-- Cột 3: Về chúng tôi -->
          <div class="footer-col">
            <h4 class="footer-heading">Về chúng tôi</h4>
            <ul class="footer-links">
              <li><a href="<?= e(url('index.php')) ?>">Giới thiệu</a></li>
              <li><a href="<?= e(url('pages/ai_assistant/index.php')) ?>">Trợ lý AI Gemini</a></li>
              <li><a href="<?= e(url('pages/thanh_tich/index.php')) ?>">Nhiệm vụ &amp; Bạn bè</a></li>
              <li><a href="<?= e(url('pages/chung_chi/index.php')) ?>">Chứng chỉ khóa học</a></li>
            </ul>
          </div>

          <!-- Cột 4: Thông tin liên hệ -->
          <div class="footer-col">
            <h4 class="footer-heading">Thông tin liên hệ</h4>
            <ul class="footer-contact">
              <li>
                <i class="fa-solid fa-building"></i>
                <span>Nền tảng học thuật CTDL&amp;GT AlgoQuest, Việt Nam</span>
              </li>
              <li>
                <i class="fa-solid fa-clock"></i>
                <span>Hỗ trợ trực tuyến<br><small>(8h30–21h Thứ 2 – Thứ 6, 8h30–11h30 Thứ 7)</small></span>
              </li>
              <li>
                <i class="fa-solid fa-envelope"></i>
                <a href="mailto:algoquest.hotro@gmail.com">algoquest.hotro@gmail.com</a>
              </li>
            </ul>
          </div>
        </div>

        <div class="footer-bottom">
          <span>&copy; <?= date('Y') ?> <strong><?= e(APP_NAME) ?></strong> &mdash; <?= e(APP_SLOGAN) ?></span>
          <span>PHP 8.2+ &bull; MySQL &bull; Google Gemini AI</span>
        </div>
      </div>
    </footer>
  </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/ai_chat.php'; ?>

<!-- Hộp thoại thông báo & xác nhận dùng chung (thay thế hoàn toàn alert/confirm mặc định trình duyệt) -->
<div class="aq-modal-backdrop no-print" id="aqDialogModal" style="z-index:160;" role="dialog" aria-modal="true" aria-labelledby="aqDialogTitle">
  <div class="aq-modal-box">
    <h3 id="aqDialogTitle" style="margin:0 0 8px;font-size:18px;font-weight:800;display:flex;align-items:center;gap:8px;">
      <i class="fa-solid fa-circle-info" id="aqDialogIcon" style="color:var(--accent-primary);"></i>
      <span id="aqDialogTitleText">Thông báo</span>
    </h3>
    <p id="aqDialogMessage" style="margin:0 0 18px;color:var(--text-secondary);font-size:14px;line-height:1.55;white-space:pre-line;word-break:break-word;"></p>
    <div class="aq-dialog-actions">
      <button type="button" class="btn btn-outline" id="aqDialogCancelBtn">Hủy</button>
      <button type="button" class="btn btn-primary" id="aqDialogOkBtn">Xác nhận</button>
    </div>
  </div>
</div>

<!-- Màn hình xoay vòng loading khi thao tác xử lý chậm / đang gửi dữ liệu -->
<div class="aq-loading-overlay no-print" id="aqLoadingOverlay" role="status" aria-live="polite" aria-hidden="true">
  <div class="aq-loading-card">
    <span class="aq-spinner aq-spinner-lg" aria-hidden="true"></span>
    <div id="aqLoadingText" style="font-size:14px;font-weight:700;color:var(--text-primary);line-height:1.45;">Đang xử lý, vui lòng chờ...</div>
  </div>
</div>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<?php if (!empty($extraJs) && is_array($extraJs)): ?>
  <?php foreach ($extraJs as $jsPath): ?>
    <script src="<?= e(str_starts_with($jsPath, 'http') ? $jsPath : url($jsPath)) ?>"></script>
  <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
