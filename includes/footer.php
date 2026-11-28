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
      <div>
        <strong><?= e(APP_NAME) ?></strong> &mdash; <?= e(APP_SLOGAN) ?> (PHP 8.2+ &bull; MySQL &bull; Gemini AI)
      </div>
      <div style="display:flex;gap:14px;">
        <a href="<?= e(url('index.php')) ?>">Giới thiệu</a>
        <a href="<?= e(url('pages/chung_chi/xac_minh.php')) ?>">Xác minh chứng chỉ</a>
        <a href="<?= e(url('pages/bang_xep_hang/index.php')) ?>">Bảng xếp hạng</a>
      </div>
    </footer>
  </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/ai_chat.php'; ?>

<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<?php if (!empty($extraJs) && is_array($extraJs)): ?>
  <?php foreach ($extraJs as $jsPath): ?>
    <script src="<?= e(str_starts_with($jsPath, 'http') ? $jsPath : url($jsPath)) ?>"></script>
  <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
