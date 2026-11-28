<?php
/**
 * ALGO CODING ARENA — Thực hành lập trình theo nhóm kiến thức với CodeMirror & Sandbox Test Cases.
 */
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/../../core/code_runner.php';
require_once __DIR__ . '/../../core/ai_client.php';

$currentUser = require_login();
$pdo = get_db();
$uid = (int) $currentUser['id'];

$groups = ['Mảng', 'Linked List', 'Stack', 'Queue', 'Sorting', 'Searching', 'Recursion', 'Tree', 'Graph', 'Hash Table'];
$selectedGroup = trim((string) ($_GET['nhom'] ?? ''));
$problemId = (int) ($_GET['id'] ?? 0);

$problem = null;
if ($problemId > 0) {
    $st = $pdo->prepare('SELECT * FROM bai_tap WHERE id = ? AND is_active = 1 LIMIT 1');
    $st->execute([$problemId]);
    $problem = $st->fetch();
} elseif ($selectedGroup !== '' && in_array($selectedGroup, $groups, true)) {
    $st = $pdo->prepare('SELECT * FROM bai_tap WHERE nhom_kien_thuc = ? AND is_active = 1 ORDER BY RAND() LIMIT 1');
    $st->execute([$selectedGroup]);
    $problem = $st->fetch();
}

$sampleTests = [];
$mySubmissions = [];
if ($problem) {
    $stT = $pdo->prepare('SELECT * FROM test_case WHERE bai_tap_id = ? AND la_test_mau = 1 ORDER BY thu_tu ASC');
    $stT->execute([(int) $problem['id']]);
    $sampleTests = $stT->fetchAll();

    $stS = $pdo->prepare('SELECT * FROM bai_nop WHERE nguoi_dung_id = ? AND bai_tap_id = ? ORDER BY created_at DESC LIMIT 5');
    $stS->execute([$uid, (int) $problem['id']]);
    $mySubmissions = $stS->fetchAll();
}

$allProblems = $pdo->query('SELECT id, ma_bai_tap, nhom_kien_thuc, ten_bai_tap, muc_do, xp_thuong FROM bai_tap WHERE is_active = 1 ORDER BY id ASC')->fetchAll();

$pageTitle = 'ALGO CODING ARENA – Thực hành lập trình';
$activeNav = 'thuc_hanh';
$hideRightRail = true;
$hideAiBubble = (bool) $problem; // Ẩn bong bóng AI trong lúc làm bài Coding Arena chưa nộp
$extraCss = [
    'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.css',
    'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/theme/dracula.min.css',
];
$extraJs = [
    'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/clike/clike.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/python/python.min.js',
];
include __DIR__ . '/../../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
  <div>
    <span class="aq-badge badge-purple"><i class="fa-solid fa-terminal"></i> ALGO CODING ARENA</span>
    <h1 style="margin:6px 0 2px;font-size:22px;font-weight:800;">Thực hành lập trình &amp; Chấm Test Case tự động</h1>
    <div style="font-size:13px;color:var(--text-secondary);">Chọn nhóm kiến thức để nhận bài ngẫu nhiên, viết lời giải C++/Python/Java trong trình soạn thảo IDE.</div>
  </div>
  <?php if ($problem): ?>
    <a href="<?= e(url('pages/thuc_hanh/index.php')) ?>" class="btn btn-outline"><i class="fa-solid fa-grid-2"></i> Đổi nhóm kiến thức</a>
  <?php endif; ?>
</div>

<?php if (!runner_san_sang()): ?>
  <div class="alert alert-warning" style="margin-bottom:18px;">
    <i class="fa-solid fa-shield-halved"></i>
    <div>
      <strong>Lưu ý Sandbox Runner:</strong> Hệ thống không thực thi mã nguồn trực tiếp trên máy chủ PHP để đảm bảo bảo mật. Hiện tại <code>RUNNER_API_URL</code> trong <code>config/env.local.php</code> chưa được cấu hình (có thể điền API Piston hoặc Judge0). Bạn vẫn có thể soạn code và lưu cấu hình bất cứ lúc nào để kích hoạt chấm test case thực tế.
    </div>
  </div>
<?php endif; ?>

<?php if (!$problem): ?>
  <div class="aq-card" style="margin-bottom:20px;">
    <h2 class="aq-card-title" style="margin-bottom:14px;">Chọn nhóm kiến thức cần thực hành (Nhận bài ngẫu nhiên)</h2>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(175px,1fr));gap:12px;">
      <?php foreach ($groups as $g): ?>
        <a href="<?= e(url('pages/thuc_hanh/index.php?nhom=' . urlencode($g))) ?>" class="aq-card aq-card-hover" style="text-align:center;padding:18px 12px;background:var(--bg-elevated);color:var(--text-primary);">
          <i class="fa-solid fa-code" style="font-size:20px;color:var(--accent-primary);margin-bottom:8px;"></i>
          <div style="font-weight:700;font-size:14.5px;"><?= e($g) ?></div>
          <div style="font-size:12px;color:var(--text-muted);margin-top:3px;">Lấy bài ngẫu nhiên</div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:12px;">Ngân hàng bài tập thực hành</h2>
    <div class="table-wrap">
      <table class="aq-table">
        <thead><tr><th>Mã bài</th><th>Tên bài tập</th><th>Nhóm kiến thức</th><th>Mức độ</th><th>XP</th><th>Thao tác</th></tr></thead>
        <tbody>
          <?php foreach ($allProblems as $p): ?>
            <tr>
              <td><code><?= e($p['ma_bai_tap']) ?></code></td>
              <td><strong><?= e($p['ten_bai_tap']) ?></strong></td>
              <td><span class="aq-badge badge-info"><?= e($p['nhom_kien_thuc']) ?></span></td>
              <td><span class="aq-badge <?= $p['muc_do'] === 'kho' ? 'badge-danger' : ($p['muc_do'] === 'trung_binh' ? 'badge-warning' : 'badge-success') ?>"><?= e($p['muc_do']) ?></span></td>
              <td>+<?= (int) $p['xp_thuong'] ?> XP</td>
              <td><a href="<?= e(url('pages/thuc_hanh/index.php?id=' . (int) $p['id'])) ?>" class="btn btn-sm btn-primary">Giải bài</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php else:
    $examples = json_decode((string) $problem['vi_du_json'], true) ?: [];
?>
  <div style="display:grid;grid-template-columns:1fr 1.2fr;gap:18px;align-items:start;">
    <!-- Đề bài bên trái -->
    <div class="aq-card">
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
        <span class="aq-badge badge-info"><?= e($problem['ma_bai_tap']) ?></span>
        <span class="aq-badge badge-purple"><?= e($problem['nhom_kien_thuc']) ?></span>
        <span class="aq-badge"><?= e($problem['muc_do']) ?></span>
        <span class="aq-badge badge-success">+<?= (int) $problem['xp_thuong'] ?> XP</span>
      </div>
      <h2 style="margin:0 0 10px;font-size:20px;"><?= e($problem['ten_bai_tap']) ?></h2>
      <p style="font-size:14.5px;color:var(--text-secondary);"><?= nl2br(e($problem['mo_ta'])) ?></p>

      <h4 style="margin:14px 0 6px;">Đầu vào (Input)</h4>
      <p style="margin:0;font-size:13.5px;color:var(--text-secondary);"><?= nl2br(e($problem['dau_vao'])) ?></p>

      <h4 style="margin:14px 0 6px;">Đầu ra (Output)</h4>
      <p style="margin:0;font-size:13.5px;color:var(--text-secondary);"><?= nl2br(e($problem['dau_ra'])) ?></p>

      <h4 style="margin:14px 0 6px;">Ràng buộc</h4>
      <p style="margin:0;font-size:13.5px;"><code><?= e($problem['rang_buoc']) ?></code></p>

      <h4 style="margin:14px 0 8px;">Ví dụ &amp; Test case mẫu</h4>
      <?php foreach ($examples as $ex): ?>
        <div style="padding:10px 12px;border-radius:10px;background:var(--bg-elevated);border:1px solid var(--border-color);margin-bottom:8px;font-size:13px;">
          <div><strong>Input:</strong><pre style="margin:4px 0 8px;padding:8px;"><?= e($ex['input'] ?? '') ?></pre></div>
          <div><strong>Output:</strong><pre style="margin:4px 0 4px;padding:8px;"><?= e($ex['output'] ?? '') ?></pre></div>
          <?php if (!empty($ex['explain'])): ?><div style="color:var(--text-muted);"><?= e($ex['explain']) ?></div><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- IDE CodeMirror & Kết quả nộp bài bên phải -->
    <div>
      <div class="aq-card" style="margin-bottom:16px;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:10px;flex-wrap:wrap;">
          <select id="arenaLang" class="form-select" style="width:auto;">
            <option value="cpp">C++ (G++ 17)</option>
            <option value="python">Python 3</option>
            <option value="java">Java 15</option>
          </select>
          <button type="button" class="btn btn-success" id="submitCodeBtn">
            <i class="fa-solid fa-play"></i> Nộp bài &amp; Chấm Test Case
          </button>
        </div>

        <textarea id="arenaEditor"><?= e($problem['code_khung_cpp']) ?></textarea>
      </div>

      <div id="arenaResultBox" class="aq-card" style="display:none;margin-bottom:16px;"></div>

      <div class="aq-card">
        <h3 class="aq-card-title" style="margin-bottom:10px;">Lịch sử nộp bài của bạn</h3>
        <?php if (!$mySubmissions): ?>
          <p style="color:var(--text-muted);font-size:13px;margin:0;">Chưa có lần nộp bài nào cho bài tập này.</p>
        <?php else: ?>
          <div class="table-wrap">
            <table class="aq-table">
              <thead><tr><th>Ngôn ngữ</th><th>Trạng thái</th><th>Test đạt</th><th>Điểm</th><th>Thời gian</th></tr></thead>
              <tbody>
                <?php foreach ($mySubmissions as $sub): ?>
                  <tr>
                    <td><code><?= strtoupper(e($sub['ngon_ngu'])) ?></code></td>
                    <td><span class="aq-badge <?= $sub['trang_thai'] === 'dat' ? 'badge-success' : 'badge-warning' ?>"><?= e($sub['trang_thai']) ?></span></td>
                    <td><?= (int) $sub['so_test_dat'] ?> / <?= (int) $sub['tong_test'] ?></td>
                    <td><strong><?= number_format((float) $sub['diem_so'], 0) ?></strong></td>
                    <td><?= e(thoi_gian_tuong_doi($sub['created_at'])) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <script>
  const starterCodes = {
    cpp: <?= json_encode($problem['code_khung_cpp']) ?>,
    python: <?= json_encode($problem['code_khung_python']) ?>,
    java: <?= json_encode($problem['code_khung_java']) ?>
  };

  let cmEditor = null;
  document.addEventListener('DOMContentLoaded', () => {
    const ta = document.getElementById('arenaEditor');
    if (typeof CodeMirror !== 'undefined' && ta) {
      cmEditor = CodeMirror.fromTextArea(ta, {
        lineNumbers: true,
        theme: 'dracula',
        mode: 'text/x-c++src',
        indentUnit: 4,
        tabSize: 4
      });
      cmEditor.setSize('100%', '340px');
    }

    window.getArenaCode = () => cmEditor ? cmEditor.getValue() : ta.value;

    document.getElementById('arenaLang')?.addEventListener('change', (e) => {
      const lang = e.target.value;
      if (cmEditor) {
        cmEditor.setOption('mode', lang === 'python' ? 'python' : (lang === 'java' ? 'text/x-java' : 'text/x-c++src'));
        cmEditor.setValue(starterCodes[lang] || '');
      }
    });

    document.getElementById('submitCodeBtn')?.addEventListener('click', async () => {
      const btn = document.getElementById('submitCodeBtn');
      const box = document.getElementById('arenaResultBox');
      btn.disabled = true;
      box.style.display = 'block';
      box.innerHTML = '<div class="alert alert-info" style="margin:0;">Đang gửi mã nguồn tới Sandbox Runner &amp; đối chiếu Test Case...</div>';

      try {
        const res = await AlgoQuest.postJson('api/practice/submit.php', {
          bai_tap_id: <?= (int) $problem['id'] ?>,
          ngon_ngu: document.getElementById('arenaLang').value,
          ma_nguon: window.getArenaCode()
        });

        if (!res.ok) {
          box.innerHTML = `<div class="alert alert-error" style="margin:0;">${res.message}</div>`;
          return;
        }

        const testsHtml = (res.tests || []).map((t, i) => `
          <div style="padding:8px 10px;border-radius:8px;background:var(--bg-elevated);border:1px solid ${t.pass ? 'rgba(16,185,129,0.4)' : 'rgba(239,68,68,0.4)'};margin-bottom:6px;font-size:13px;">
            <div style="display:flex;justify-content:space-between;">
              <strong>Test Case #${i + 1}</strong>
              <span class="aq-badge ${t.pass ? 'badge-success' : 'badge-danger'}">${t.pass ? 'PASS' : 'FAIL'} (${t.time_ms} ms)</span>
            </div>
            ${t.error ? `<pre style="margin:6px 0 0;color:#fca5a5;">${t.error}</pre>` : ''}
          </div>
        `).join('');

        box.innerHTML = `
          <h3 class="aq-card-title" style="margin-bottom:10px;">Kết quả chấm bài: ${res.so_test_dat}/${res.tong_test} Test Case &bull; Điểm: ${res.diem_so}/100</h3>
          ${res.runner_warning ? `<div class="alert alert-warning">${res.runner_warning}</div>` : ''}
          ${testsHtml}
          ${res.ai_feedback ? `<div style="margin-top:12px;padding:12px;border-radius:10px;background:rgba(168,85,247,0.1);border:1px solid rgba(168,85,247,0.35);">
            <strong><i class="fa-solid fa-robot"></i> Nhận xét của Gemini AI:</strong>
            <div style="margin-top:6px;white-space:pre-wrap;font-size:13.5px;">${res.ai_feedback}</div>
          </div>` : ''}
        `;
      } catch (err) {
        box.innerHTML = '<div class="alert alert-error" style="margin:0;">Lỗi kết nối máy chủ khi chấm bài.</div>';
      } finally {
        btn.disabled = false;
      }
    });
  });
  </script>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
