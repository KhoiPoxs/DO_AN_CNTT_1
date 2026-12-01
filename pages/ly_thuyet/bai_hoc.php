<?php
/**
 * Trang chi tiết bài học lý thuyết:
 * Nội dung, ví dụ, ưu/nhược điểm, Big-O, mã nguồn mẫu, câu hỏi ôn tập, ghi chú cá nhân, yêu thích & hoàn thành (+XP).
 */
require_once __DIR__ . '/../../core/permission.php';

$currentUser = require_login();
$pdo = get_db();
$uid = (int) $currentUser['id'];
$baiId = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('
    SELECT bh.*, ch.ten_chuong, ch.ma_chuong, ch.thu_tu AS thu_tu_chuong
    FROM bai_hoc bh
    INNER JOIN chuong_hoc ch ON ch.id = bh.chuong_id
    WHERE bh.id = ? AND bh.is_active = 1
    LIMIT 1
');
$stmt->execute([$baiId]);
$lesson = $stmt->fetch();

if (!$lesson) {
    set_flash('error', 'Không tìm thấy bài học.');
    redirect('pages/ly_thuyet/index.php');
}

// Kiểm tra quyền mở khóa chương chứa bài học
$chapters = lay_trang_thai_chuong_nguoi_dung($pdo, $uid, is_admin($currentUser));
$unlocked = false;
foreach ($chapters as $ch) {
    if ((int) $ch['id'] === (int) $lesson['chuong_id'] && $ch['da_mo_khoa']) {
        $unlocked = true;
        break;
    }
}
if (!$unlocked) {
    set_flash('warning', 'Chương chứa bài học này chưa được mở khóa.');
    redirect('pages/ly_thuyet/index.php');
}

// Ghi nhận lần truy cập bài học
$pdo->prepare('
    INSERT INTO tien_do_hoc (nguoi_dung_id, chuong_id, bai_hoc_id, lan_cuoi_truy_cap)
    VALUES (?, ?, ?, NOW())
    ON DUPLICATE KEY UPDATE lan_cuoi_truy_cap = NOW()
')->execute([$uid, (int) $lesson['chuong_id'], $baiId]);

$tdStmt = $pdo->prepare('SELECT * FROM tien_do_hoc WHERE nguoi_dung_id = ? AND bai_hoc_id = ? LIMIT 1');
$tdStmt->execute([$uid, $baiId]);
$progress = $tdStmt->fetch() ?: ['da_hoan_thanh' => 0, 'yeu_thich' => 0, 'ghi_chu_ca_nhan' => ''];

// Bài trước & bài tiếp theo trong chương
$siblings = $pdo->prepare('SELECT id, tieu_de, thu_tu FROM bai_hoc WHERE chuong_id = ? AND is_active = 1 ORDER BY thu_tu ASC');
$siblings->execute([(int) $lesson['chuong_id']]);
$sibList = $siblings->fetchAll();
$prevLesson = null;
$nextLesson = null;
foreach ($sibList as $idx => $s) {
    if ((int) $s['id'] === $baiId) {
        $prevLesson = $sibList[$idx - 1] ?? null;
        $nextLesson = $sibList[$idx + 1] ?? null;
        break;
    }
}

$refs = $pdo->prepare('SELECT * FROM tai_lieu_tham_khao WHERE chuong_id = ?');
$refs->execute([(int) $lesson['chuong_id']]);
$references = $refs->fetchAll();

$reviewQs = json_decode((string) $lesson['cau_hoi_on_tap_json'], true) ?: [];

$pageTitle = $lesson['tieu_de'] . ' – AlgoQuest';
$activeNav = 'ly_thuyet';
$aiContext = [
    'page' => 'Bài học: ' . $lesson['tieu_de'],
    'chuong_id' => (int) $lesson['chuong_id'],
    'bai_hoc_id' => $baiId,
];
include __DIR__ . '/../../includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
  <a href="<?= e(url('pages/ly_thuyet/chuong.php?id=' . (int) $lesson['chuong_id'])) ?>" style="font-size:13.5px;">
    <i class="fa-solid fa-arrow-left"></i> <?= e($lesson['ma_chuong']) ?>: <?= e($lesson['ten_chuong']) ?>
  </a>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <button type="button" class="btn btn-sm btn-outline" id="favBtn" data-bai-id="<?= $baiId ?>">
      <i class="<?= (int) $progress['yeu_thich'] ? 'fa-solid' : 'fa-regular' ?> fa-star" style="color:#fbbf24;"></i>
      <span><?= (int) $progress['yeu_thich'] ? 'Đã yêu thích' : 'Yêu thích' ?></span>
    </button>
    <button type="button" class="btn btn-sm btn-outline" data-ask-ai="Hãy tóm tắt ngắn gọn và cho ví dụ dễ hiểu về bài học: <?= e($lesson['tieu_de']) ?>">
      <i class="fa-solid fa-robot" style="color:var(--accent-primary);"></i> Hỏi AI về bài này
    </button>
    <button type="button" class="btn btn-sm <?= (int) $progress['da_hoan_thanh'] ? 'btn-success' : 'btn-primary' ?>" id="completeBtn" data-bai-id="<?= $baiId ?>">
      <i class="fa-solid fa-circle-check"></i>
      <span><?= (int) $progress['da_hoan_thanh'] ? 'Đã hoàn thành' : 'Đánh dấu hoàn thành (+' . (int) $lesson['xp_thuong'] . ' XP)' ?></span>
    </button>
  </div>
</div>

<div class="aq-card" style="margin-bottom:20px;">
  <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;flex-wrap:wrap;">
    <span class="aq-badge badge-info"><?= e($lesson['ma_bai']) ?></span>
    <span class="aq-badge"><i class="fa-regular fa-clock"></i> <?= (int) $lesson['thoi_gian_doc_phut'] ?> phút đọc</span>
    <span class="aq-badge badge-purple">+<?= (int) $lesson['xp_thuong'] ?> XP</span>
  </div>
  <h1 style="margin:0 0 8px;font-size:26px;font-weight:800;"><?= e($lesson['tieu_de']) ?></h1>
  <p style="margin:0 0 18px;color:var(--text-secondary);font-size:15px;"><?= e($lesson['tom_tat']) ?></p>

  <?php if (!empty($lesson['hinh_anh_url'])): ?>
    <div style="margin-bottom:18px;text-align:center;">
      <img src="<?= e($lesson['hinh_anh_url']) ?>" alt="<?= e($lesson['tieu_de']) ?>" style="max-width:100%;border-radius:12px;border:1px solid var(--border-color);">
    </div>
  <?php endif; ?>

  <div class="lesson-prose" style="line-height:1.75;font-size:15px;">
    <?= $lesson['noi_dung_ly_thuyet'] ?>
  </div>
</div>

<div class="grid-2" style="margin-bottom:20px;">
  <div class="aq-card">
    <h3 class="aq-card-title" style="margin-bottom:10px;"><i class="fa-solid fa-lightbulb" style="color:var(--accent-warning);"></i> Ví dụ minh họa</h3>
    <div><?= $lesson['vi_du_minh_hoa'] ?: '<p class="text-muted">Đang cập nhật.</p>' ?></div>
  </div>
  <div class="aq-card">
    <h3 class="aq-card-title" style="margin-bottom:10px;"><i class="fa-solid fa-scale-balanced" style="color:var(--accent-success);"></i> Ưu điểm &amp; Nhược điểm</h3>
    <div><?= $lesson['uu_nhuoc_diem'] ?: '<p class="text-muted">Đang cập nhật.</p>' ?></div>
  </div>
</div>

<div class="grid-2" style="margin-bottom:20px;">
  <div class="aq-card">
    <div style="font-size:12px;color:var(--text-muted);font-weight:700;">ĐỘ PHỨC TẠP THỜI GIAN (TIME COMPLEXITY)</div>
    <div style="font-size:16px;font-weight:700;color:var(--accent-primary);margin-top:6px;">
      <i class="fa-solid fa-stopwatch"></i> <?= e($lesson['do_phuc_tap_thoi_gian']) ?>
    </div>
  </div>
  <div class="aq-card">
    <div style="font-size:12px;color:var(--text-muted);font-weight:700;">ĐỘ PHỨC TẠP BỘ NHỚ (SPACE COMPLEXITY)</div>
    <div style="font-size:16px;font-weight:700;color:var(--accent-purple);margin-top:6px;">
      <i class="fa-solid fa-memory"></i> <?= e($lesson['do_phuc_tap_bo_nho']) ?>
    </div>
  </div>
</div>

<?php if (!empty($lesson['ma_nguon_mau'])): ?>
<div class="aq-card" style="margin-bottom:20px;">
  <div class="aq-card-header">
    <h3 class="aq-card-title"><i class="fa-solid fa-code" style="color:var(--accent-primary);"></i> Ví dụ mã nguồn (<?= strtoupper(e($lesson['ngon_ngu_mau'])) ?>)</h3>
    <div style="display:flex;gap:8px;">
      <a href="<?= e(url('pages/truc_quan/index.php')) ?>" class="btn btn-sm btn-outline"><i class="fa-solid fa-wand-magic-sparkles"></i> Mở Trực quan hóa</a>
      <button type="button" class="btn btn-sm btn-outline" onclick="navigator.clipboard.writeText(document.getElementById('sampleCodeBox').innerText);this.innerText='Đã chép!';">Sao chép code</button>
    </div>
  </div>
  <pre id="sampleCodeBox" style="margin:0;"><?= e($lesson['ma_nguon_mau']) ?></pre>
</div>
<?php endif; ?>

<?php if ($reviewQs): ?>
<div class="aq-card" style="margin-bottom:20px;">
  <h3 class="aq-card-title" style="margin-bottom:12px;"><i class="fa-solid fa-circle-question" style="color:var(--accent-info);"></i> Câu hỏi ôn tập nhanh</h3>
  <div style="display:flex;flex-direction:column;gap:10px;">
    <?php foreach ($reviewQs as $i => $rq): ?>
      <details style="padding:12px 14px;border-radius:10px;background:var(--bg-elevated);border:1px solid var(--border-color);">
        <summary style="cursor:pointer;font-weight:600;">Câu <?= $i + 1 ?>: <?= e($rq['q'] ?? '') ?></summary>
        <div style="margin-top:8px;padding-top:8px;border-top:1px dashed var(--border-color);color:var(--accent-success);font-weight:600;">
          Đáp án gợi ý: <?= e($rq['a'] ?? '') ?>
        </div>
      </details>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<!-- Ghi chú cá nhân & Tài liệu tham khảo -->
<div class="grid-2" style="margin-bottom:20px;">
  <div class="aq-card">
    <div class="aq-card-header">
      <h3 class="aq-card-title"><i class="fa-solid fa-note-sticky" style="color:var(--accent-warning);"></i> Ghi chú cá nhân</h3>
      <span id="noteSaveStatus" style="font-size:12px;color:var(--accent-success);"></span>
    </div>
    <textarea id="personalNote" class="form-control" rows="5" placeholder="Viết tóm tắt công thức, lưu ý của riêng bạn cho bài học này..."><?= e($progress['ghi_chu_ca_nhan']) ?></textarea>
    <button type="button" class="btn btn-success btn-sm" id="saveNoteBtn" data-bai-id="<?= $baiId ?>" style="margin-top:10px;">
      <i class="fa-solid fa-floppy-disk"></i> Lưu ghi chú
    </button>
  </div>

  <div class="aq-card">
    <h3 class="aq-card-title" style="margin-bottom:12px;"><i class="fa-solid fa-book-bookmark" style="color:var(--accent-info);"></i> Tài liệu tham khảo chương</h3>
    <?php foreach ($references as $r): ?>
      <a href="<?= e($r['url_nguon']) ?>" target="_blank" rel="noopener noreferrer" style="display:flex;justify-content:space-between;align-items:center;padding:9px 0;border-bottom:1px solid var(--border-color);">
        <span><strong><?= e($r['ten_nguon']) ?>:</strong> <?= e($r['tieu_de']) ?></span>
        <i class="fa-solid fa-up-right-from-square" style="font-size:12px;"></i>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<!-- Điều hướng bài trước / sau -->
<div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;">
  <?php if ($prevLesson): ?>
    <a href="<?= e(url('pages/ly_thuyet/bai_hoc.php?id=' . (int) $prevLesson['id'])) ?>" class="btn btn-outline">
      <i class="fa-solid fa-chevron-left"></i> Bài trước: <?= e($prevLesson['tieu_de']) ?>
    </a>
  <?php else: ?>
    <span></span>
  <?php endif; ?>

  <?php if ($nextLesson): ?>
    <a href="<?= e(url('pages/ly_thuyet/bai_hoc.php?id=' . (int) $nextLesson['id'])) ?>" class="btn btn-primary">
      Bài tiếp: <?= e($nextLesson['tieu_de']) ?> <i class="fa-solid fa-chevron-right"></i>
    </a>
  <?php else: ?>
    <a href="<?= e(url('pages/ly_thuyet/chuong.php?id=' . (int) $lesson['chuong_id'])) ?>" class="btn btn-success">
      Hoàn tất chương &amp; Thi cuối chương <i class="fa-solid fa-award"></i>
    </a>
  <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const completeBtn = document.getElementById('completeBtn');
  if (completeBtn) {
    completeBtn.addEventListener('click', async () => {
      const res = await AlgoQuest.postJson('api/progress/lesson_complete.php', { bai_hoc_id: Number(completeBtn.dataset.baiId) });
      if (res.ok) {
        completeBtn.className = 'btn btn-sm btn-success';
        completeBtn.innerHTML = '<i class="fa-solid fa-circle-check"></i> <span>Đã hoàn thành</span>';
        await AlgoQuest.alert(res.message);
      } else {
        await AlgoQuest.alert(res.message || 'Không thể lưu tiến trình.');
      }
    });
  }

  const favBtn = document.getElementById('favBtn');
  if (favBtn) {
    favBtn.addEventListener('click', async () => {
      const res = await AlgoQuest.postJson('api/progress/favorite_toggle.php', { bai_hoc_id: Number(favBtn.dataset.baiId) });
      if (res.ok) {
        favBtn.innerHTML = res.yeu_thich
          ? '<i class="fa-solid fa-star" style="color:#fbbf24;"></i> <span>Đã yêu thích</span>'
          : '<i class="fa-regular fa-star" style="color:#fbbf24;"></i> <span>Yêu thích</span>';
      }
    });
  }

  const saveNoteBtn = document.getElementById('saveNoteBtn');
  if (saveNoteBtn) {
    saveNoteBtn.addEventListener('click', async () => {
      const note = document.getElementById('personalNote').value;
      const status = document.getElementById('noteSaveStatus');
      const res = await AlgoQuest.postJson('api/progress/note_save.php', { bai_hoc_id: Number(saveNoteBtn.dataset.baiId), ghi_chu: note });
      status.textContent = res.ok ? 'Đã lưu lúc ' + new Date().toLocaleTimeString() : (res.message || 'Lỗi');
    });
  }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
