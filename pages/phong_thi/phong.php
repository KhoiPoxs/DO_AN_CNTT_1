<?php
/**
 * Phòng thi đấu nhiều người (Waiting Room -> Live Exam -> Leaderboard & Lưu xem lại trận đấu).
 * Hỗ trợ vào thẳng phòng qua link mời, chủ phòng thêm/đuổi thành viên, đóng phòng và xem lại đáp án.
 */
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/../../api/room/_helper.php';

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

// Nếu mở trực tiếp liên kết mời khi phòng đang chờ -> tự động thêm vào phòng
if (!$member) {
    if ($room['trang_thai'] === 'cho') {
        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM thanh_vien_phong WHERE phong_thi_id = ?');
        $cntStmt->execute([$roomId]);
        if ((int) $cntStmt->fetchColumn() >= (int) $room['so_nguoi_toi_da']) {
            set_flash('error', 'Phòng thi đã đạt số lượng người chơi tối đa.');
            redirect('pages/phong_thi/index.php');
        }
        $pdo->prepare('INSERT IGNORE INTO thanh_vien_phong (phong_thi_id, nguoi_dung_id, trang_thai_nguoi_choi) VALUES (?, ?, "san_sang")')
            ->execute([$roomId, $uid]);
        $memStmt->execute([$roomId, $uid]);
        $member = $memStmt->fetch();
        set_flash('success', 'Bạn đã tham gia phòng thi ' . $room['ma_phong'] . ' qua liên kết mời.');
    } elseif ($room['trang_thai'] === 'da_dong') {
        set_flash('error', 'Phòng thi đấu này đã bị chủ phòng đóng.');
        redirect('pages/phong_thi/index.php');
    } else {
        set_flash('warning', 'Phòng thi đã bắt đầu hoặc đã kết thúc — bạn không thể tham gia muộn.');
        redirect('pages/phong_thi/index.php');
    }
}

$isHost = ((int) $room['chu_phong_id'] === $uid);
$inviteUrl = full_url('pages/phong_thi/phong.php?ma=' . urlencode($room['ma_phong']));
$statusMeta = aq_room_status_meta((string) $room['trang_thai']);
$canReviewMatch = ($room['trang_thai'] === 'ket_thuc') || ($room['trang_thai'] === 'da_dong' && (int) $member['da_nop_bai'] === 1);

// Lấy câu hỏi của đề thi thuộc phòng
$qStmt = $pdo->prepare('
    SELECT ch.* FROM cau_hoi ch
    INNER JOIN de_thi_cau_hoi dtch ON dtch.cau_hoi_id = ch.id
    WHERE dtch.de_thi_id = ?
    ORDER BY dtch.thu_tu ASC
');
$qStmt->execute([(int) $room['de_thi_id']]);
$questions = $qStmt->fetchAll();

// Chỉ lấy cờ đáp án đúng khi trận đấu đã kết thúc (tránh lộ đáp án khi đang thi)
$ansMap = [];
if ($questions) {
    $qIds = array_column($questions, 'id');
    $inMarks = implode(',', array_fill(0, count($qIds), '?'));
    $cols = $canReviewMatch ? 'id, cau_hoi_id, noi_dung, la_dap_an_dung' : 'id, cau_hoi_id, noi_dung';
    $aStmt = $pdo->prepare("SELECT $cols FROM dap_an WHERE cau_hoi_id IN ($inMarks) ORDER BY thu_tu ASC");
    $aStmt->execute($qIds);
    foreach ($aStmt->fetchAll() as $a) {
        $ansMap[(int) $a['cau_hoi_id']][] = $a;
    }
}

$userAnswersMap = [];
if (!empty($member['chi_tiet_tra_loi_json'])) {
    $decoded = json_decode((string) $member['chi_tiet_tra_loi_json'], true);
    if (is_array($decoded)) {
        foreach ($decoded as $qk => $vals) {
            $userAnswersMap[(int) $qk] = array_map('intval', (array) $vals);
        }
    }
}

$pageTitle = 'Phòng thi ' . $room['ma_phong'] . ' – AlgoQuest';
$activeNav = 'phong_thi';
$hideRightRail = true;
$hideAiBubble = ($room['trang_thai'] === 'dang_thi' && !(int) $member['da_nop_bai']);
include __DIR__ . '/../../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
  <div style="min-width:0;flex:1;">
    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
      <span class="aq-badge badge-info">Mã phòng: <strong id="roomCodeText"><?= e($room['ma_phong']) ?></strong></span>
      <span class="aq-badge <?= e($statusMeta['badge']) ?>" id="roomStatusBadge"><?= e($statusMeta['label']) ?></span>
      <button type="button" class="btn btn-sm btn-primary" id="copyInviteLinkBtn" data-copy-text="<?= e($inviteUrl) ?>">
        <i class="fa-solid fa-link"></i> Sao chép liên kết mời
      </button>
      <button type="button" class="btn btn-sm btn-outline" id="copyRoomCodeBtn" data-copy-text="<?= e($room['ma_phong']) ?>">
        <i class="fa-regular fa-copy"></i> Sao chép mã
      </button>
    </div>
    <h1 style="margin:0;font-size:21px;font-weight:800;"><?= e($room['ten_phong']) ?></h1>
    <div style="font-size:13px;color:var(--text-secondary);">Chủ phòng: <?= e($room['ten_chu_phong']) ?> &bull; <?= (int) $room['so_cau_hoi'] ?> câu &bull; <?= (int) $room['thoi_gian_phut'] ?> phút</div>
  </div>

  <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
    <div class="stat-pill" id="roomTimerPill" style="display:none;color:var(--accent-warning);font-size:16px;">
      <i class="fa-regular fa-clock"></i> <span id="roomTimerVal">--:--</span>
    </div>
    <?php if ($isHost && $room['trang_thai'] === 'cho'): ?>
      <button type="button" class="btn btn-success" id="hostStartBtn">
        <i class="fa-solid fa-play"></i> Bắt đầu thi đấu
      </button>
    <?php endif; ?>
    <?php if ($isHost && in_array($room['trang_thai'], ['cho', 'dang_thi'], true)): ?>
      <button type="button" class="btn btn-danger" id="hostCloseBtn">
        <i class="fa-solid fa-door-closed"></i> Đóng phòng
      </button>
    <?php endif; ?>
    <?php if (in_array($room['trang_thai'], ['ket_thuc', 'da_dong'], true)): ?>
      <a href="<?= e(url('pages/phong_thi/index.php')) ?>" class="btn btn-outline btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Sảnh phòng thi
      </a>
    <?php endif; ?>
  </div>
</div>

<div class="split-main">
  <!-- Khu vực chính: Phòng chờ / Đã đóng / Làm bài / BXH & Xem lại trận đấu -->
  <div style="display:flex;flex-direction:column;gap:16px;">
    <div id="waitingPane" class="aq-card" style="<?= $room['trang_thai'] === 'cho' ? '' : 'display:none;' ?>text-align:center;padding:30px 20px;">
      <i class="fa-solid fa-hourglass-half" style="font-size:36px;color:var(--accent-primary);margin-bottom:12px;"></i>
      <h2 style="margin:0 0 8px;">Đang ở phòng chờ...</h2>
      <p style="color:var(--text-secondary);margin:0 0 16px;">
        Gửi liên kết bên dưới cho bạn bè để mở vào thẳng phòng, hoặc dùng mã <strong style="color:var(--accent-primary);"><?= e($room['ma_phong']) ?></strong>. Khi chủ phòng nhấn <strong>Bắt đầu thi đấu</strong>, tất cả sẽ làm bài cùng lúc.
      </p>
      <div style="display:flex;gap:8px;max-width:560px;margin:0 auto;flex-wrap:wrap;">
        <input type="text" class="form-control" readonly value="<?= e($inviteUrl) ?>" onclick="this.select()" style="flex:1;min-width:200px;font-family:'JetBrains Mono',monospace;font-size:13px;">
        <button type="button" class="btn btn-primary" onclick="copyTextWithFeedback(<?= e(json_encode($inviteUrl, JSON_UNESCAPED_UNICODE)) ?>, this, 'Sao chép liên kết')">Sao chép liên kết</button>
      </div>
    </div>

    <div id="closedPane" class="aq-card" style="<?= $room['trang_thai'] === 'da_dong' ? '' : 'display:none;' ?>border-left:4px solid var(--accent-danger);">
      <h2 style="margin:0 0 6px;font-size:19px;"><i class="fa-solid fa-ban" style="color:var(--accent-danger);"></i> Phòng thi đấu đã đóng</h2>
      <p style="margin:0 0 14px;color:var(--text-secondary);font-size:14px;">Chủ phòng đã đóng phòng thi đấu này. Bạn có thể quay lại sảnh để tham gia hoặc tạo phòng mới.</p>
      <a href="<?= e(url('pages/phong_thi/index.php')) ?>" class="btn btn-primary btn-sm"><i class="fa-solid fa-arrow-left"></i> Quay lại Sảnh phòng thi</a>
    </div>

    <div id="examPane" style="<?= ($room['trang_thai'] === 'dang_thi' && !(int) $member['da_nop_bai']) ? '' : 'display:none;' ?>">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;gap:8px;flex-wrap:wrap;">
        <span class="aq-badge <?= $userAnswersMap ? 'badge-success' : '' ?>" id="roomDraftStatus">
          <i class="fa-solid fa-cloud-arrow-up"></i>
          <?= $userAnswersMap ? 'Đã khôi phục ' . count($userAnswersMap) . '/' . count($questions) . ' câu đã chọn' : 'Tự động lưu lựa chọn đa thiết bị' ?>
        </span>
      </div>
      <form id="roomQuizForm">
        <?php foreach ($questions as $idx => $q):
            $qid = (int) $q['id'];
            $isMulti = ($q['loai_cau_hoi'] === 'nhieu_dap_an');
            $opts = $ansMap[$qid] ?? [];
            $savedRoomSel = $userAnswersMap[$qid] ?? [];
        ?>
          <div class="aq-card room-question-card" id="room-q-<?= $idx + 1 ?>" data-qid="<?= $qid ?>" style="margin-bottom:14px;">
            <div style="margin-bottom:8px;">
              <span class="aq-badge badge-info">Câu <?= $idx + 1 ?></span>
              <?php if ($isMulti): ?><span class="aq-badge badge-warning">Nhiều đáp án</span><?php endif; ?>
            </div>
            <div style="font-weight:600;margin-bottom:10px;"><?= e($q['noi_dung']) ?></div>
            <?php if (!empty($q['doan_ma_nguon'])): ?><pre style="margin-bottom:10px;"><?= e($q['doan_ma_nguon']) ?></pre><?php endif; ?>
            <div style="display:flex;flex-direction:column;gap:7px;">
              <?php foreach ($opts as $opt):
                  $oid = (int) $opt['id'];
                  $isChecked = in_array($oid, $savedRoomSel, true);
              ?>
                <label class="quiz-option-label">
                  <input type="<?= $isMulti ? 'checkbox' : 'radio' ?>" name="answers[<?= $qid ?>]<?= $isMulti ? '[]' : '' ?>" value="<?= $oid ?>" <?= $isChecked ? 'checked' : '' ?>>
                  <span><?= e($opt['noi_dung']) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-success" style="width:100%;padding:12px;">
          <i class="fa-solid fa-paper-plane"></i> Nộp bài thi đấu
        </button>
      </form>
    </div>

    <div id="resultPane" class="aq-card" style="<?= ($room['trang_thai'] === 'ket_thuc' || (int) $member['da_nop_bai'] || ($room['trang_thai'] === 'da_dong' && !empty($room['bat_dau_luc']))) ? '' : 'display:none;' ?>">
      <div class="aq-card-header">
        <h2 class="aq-card-title"><i class="fa-solid fa-ranking-star" style="color:var(--accent-warning);"></i> Bảng xếp hạng trận đấu</h2>
        <?php if ((int) $member['da_nop_bai'] === 1): ?>
          <span class="aq-badge badge-success">Điểm của bạn: <?= number_format((float) $member['diem_so'], 1) ?> (<?= (int) $member['so_cau_dung'] ?>/<?= count($questions) ?> câu)</span>
        <?php endif; ?>
      </div>
      <div class="table-wrap">
        <table class="aq-table">
          <thead><tr><th>Hạng</th><th>Người chơi</th><th>Trạng thái</th><th>Đúng / Sai</th><th>Điểm</th><th>Thời gian</th></tr></thead>
          <tbody id="roomResultBody"></tbody>
        </table>
      </div>
    </div>

    <?php if ($canReviewMatch && $questions): ?>
      <div id="reviewPane" class="aq-card">
        <div class="aq-card-header">
          <h2 class="aq-card-title"><i class="fa-solid fa-book-open-reader" style="color:var(--accent-primary);"></i> Xem lại chi tiết trận đấu (<?= count($questions) ?> câu)</h2>
          <span class="aq-badge badge-info">Đã lưu kết quả</span>
        </div>
        <div style="display:flex;flex-direction:column;gap:14px;">
          <?php foreach ($questions as $idx => $q):
              $qid = (int) $q['id'];
              $opts = $ansMap[$qid] ?? [];
              $userSel = $userAnswersMap[$qid] ?? [];
              $correctIds = [];
              foreach ($opts as $o) {
                  if ((int) ($o['la_dap_an_dung'] ?? 0) === 1) {
                      $correctIds[] = (int) $o['id'];
                  }
              }
              sort($correctIds);
              $uSorted = array_values(array_unique($userSel));
              sort($uSorted);
              $hasAnswered = count($uSorted) > 0;
              $isCorrect = $hasAnswered && ($uSorted === $correctIds);
          ?>
            <div style="padding:14px;border-radius:var(--radius-md);background:var(--bg-elevated);border:1px solid <?= $isCorrect ? 'var(--accent-success)' : ($hasAnswered ? 'var(--accent-danger)' : 'var(--border-color)') ?>;">
              <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
                <strong>Câu <?= $idx + 1 ?>: <?= e($q['noi_dung']) ?></strong>
                <span class="aq-badge <?= $isCorrect ? 'badge-success' : ($hasAnswered ? 'badge-danger' : '') ?>">
                  <?= $isCorrect ? 'Chính xác' : ($hasAnswered ? 'Sai' : 'Chưa trả lời') ?>
                </span>
              </div>
              <?php if (!empty($q['doan_ma_nguon'])): ?>
                <pre style="margin-bottom:10px;"><?= e($q['doan_ma_nguon']) ?></pre>
              <?php endif; ?>
              <div style="display:flex;flex-direction:column;gap:6px;margin-bottom:10px;">
                <?php foreach ($opts as $opt):
                    $oid = (int) $opt['id'];
                    $isChosen = in_array($oid, $userSel, true);
                    $isTrue = (int) ($opt['la_dap_an_dung'] ?? 0) === 1;
                    $bg = $isTrue ? 'rgba(35, 165, 90, 0.16)' : ($isChosen ? 'rgba(218, 55, 60, 0.16)' : 'var(--bg-surface)');
                ?>
                  <div style="padding:8px 12px;border-radius:6px;background:<?= $bg ?>;font-size:13.5px;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;">
                    <span><?= e($opt['noi_dung']) ?></span>
                    <span>
                      <?= $isTrue ? '<strong style="color:var(--accent-success);">✓ Đáp án đúng</strong>' : ($isChosen ? '<strong style="color:var(--accent-danger);">✗ Bạn chọn</strong>' : '') ?>
                    </span>
                  </div>
                <?php endforeach; ?>
              </div>
              <div style="font-size:13px;color:var(--text-secondary);background:var(--bg-surface);padding:9px 12px;border-radius:6px;">
                <strong>Giải thích:</strong> <?= e($q['giai_thich']) ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <!-- Cột phải: Ô điều hướng câu hỏi (khi đang thi), Người tham gia & Công cụ thêm người chơi -->
  <div id="roomRightCol" class="room-right-sticky">
    <?php if ($questions): ?>
      <div id="roomNavAside" style="display:<?= ($room['trang_thai'] === 'dang_thi' && !(int) $member['da_nop_bai']) ? 'flex' : 'none' ?>;flex-direction:column;gap:12px;">
        <div class="aq-card quiz-nav-box">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:12px;">
            <strong style="font-size:14px;"><i class="fa-solid fa-table-cells" style="color:var(--accent-primary);"></i> Danh sách câu hỏi</strong>
            <span class="aq-badge badge-success" id="roomNavAnsweredCount"><?= count($userAnswersMap) ?>/<?= count($questions) ?></span>
          </div>
          <div class="quiz-nav-grid" id="roomNavGrid">
            <?php foreach ($questions as $idx => $q):
                $qid = (int) $q['id'];
                $isRoomAnswered = !empty($userAnswersMap[$qid]);
            ?>
              <button type="button"
                      class="quiz-nav-cell <?= $isRoomAnswered ? 'answered' : '' ?>"
                      data-qid="<?= $qid ?>"
                      data-qnum="<?= $idx + 1 ?>"
                      onclick="jumpToRoomQuestion(<?= $idx + 1 ?>)"
                      title="Đi tới câu <?= $idx + 1 ?>">
                <?= $idx + 1 ?>
              </button>
            <?php endforeach; ?>
          </div>
          <div class="quiz-nav-legend">
            <span><span class="quiz-legend-dot"></span>Chưa chọn</span>
            <span><span class="quiz-legend-dot answered"></span>Đã chọn</span>
          </div>
        </div>

        <div class="aq-card quiz-nav-timer-box">
          <div class="quiz-timer-label"><i class="fa-regular fa-clock"></i> Thời gian làm bài còn lại</div>
          <div id="roomSideTimerDisplay" class="quiz-timer-value">--:--</div>
        </div>
      </div>
    <?php endif; ?>

    <div class="aq-card">
      <h3 class="aq-card-title" style="margin-bottom:12px;">
        <i class="fa-solid fa-users" style="color:var(--accent-primary);"></i>
        Người tham gia (<span id="playerCount">0</span>/<?= (int) $room['so_nguoi_toi_da'] ?>)
      </h3>
      <div id="playersList" style="display:flex;flex-direction:column;gap:8px;"></div>
    </div>

    <?php if ($isHost && $room['trang_thai'] === 'cho'): ?>
      <div class="aq-card" id="hostAddMemberCard">
        <h3 class="aq-card-title" style="margin-bottom:10px;">
          <i class="fa-solid fa-user-plus" style="color:var(--accent-success);"></i> Thêm người chơi vào phòng
        </h3>
        <div style="display:flex;gap:8px;margin-bottom:10px;">
          <input type="text" id="inviteSearchInput" class="form-control" placeholder="Tìm tên hoặc username...">
          <button type="button" class="btn btn-outline btn-sm" id="inviteSearchBtn"><i class="fa-solid fa-magnifying-glass"></i></button>
        </div>
        <div id="inviteUsersList" style="display:flex;flex-direction:column;gap:8px;max-height:280px;overflow-y:auto;"></div>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
/** Sao chép chuỗi văn bản vào clipboard (có phương án dự phòng cho trình duyệt cũ) và hiển thị phản hồi trên nút. */
function copyTextWithFeedback(text, btn, defaultLabel) {
  const done = () => {
    const prev = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-check"></i> Đã sao chép!';
    setTimeout(() => { btn.innerHTML = defaultLabel || prev; }, 1600);
  };
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(text).then(done).catch(() => {
      const tmp = document.createElement('input');
      tmp.value = text;
      document.body.appendChild(tmp);
      tmp.select();
      document.execCommand('copy');
      tmp.remove();
      done();
    });
  } else {
    const tmp = document.createElement('input');
    tmp.value = text;
    document.body.appendChild(tmp);
    tmp.select();
    document.execCommand('copy');
    tmp.remove();
    done();
  }
}

(function () {
  const roomId = <?= $roomId ?>;
  const currentUserId = <?= $uid ?>;
  const isHost = <?= $isHost ? 'true' : 'false' ?>;
  let roomSubmitted = <?= (int) $member['da_nop_bai'] === 1 ? 'true' : 'false' ?>;
  let lastStatus = <?= json_encode($room['trang_thai']) ?>;
  let pollHandle = null;
  let roomRemainSeconds = null;
  const totalRoomQuestions = <?= count($questions) ?>;

  /** Thoát các ký tự HTML đặc biệt để chống XSS khi chèn chuỗi động vào innerHTML. */
  function escHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  document.getElementById('copyInviteLinkBtn')?.addEventListener('click', function () {
    copyTextWithFeedback(this.getAttribute('data-copy-text'), this, '<i class="fa-solid fa-link"></i> Sao chép liên kết mời');
  });
  document.getElementById('copyRoomCodeBtn')?.addEventListener('click', function () {
    copyTextWithFeedback(this.getAttribute('data-copy-text'), this, '<i class="fa-regular fa-copy"></i> Sao chép mã');
  });

  /** Cập nhật danh sách người tham gia (kèm nút đuổi cho chủ phòng) và bảng xếp hạng phòng thi. */
  function renderPlayers(players, status, hostId) {
    document.getElementById('playerCount').textContent = players.length;
    const canKick = isHost && (status === 'cho' || status === 'dang_thi');

    document.getElementById('playersList').innerHTML = players.map(p => {
      const pUid = Number(p.nguoi_dung_id);
      const isPlayerHost = pUid === Number(hostId);
      const statusText = Number(p.da_nop_bai) ? 'Đã nộp' : (status === 'dang_thi' ? 'Đang làm' : 'Sẵn sàng');
      const badgeCls = Number(p.da_nop_bai) ? 'badge-success' : 'badge-info';
      const kickBtn = (canKick && !isPlayerHost)
        ? `<button type="button" class="btn btn-sm btn-danger" onclick="kickRoomMember(${pUid}, ${JSON.stringify(p.ho_ten)})" title="Đuổi khỏi phòng"><i class="fa-solid fa-user-xmark"></i></button>`
        : '';

      return `
        <div style="display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:6px;background:var(--bg-elevated);">
          <img src="${AlgoQuest.url(p.anh_dai_dien)}" style="width:30px;height:30px;border-radius:50%;object-fit:cover;">
          <div style="flex:1;min-width:0;">
            <div style="font-weight:600;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
              ${escHtml(p.ho_ten)} ${isPlayerHost ? '<span class="aq-badge badge-warning" style="font-size:10px;">Chủ phòng</span>' : ''}
            </div>
            <div style="font-size:11px;color:var(--text-muted);">Cấp ${Number(p.cap_do)}</div>
          </div>
          <span class="aq-badge ${badgeCls}">${statusText}</span>
          ${kickBtn}
        </div>
      `;
    }).join('');

    document.getElementById('roomResultBody').innerHTML = players.map((p, idx) => `
      <tr>
        <td><strong>#${p.thu_hang || (idx + 1)}</strong></td>
        <td>${escHtml(p.ho_ten)}</td>
        <td><span class="aq-badge">${Number(p.da_nop_bai) ? 'Đã nộp' : (status === 'ket_thuc' || status === 'da_dong' ? 'Chưa nộp' : 'Đang làm')}</span></td>
        <td>${Number(p.so_cau_dung)} / ${Number(p.so_cau_sai)}</td>
        <td><strong style="color:var(--accent-primary);">${Number(p.diem_so).toFixed(1)}</strong></td>
        <td>${Number(p.thoi_gian_hoan_thanh_giay)}s</td>
      </tr>
    `).join('');
  }

  /** Định kỳ lấy trạng thái phòng, đồng hồ máy chủ, phát hiện bị đuổi hoặc chuyển trạng thái thi/kết thúc. */
  async function pollState() {
    try {
      const res = await fetch(AlgoQuest.url('api/room/state.php?room_id=' + roomId));
      const data = await res.json();
      if (!data.ok) return;

      if (data.kicked) {
        if (pollHandle) clearInterval(pollHandle);
        await AlgoQuest.alert('Bạn đã bị chủ phòng mời rời khỏi phòng thi đấu.');
        location.href = AlgoQuest.url('pages/phong_thi/index.php');
        return;
      }

      const r = data.room;
      const badgeEl = document.getElementById('roomStatusBadge');
      if (badgeEl) {
        badgeEl.textContent = r.trang_thai === 'cho' ? 'Đang chờ' : (r.trang_thai === 'dang_thi' ? 'Đang thi đấu' : (r.trang_thai === 'da_dong' ? 'Đã đóng' : 'Đã kết thúc'));
        badgeEl.className = 'aq-badge ' + (r.trang_thai === 'cho' ? 'badge-warning' : (r.trang_thai === 'dang_thi' ? 'badge-info' : (r.trang_thai === 'da_dong' ? 'badge-danger' : 'badge-success')));
      }

      renderPlayers(data.players || [], r.trang_thai, r.chu_phong_id);

      // Đồng hồ đếm ngược theo server
      const timerPill = document.getElementById('roomTimerPill');
      const sideTimerEl = document.getElementById('roomSideTimerDisplay');
      if (r.trang_thai === 'dang_thi' && r.seconds_left !== null) {
        timerPill.style.display = 'inline-flex';
        const sec = Math.max(0, Number(r.seconds_left));
        roomRemainSeconds = sec;
        const m = String(Math.floor(sec / 60)).padStart(2, '0');
        const s = String(sec % 60).padStart(2, '0');
        const timeText = m + ':' + s;
        document.getElementById('roomTimerVal').textContent = timeText;
        if (sideTimerEl) {
          sideTimerEl.textContent = timeText;
          sideTimerEl.classList.toggle('urgent', sec <= 60);
        }
        if (sec <= 0 && !roomSubmitted) {
          submitRoomQuiz(true);
        }
      } else {
        timerPill.style.display = 'none';
        roomRemainSeconds = null;
      }

      // Chuyển màn hình đầy đủ khi trạng thái chuyển sang đang thi, kết thúc hoặc đã đóng
      if ((r.trang_thai === 'dang_thi' && lastStatus === 'cho') ||
          (r.trang_thai === 'ket_thuc' && lastStatus !== 'ket_thuc') ||
          (r.trang_thai === 'da_dong' && lastStatus !== 'da_dong')) {
        location.reload();
        return;
      }

      document.getElementById('waitingPane').style.display = r.trang_thai === 'cho' ? 'block' : 'none';
      document.getElementById('closedPane').style.display = r.trang_thai === 'da_dong' ? 'block' : 'none';
      document.getElementById('examPane').style.display = (r.trang_thai === 'dang_thi' && !roomSubmitted) ? 'block' : 'none';
      const roomNavAside = document.getElementById('roomNavAside');
      if (roomNavAside) {
        roomNavAside.style.display = (r.trang_thai === 'dang_thi' && !roomSubmitted) ? 'flex' : 'none';
      }
      if (r.trang_thai === 'ket_thuc' || roomSubmitted) {
        document.getElementById('resultPane').style.display = 'block';
      }

      lastStatus = r.trang_thai;
    } catch (e) {}
  }

  /** Gửi yêu cầu đuổi thành viên được chọn khỏi phòng thi (chỉ chủ phòng). */
  window.kickRoomMember = async function (targetId, hoTen) {
    if (!(await AlgoQuest.confirm('Đuổi ' + hoTen + ' khỏi phòng thi?', { title: 'Đuổi thành viên', okText: 'Đuổi khỏi phòng', danger: true }))) return;
    const res = await AlgoQuest.postJson('api/room/manage.php', {
      action: 'kick_member',
      room_id: roomId,
      target_user_id: targetId
    });
    if (res.ok) {
      await pollState();
      loadInviteUsers();
    } else {
      await AlgoQuest.alert(res.message || 'Không thể đuổi người chơi.');
    }
  };

  /** Gửi yêu cầu thêm trực tiếp người dùng vào phòng thi đang chờ (chỉ chủ phòng). */
  window.addRoomMember = async function (targetId) {
    const res = await AlgoQuest.postJson('api/room/manage.php', {
      action: 'add_member',
      room_id: roomId,
      target_user_id: targetId
    });
    if (res.ok) {
      await pollState();
      loadInviteUsers();
    } else {
      await AlgoQuest.alert(res.message || 'Không thể thêm người chơi.');
    }
  };

  /** Tìm kiếm bạn bè và người dùng đang hoạt động để chủ phòng mời/thêm vào phòng. */
  async function loadInviteUsers() {
    const box = document.getElementById('inviteUsersList');
    if (!box) return;
    const q = (document.getElementById('inviteSearchInput')?.value || '').trim();
    try {
      const resp = await fetch(AlgoQuest.url('api/room/manage.php?action=search_users&room_id=' + roomId + '&q=' + encodeURIComponent(q)));
      const data = await resp.json();
      if (!data.ok) return;
      if (!data.users.length) {
        box.innerHTML = '<div style="font-size:12.5px;color:var(--text-muted);">Không tìm thấy người dùng phù hợp.</div>';
        return;
      }
      box.innerHTML = data.users.map(u => `
        <div style="display:flex;align-items:center;gap:8px;padding:8px;border-radius:6px;background:var(--bg-elevated);">
          <img src="${AlgoQuest.url(u.anh_dai_dien)}" style="width:28px;height:28px;border-radius:50%;object-fit:cover;">
          <div style="flex:1;min-width:0;">
            <div style="font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
              ${escHtml(u.ho_ten)} ${u.is_friend ? '<span class="aq-badge badge-info" style="font-size:10px;">Bạn bè</span>' : ''}
            </div>
            <div style="font-size:11px;color:var(--text-muted);">@${escHtml(u.ten_tai_khoan)} &bull; Cấp ${u.cap_do}</div>
          </div>
          ${u.in_room
            ? '<span class="aq-badge badge-success" style="font-size:11px;">Đã vào</span>'
            : `<button type="button" class="btn btn-sm btn-success" onclick="addRoomMember(${u.id})">+ Thêm</button>`}
        </div>
      `).join('');
    } catch (e) {}
  }

  let searchTimer = null;
  document.getElementById('inviteSearchInput')?.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadInviteUsers, 250);
  });
  document.getElementById('inviteSearchBtn')?.addEventListener('click', loadInviteUsers);
  if (isHost && lastStatus === 'cho') {
    loadInviteUsers();
  }

  document.getElementById('hostStartBtn')?.addEventListener('click', async () => {
    const res = await AlgoQuest.postJson('api/room/start.php', { room_id: roomId });
    if (res.ok) location.reload();
    else await AlgoQuest.alert(res.message || 'Không thể bắt đầu.');
  });

  document.getElementById('hostCloseBtn')?.addEventListener('click', async () => {
    if (!(await AlgoQuest.confirm('Xác nhận đóng phòng thi đấu này?', { title: 'Đóng phòng thi', okText: 'Đóng phòng', danger: true }))) return;
    const res = await AlgoQuest.postJson('api/room/manage.php', { action: 'close_room', room_id: roomId });
    if (res.ok) location.reload();
    else await AlgoQuest.alert(res.message || 'Không thể đóng phòng.');
  });

  /** Gom các lựa chọn hiện tại của thành viên trên biểu mẫu phòng thi. */
  function collectRoomAnswers() {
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
    return answers;
  }

  let roomDraftTimer = null;
  let roomDraftDirty = false;
  /** Lưu tạm các lựa chọn phòng thi lên máy chủ để khôi phục nếu người chơi đổi thiết bị hoặc tải lại trang. */
  async function saveRoomDraft(useKeepalive) {
    if (roomSubmitted || lastStatus !== 'dang_thi') return;
    roomDraftDirty = false;
    const statusEl = document.getElementById('roomDraftStatus');
    try {
      const res = await fetch(AlgoQuest.url('api/room/save_draft.php'), {
        method: 'POST',
        keepalive: !!useKeepalive,
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': window.AQ_CSRF_TOKEN || '',
        },
        body: JSON.stringify({
          csrf_token: window.AQ_CSRF_TOKEN || '',
          room_id: roomId,
          answers: collectRoomAnswers(),
        }),
      });
      if (!useKeepalive && statusEl) {
        const data = await res.json();
        if (data.ok) {
          statusEl.className = 'aq-badge badge-success';
          statusEl.innerHTML = '<i class="fa-solid fa-cloud-arrow-up"></i> Đã lưu ' + data.answered_count + ' câu (' + data.saved_at + ')';
        }
      }
    } catch (e) {}
  }

  /** Cập nhật trạng thái tô đậm các ô vuông câu hỏi trong phòng thi theo đáp án đang chọn. */
  function syncRoomNavCells() {
    const answers = collectRoomAnswers();
    const cells = document.querySelectorAll('#roomNavGrid .quiz-nav-cell');
    let answeredTotal = 0;
    cells.forEach((cell) => {
      const qid = cell.getAttribute('data-qid');
      const isAnswered = !!(qid && answers[qid] && answers[qid].length > 0);
      cell.classList.toggle('answered', isAnswered);
      if (isAnswered) answeredTotal++;
    });
    const countBadge = document.getElementById('roomNavAnsweredCount');
    if (countBadge) {
      countBadge.textContent = answeredTotal + '/' + totalRoomQuestions;
    }
  }

  /** Cuộn nhanh tới thẻ câu hỏi trong phòng thi và tô màu viền nổi bật câu hỏi đó khi bấm vào ô vuông. */
  window.jumpToRoomQuestion = function (qNum) {
    const card = document.getElementById('room-q-' + qNum);
    document.querySelectorAll('#roomNavGrid .quiz-nav-cell').forEach((c) => {
      c.classList.toggle('active', Number(c.getAttribute('data-qnum')) === Number(qNum));
    });
    document.querySelectorAll('.room-question-card.quiz-card-focus').forEach((el) => {
      el.classList.remove('quiz-card-focus');
    });
    if (card) {
      void card.offsetWidth;
      card.classList.add('quiz-card-focus');
      card.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  };

  /** Cập nhật đồng hồ đếm ngược từng giây giữa các lần đồng bộ với máy chủ phòng thi. */
  function tickRoomLocalTimer() {
    if (roomRemainSeconds === null || lastStatus !== 'dang_thi' || roomSubmitted) return;
    const sec = Math.max(0, roomRemainSeconds);
    const m = String(Math.floor(sec / 60)).padStart(2, '0');
    const s = String(sec % 60).padStart(2, '0');
    const timeText = m + ':' + s;
    const topEl = document.getElementById('roomTimerVal');
    const sideEl = document.getElementById('roomSideTimerDisplay');
    if (topEl) topEl.textContent = timeText;
    if (sideEl) {
      sideEl.textContent = timeText;
      sideEl.classList.toggle('urgent', sec <= 60);
    }
    if (sec <= 0) {
      submitRoomQuiz(true);
      return;
    }
    roomRemainSeconds--;
  }

  document.getElementById('roomQuizForm')?.addEventListener('change', () => {
    syncRoomNavCells();
    roomDraftDirty = true;
    clearTimeout(roomDraftTimer);
    roomDraftTimer = setTimeout(() => saveRoomDraft(false), 220);
  });

  syncRoomNavCells();
  setInterval(tickRoomLocalTimer, 1000);

  window.addEventListener('pagehide', () => {
    if (roomDraftDirty && !roomSubmitted && lastStatus === 'dang_thi') {
      saveRoomDraft(true);
    }
  });

  /** Thu thập đáp án đang chọn và nộp bài thi đấu lên máy chủ (thủ công hoặc tự động khi hết giờ). */
  async function submitRoomQuiz(auto) {
    if (roomSubmitted) return;
    if (!auto && !(await AlgoQuest.confirm('Xác nhận nộp bài thi đấu?', { title: 'Nộp bài thi đấu', okText: 'Nộp bài' }))) return;
    roomSubmitted = true;

    const answers = collectRoomAnswers();

    const res = await AlgoQuest.postJson('api/room/submit.php', { room_id: roomId, answers });
    if (res.ok) {
      location.reload(); // Tải lại để mở lại AI Bubble & hiển thị chi tiết trận đấu nếu đã kết thúc
    } else {
      roomSubmitted = false;
      await AlgoQuest.alert(res.message || 'Lỗi nộp bài.');
    }
  }

  document.getElementById('roomQuizForm')?.addEventListener('submit', (e) => {
    e.preventDefault();
    submitRoomQuiz(false);
  });

  pollState();
  if (lastStatus === 'cho' || lastStatus === 'dang_thi') {
    pollHandle = setInterval(pollState, 2500);
  }
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
