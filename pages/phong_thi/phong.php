<?php
/**
 * Phòng thi đấu nhiều người (Waiting Room -> Live Exam -> Leaderboard).
 * Đồng bộ trạng thái và đồng hồ qua AJAX Polling theo thời gian máy chủ.
 */
require_once __DIR__ . '/../../core/permission.php';

$currentUser = require_login();
$pdo = get_db();
$uid = (int) $currentUser['id'];
$maPhong = strtoupper(trim((string) ($_GET['ma'] ?? '')));

$stmt = $pdo->prepare('
    SELECT pt.*, nd.ho_ten AS ten_chu_phong
    FROM phong_thi pt
    INNER JOIN nguoi_dung nd ON nd.id = pt.chu_phong_id
    WHERE pt.ma_phong = ? LIMIT 1
');
$stmt->execute([$maPhong]);
$room = $stmt->fetch();

if (!$room) {
    set_flash('error', 'Không tìm thấy phòng thi đấu.');
    redirect('pages/phong_thi/index.php');
}

$roomId = (int) $room['id'];
$memStmt = $pdo->prepare('SELECT * FROM thanh_vien_phong WHERE phong_thi_id = ? AND nguoi_dung_id = ? LIMIT 1');
$memStmt->execute([$roomId, $uid]);
$member = $memStmt->fetch();

if (!$member) {
    set_flash('warning', 'Bạn chưa tham gia phòng này (hoặc phòng đã bắt đầu thi).');
    redirect('pages/phong_thi/index.php');
}

$isHost = ((int) $room['chu_phong_id'] === $uid);

// Lấy câu hỏi của đề thi thuộc phòng
$qStmt = $pdo->prepare('
    SELECT ch.* FROM cau_hoi ch
    INNER JOIN de_thi_cau_hoi dtch ON dtch.cau_hoi_id = ch.id
    WHERE dtch.de_thi_id = ?
    ORDER BY dtch.thu_tu ASC
');
$qStmt->execute([(int) $room['de_thi_id']]);
$questions = $qStmt->fetchAll();

$ansMap = [];
if ($questions) {
    $qIds = array_column($questions, 'id');
    $inMarks = implode(',', array_fill(0, count($qIds), '?'));
    $aStmt = $pdo->prepare("SELECT id, cau_hoi_id, noi_dung FROM dap_an WHERE cau_hoi_id IN ($inMarks) ORDER BY thu_tu ASC");
    $aStmt->execute($qIds);
    foreach ($aStmt->fetchAll() as $a) {
        $ansMap[(int) $a['cau_hoi_id']][] = $a;
    }
}

$pageTitle = 'Phòng thi ' . $room['ma_phong'] . ' – AlgoQuest';
$activeNav = 'phong_thi';
$hideRightRail = true;
$hideAiBubble = ($room['trang_thai'] === 'dang_thi' && !(int) $member['da_nop_bai']);
include __DIR__ . '/../../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
  <div>
    <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
      <span class="aq-badge badge-info">Mã phòng: <strong id="roomCodeText"><?= e($room['ma_phong']) ?></strong></span>
      <button type="button" class="btn btn-sm btn-outline" onclick="navigator.clipboard.writeText('<?= e($room['ma_phong']) ?>');this.innerText='Đã chép mã!';">Sao chép mã</button>
      <span class="aq-badge badge-warning" id="roomStatusBadge"><?= e($room['trang_thai']) ?></span>
    </div>
    <h1 style="margin:0;font-size:21px;font-weight:800;"><?= e($room['ten_phong']) ?></h1>
    <div style="font-size:13px;color:var(--text-secondary);">Chủ phòng: <?= e($room['ten_chu_phong']) ?> &bull; <?= (int) $room['so_cau_hoi'] ?> câu &bull; <?= (int) $room['thoi_gian_phut'] ?> phút</div>
  </div>

  <div style="display:flex;align-items:center;gap:12px;">
    <div class="stat-pill" id="roomTimerPill" style="display:none;color:var(--accent-warning);border-color:var(--accent-warning);font-size:16px;">
      <i class="fa-regular fa-clock"></i> <span id="roomTimerVal">--:--</span>
    </div>
    <?php if ($isHost && $room['trang_thai'] === 'cho'): ?>
      <button type="button" class="btn btn-success" id="hostStartBtn">
        <i class="fa-solid fa-play"></i> Bắt đầu thi đấu
      </button>
    <?php endif; ?>
  </div>
</div>

<div class="grid-3" style="grid-template-columns:2fr 1fr;gap:20px;">
  <!-- Khu vực chính: Phòng chờ / Làm bài / BXH kết thúc -->
  <div>
    <div id="waitingPane" class="aq-card" style="<?= $room['trang_thai'] === 'cho' ? '' : 'display:none;' ?>text-align:center;padding:36px 20px;">
      <i class="fa-solid fa-hourglass-half" style="font-size:38px;color:var(--accent-primary);margin-bottom:12px;"></i>
      <h2 style="margin:0 0 8px;">Đang ở phòng chờ...</h2>
      <p style="color:var(--text-secondary);">Chia sẻ mã phòng <strong style="font-size:18px;color:var(--accent-primary);"><?= e($room['ma_phong']) ?></strong> cho bạn bè. Khi chủ phòng nhấn <strong>Bắt đầu</strong>, tất cả người chơi sẽ làm bài cùng lúc!</p>
    </div>

    <div id="examPane" style="<?= ($room['trang_thai'] === 'dang_thi' && !(int) $member['da_nop_bai']) ? '' : 'display:none;' ?>">
      <form id="roomQuizForm">
        <?php foreach ($questions as $idx => $q):
            $qid = (int) $q['id'];
            $isMulti = ($q['loai_cau_hoi'] === 'nhieu_dap_an');
            $opts = $ansMap[$qid] ?? [];
        ?>
          <div class="aq-card" style="margin-bottom:14px;">
            <div style="margin-bottom:8px;">
              <span class="aq-badge badge-info">Câu <?= $idx + 1 ?></span>
              <?php if ($isMulti): ?><span class="aq-badge badge-warning">Nhiều đáp án</span><?php endif; ?>
            </div>
            <div style="font-weight:600;margin-bottom:10px;"><?= e($q['noi_dung']) ?></div>
            <?php if (!empty($q['doan_ma_nguon'])): ?><pre style="margin-bottom:10px;"><?= e($q['doan_ma_nguon']) ?></pre><?php endif; ?>
            <div style="display:flex;flex-direction:column;gap:7px;">
              <?php foreach ($opts as $opt): ?>
                <label style="display:flex;gap:10px;align-items:center;padding:9px 12px;border-radius:9px;background:var(--bg-elevated);border:1px solid var(--border-color);cursor:pointer;">
                  <input type="<?= $isMulti ? 'checkbox' : 'radio' ?>" name="answers[<?= $qid ?>]<?= $isMulti ? '[]' : '' ?>" value="<?= (int) $opt['id'] ?>">
                  <span><?= e($opt['noi_dung']) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-primary" style="width:100%;padding:12px;">
          <i class="fa-solid fa-paper-plane"></i> Nộp bài thi đấu
        </button>
      </form>
    </div>

    <div id="resultPane" class="aq-card" style="<?= ($room['trang_thai'] === 'ket_thuc' || (int) $member['da_nop_bai']) ? '' : 'display:none;' ?>">
      <h2 class="aq-card-title" style="margin-bottom:14px;"><i class="fa-solid fa-ranking-star" style="color:#fbbf24;"></i> Bảng xếp hạng phòng thi</h2>
      <div class="table-wrap">
        <table class="aq-table">
          <thead><tr><th>Hạng</th><th>Người chơi</th><th>Trạng thái</th><th>Đúng / Sai</th><th>Điểm</th><th>Thời gian</th></tr></thead>
          <tbody id="roomResultBody"></tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Danh sách người chơi trực tuyến -->
  <div class="aq-card" style="height:fit-content;">
    <h3 class="aq-card-title" style="margin-bottom:12px;"><i class="fa-solid fa-users" style="color:var(--accent-primary);"></i> Người tham gia (<span id="playerCount">0</span>)</h3>
    <div id="playersList" style="display:flex;flex-direction:column;gap:8px;"></div>
  </div>
</div>

<script>
(function () {
  const roomId = <?= $roomId ?>;
  let roomSubmitted = <?= (int) $member['da_nop_bai'] === 1 ? 'true' : 'false' ?>;
  let lastStatus = <?= json_encode($room['trang_thai']) ?>;

  async function pollState() {
    try {
      const res = await fetch(AlgoQuest.url('api/room/state.php?room_id=' + roomId));
      const data = await res.json();
      if (!data.ok) return;

      const r = data.room;
      document.getElementById('roomStatusBadge').textContent =
        r.trang_thai === 'cho' ? 'Đang chờ' : (r.trang_thai === 'dang_thi' ? 'Đang thi đấu' : 'Đã kết thúc');
      document.getElementById('playerCount').textContent = data.players.length;

      // Render danh sách người chơi
      document.getElementById('playersList').innerHTML = data.players.map(p => `
        <div style="display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:10px;background:var(--bg-elevated);">
          <img src="${AlgoQuest.url(p.anh_dai_dien)}" style="width:30px;height:30px;border-radius:50%;object-fit:cover;">
          <div style="flex:1;min-width:0;">
            <div style="font-weight:600;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${p.ho_ten}</div>
            <div style="font-size:11px;color:var(--text-muted);">Cấp ${p.cap_do}</div>
          </div>
          <span class="aq-badge ${p.da_nop_bai ? 'badge-success' : 'badge-info'}">${p.da_nop_bai ? 'Đã nộp' : (r.trang_thai === 'dang_thi' ? 'Đang làm' : 'Sẵn sàng')}</span>
        </div>
      `).join('');

      // Đồng hồ đếm ngược theo server
      const timerPill = document.getElementById('roomTimerPill');
      if (r.trang_thai === 'dang_thi' && r.seconds_left !== null) {
        timerPill.style.display = 'inline-flex';
        const sec = Math.max(0, Number(r.seconds_left));
        const m = String(Math.floor(sec / 60)).padStart(2, '0');
        const s = String(sec % 60).padStart(2, '0');
        document.getElementById('roomTimerVal').textContent = m + ':' + s;
        if (sec <= 0 && !roomSubmitted) {
          submitRoomQuiz(true);
        }
      } else {
        timerPill.style.display = 'none';
      }

      // Chuyển màn hình khi trạng thái đổi
      if (r.trang_thai === 'dang_thi' && lastStatus === 'cho' && !roomSubmitted) {
        location.reload(); // Tải lại để ẩn AI bubble đúng quy tắc thi đấu
        return;
      }

      document.getElementById('waitingPane').style.display = r.trang_thai === 'cho' ? 'block' : 'none';
      document.getElementById('examPane').style.display = (r.trang_thai === 'dang_thi' && !roomSubmitted) ? 'block' : 'none';
      document.getElementById('resultPane').style.display = (r.trang_thai === 'ket_thuc' || roomSubmitted) ? 'block' : 'none';

      // Render bảng xếp hạng phòng
      document.getElementById('roomResultBody').innerHTML = data.players.map((p, idx) => `
        <tr>
          <td><strong>#${p.thu_hang || (idx + 1)}</strong></td>
          <td>${p.ho_ten}</td>
          <td><span class="aq-badge">${p.da_nop_bai ? 'Đã nộp' : 'Đang làm'}</span></td>
          <td>${p.so_cau_dung} / ${p.so_cau_sai}</td>
          <td><strong style="color:var(--accent-primary);">${Number(p.diem_so).toFixed(1)}</strong></td>
          <td>${p.thoi_gian_hoan_thanh_giay}s</td>
        </tr>
      `).join('');

      lastStatus = r.trang_thai;
    } catch (e) {}
  }

  document.getElementById('hostStartBtn')?.addEventListener('click', async () => {
    const res = await AlgoQuest.postJson('api/room/start.php', { room_id: roomId });
    if (res.ok) location.reload();
    else alert(res.message || 'Không thể bắt đầu.');
  });

  async function submitRoomQuiz(auto) {
    if (roomSubmitted) return;
    if (!auto && !confirm('Xác nhận nộp bài thi đấu?')) return;
    roomSubmitted = true;

    const form = document.getElementById('roomQuizForm');
    const fd = new FormData(form);
    const answers = {};
    for (const [k, v] of fd.entries()) {
      const m = k.match(/^answers\[(\d+)\](\[\])?$/);
      if (m) {
        const qid = m[1];
        if (!answers[qid]) answers[qid] = [];
        answers[qid].push(Number(v));
      }
    }

    const res = await AlgoQuest.postJson('api/room/submit.php', { room_id: roomId, answers });
    if (res.ok) {
      await pollState();
    } else {
      alert(res.message || 'Lỗi nộp bài.');
    }
  }

  document.getElementById('roomQuizForm')?.addEventListener('submit', (e) => {
    e.preventDefault();
    submitRoomQuiz(false);
  });

  pollState();
  setInterval(pollState, 2500);
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
