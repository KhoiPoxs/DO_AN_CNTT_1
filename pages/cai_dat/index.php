<?php
/**
 * Trang Cài đặt cá nhân (Tài khoản + Avatar mặc định/Cắt 1:1 hình tròn, Bảo mật thiết bị, Thông báo, Giao diện, Quyền riêng tư).
 */
require_once __DIR__ . '/../../core/permission.php';
require_once __DIR__ . '/../../core/mail_helper.php';

$currentUser = require_login();
$pdo = get_db();
$uid = (int) $currentUser['id'];
$defaultAvatars = require APP_ROOT . '/assets/images/avatars/default_avatars.php';
$notifPrefs = json_decode((string) $currentUser['cai_dat_thong_bao'], true) ?: [];

$devicesStmt = $pdo->prepare('SELECT * FROM phien_dang_nhap WHERE nguoi_dung_id = ? AND dang_hoat_dong = 1 ORDER BY hoat_dong_cuoi DESC');
$devicesStmt->execute([$uid]);
$devices = $devicesStmt->fetchAll();
$savedAccounts = aq_danh_sach_tai_khoan_chuyen($pdo, $uid);

$pageTitle = 'Cài đặt tài khoản – AlgoQuest';
$activeNav = 'cai_dat';
$hideRightRail = true;
$extraJs = ['assets/js/avatar-cropper.js'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="aq-card" style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;">
  <div>
    <h1 style="margin:0 0 4px;font-size:23px;font-weight:800;"><i class="fa-solid fa-gear" style="color:var(--accent-primary);"></i> Cài đặt tài khoản &amp; Hệ thống cá nhân</h1>
    <p style="margin:0;color:var(--text-secondary);font-size:13.5px;">Quản lý thông tin hồ sơ, ảnh đại diện 1:1, bảo mật thiết bị, chuyển tài khoản, thông báo và giao diện.</p>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;">
    <button type="button" class="btn btn-outline" id="openSwitchAccountBtn">
      <i class="fa-solid fa-repeat"></i> Chuyển tài khoản (<?= count($savedAccounts) ?>)
    </button>
    <a href="<?= e(url('logout.php')) ?>" class="btn btn-danger" data-confirm-logout="1">
      <i class="fa-solid fa-right-from-bracket"></i> Đăng xuất
    </a>
  </div>
</div>

<div class="grid-2" style="margin-bottom:20px;">
  <!-- 1. Tài khoản & Avatar -->
  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:14px;"><i class="fa-solid fa-id-card" style="color:var(--accent-primary);"></i> 1. Thông tin tài khoản</h2>

    <div style="display:flex;align-items:center;gap:16px;margin-bottom:16px;">
      <img src="<?= e(url($currentUser['anh_dai_dien'])) ?>" alt="Avatar" style="width:76px;height:76px;border-radius:50%;object-fit:cover;border:3px solid var(--accent-primary);">
      <div>
        <label class="btn btn-sm btn-primary" style="cursor:pointer;">
          <i class="fa-solid fa-pen"></i> Thay đổi
          <input type="file" id="avatarFileInput" accept="image/*" style="display:none;">
        </label>
        <div style="font-size:12px;color:var(--text-muted);margin-top:6px;">Hoặc chọn nhanh Avatar mặc định của hệ thống bên dưới:</div>
      </div>
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:18px;">
      <?php foreach ($defaultAvatars as $av): ?>
        <button type="button" class="icon-btn" style="width:48px;height:48px;border-radius:50%;padding:2px;" title="<?= e($av['ten']) ?>" onclick="selectPresetAvatar('<?= e($av['path']) ?>')">
          <img src="<?= e(url($av['path'])) ?>" alt="<?= e($av['ten']) ?>" style="width:100%;height:100%;border-radius:50%;">
        </button>
      <?php endforeach; ?>
    </div>

    <form id="profileForm">
      <div class="form-group">
        <label class="form-label">Họ và tên hiển thị</label>
        <input type="text" id="inpHoTen" class="form-control" required value="<?= e($currentUser['ho_ten']) ?>">
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Số điện thoại</label>
          <input type="text" id="inpSdt" class="form-control" value="<?= e($currentUser['so_dien_thoai']) ?>" placeholder="09xx xxx xxx">
        </div>
        <div class="form-group">
          <label class="form-label">Liên kết Google</label>
          <input type="text" class="form-control" readonly value="<?= $currentUser['google_id'] ? 'Đã liên kết Google' : 'Chưa liên kết' ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Tiểu sử ngắn</label>
        <input type="text" id="inpTieuSu" class="form-control" value="<?= e($currentUser['tieu_su']) ?>" maxlength="250">
      </div>
      <button type="submit" class="btn btn-success">Lưu thông tin hồ sơ</button>
    </form>

    <hr style="border-color:var(--border-color);margin:18px 0;">
    <form id="changeEmailForm">
      <label class="form-label">Thay đổi Email (Hiện tại: <code><?= e($currentUser['email']) ?></code>)</label>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <input type="email" id="inpNewEmail" class="form-control" style="flex:1;min-width:180px;" required placeholder="Nhập email mới để nhận link xác thực...">
        <button type="submit" class="btn btn-outline" style="white-space:nowrap;">Gửi xác thực</button>
      </div>
    </form>
  </div>

  <!-- 2. Bảo mật & Thiết bị -->
  <div class="aq-card">
    <h2 class="aq-card-title" style="margin-bottom:14px;"><i class="fa-solid fa-shield-halved" style="color:var(--accent-success);"></i> 2. Bảo mật &amp; Thiết bị đăng nhập</h2>
    <div style="margin-bottom:14px;">
      Trạng thái Email: <?= (int) $currentUser['da_xac_thuc_email'] ? '<span class="aq-badge badge-success">Đã xác minh</span>' : '<span class="aq-badge badge-warning">Chưa xác minh</span>' ?>
    </div>

    <form id="changePassForm" style="margin-bottom:18px;">
      <div class="form-group">
        <label class="form-label">Mật khẩu hiện tại</label>
        <input type="password" id="oldPass" class="form-control" required>
      </div>
      <div class="grid-2">
        <div class="form-group">
          <label class="form-label">Mật khẩu mới</label>
          <input type="password" id="newPass" class="form-control" required minlength="8">
        </div>
        <div class="form-group">
          <label class="form-label">Nhập lại mật khẩu mới</label>
          <input type="password" id="confirmPass" class="form-control" required minlength="8">
        </div>
      </div>
      <button type="submit" class="btn btn-warning btn-sm">Đổi mật khẩu</button>
    </form>

    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
      <strong style="font-size:14px;">Thiết bị đang đăng nhập (<?= count($devices) ?>)</strong>
      <button type="button" class="btn btn-sm btn-danger" id="logoutAllDevicesBtn">Đăng xuất tất cả thiết bị</button>
    </div>
    <div style="display:flex;flex-direction:column;gap:8px;max-height:200px;overflow-y:auto;">
      <?php foreach ($devices as $dv): ?>
        <div style="padding:10px;border-radius:10px;background:var(--bg-elevated);border:1px solid var(--border-color);font-size:13px;">
          <div style="font-weight:700;"><?= e($dv['ten_thiet_bi']) ?> <?= $dv['ma_phien_php'] === session_id() ? '<span class="aq-badge badge-success">Hiện tại</span>' : '' ?></div>
          <div style="font-size:11.5px;color:var(--text-muted);">IP: <?= e($dv['dia_chi_ip']) ?> &bull; Hoạt động: <?= e(thoi_gian_tuong_doi($dv['hoat_dong_cuoi'])) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- 3. Thông báo, 4. Giao diện, 5. Quyền riêng tư -->
<div class="grid-3">
  <div class="aq-card">
    <h3 class="aq-card-title" style="margin-bottom:12px;"><i class="fa-solid fa-bell" style="color:var(--accent-warning);"></i> 3. Thông báo</h3>
    <form id="notifPrefsForm" style="display:flex;flex-direction:column;gap:8px;font-size:13.5px;">
      <?php
      $nLabels = ['hoc_tap' => 'Thông báo học tập', 'nhac_nho' => 'Nhắc nhở học tập', 'thanh_tich' => 'Thông báo thành tích', 'thi_dau' => 'Thông báo thi đấu', 'he_thong' => 'Thông báo hệ thống'];
      foreach ($nLabels as $k => $lb):
      ?>
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
          <input type="checkbox" name="notif[]" value="<?= $k ?>" <?= !empty($notifPrefs[$k]) ? 'checked' : '' ?>> <?= e($lb) ?>
        </label>
      <?php endforeach; ?>
      <button type="submit" class="btn btn-success btn-sm" style="margin-top:8px;">Lưu tùy chọn thông báo</button>
    </form>
  </div>

  <div class="aq-card">
    <h3 class="aq-card-title" style="margin-bottom:12px;"><i class="fa-solid fa-palette" style="color:var(--accent-primary);"></i> 4. Giao diện</h3>
    <div style="display:flex;flex-direction:column;gap:8px;">
      <button type="button" class="btn btn-outline btn-sm" onclick="saveUserTheme('dark')"><i class="fa-solid fa-moon"></i> Dark Mode (Mặc định)</button>
      <button type="button" class="btn btn-outline btn-sm" onclick="saveUserTheme('light')"><i class="fa-solid fa-sun"></i> Light Mode</button>
      <button type="button" class="btn btn-outline btn-sm" onclick="saveUserTheme('auto')"><i class="fa-solid fa-desktop"></i> Tự động theo hệ thống</button>
    </div>
  </div>

  <div class="aq-card">
    <h3 class="aq-card-title" style="margin-bottom:12px;"><i class="fa-solid fa-user-lock" style="color:var(--accent-purple);"></i> 5. Quyền riêng tư</h3>
    <form id="privacyForm" style="display:flex;flex-direction:column;gap:10px;font-size:13.5px;">
      <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
        <input type="checkbox" id="chkPublicProfile" <?= (int) $currentUser['ho_so_cong_khai'] ? 'checked' : '' ?>> Hiện hồ sơ công khai trên BXH
      </label>
      <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
        <input type="checkbox" id="chkShowBadges" <?= (int) $currentUser['hien_thanh_tich'] ? 'checked' : '' ?>> Hiện thành tích &amp; huy hiệu
      </label>
      <button type="submit" class="btn btn-success btn-sm">Lưu quyền riêng tư</button>
    </form>
  </div>
</div>

<!-- Modal Chuyển tài khoản đã từng đăng nhập -->
<div class="aq-modal-backdrop" id="switchAccountModal" role="dialog" aria-modal="true" aria-labelledby="switchAccountTitle">
  <div class="aq-modal-box">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
      <h3 id="switchAccountTitle" style="margin:0;font-size:18px;font-weight:800;display:flex;align-items:center;gap:8px;">
        <i class="fa-solid fa-repeat" style="color:var(--accent-primary);"></i> Chuyển tài khoản
      </h3>
      <button type="button" class="icon-btn" id="closeSwitchAccountBtn" aria-label="Đóng"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <p style="margin:0 0 14px;font-size:13px;color:var(--text-secondary);">Chọn tài khoản đã từng đăng nhập trên trình duyệt này để chuyển đổi hoặc nhấn biểu tượng <strong>&#8942;</strong> để gỡ.</p>

    <div id="savedAccountsList" style="display:flex;flex-direction:column;gap:8px;margin-bottom:16px;">
      <?php foreach ($savedAccounts as $acc): ?>
        <div class="acc-switch-item" id="saved-acc-row-<?= (int) $acc['id'] ?>">
          <img src="<?= e(url($acc['anh_dai_dien'])) ?>" alt="Avatar" style="width:40px;height:40px;border-radius:50%;object-fit:cover;flex-shrink:0;">
          <div style="flex:1;min-width:0;">
            <div style="font-weight:700;font-size:14px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
              <?= e($acc['ho_ten']) ?>
              <?php if ($acc['is_current']): ?>
                <span class="aq-badge badge-success" style="font-size:10.5px;">Đang dùng</span>
              <?php elseif ($acc['can_quick_switch']): ?>
                <span class="aq-badge badge-info" style="font-size:10.5px;">Chuyển nhanh</span>
              <?php else: ?>
                <span class="aq-badge" style="font-size:10.5px;">Đã đăng xuất</span>
              <?php endif; ?>
            </div>
            <div style="font-size:12px;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
              @<?= e($acc['ten_tai_khoan']) ?> &bull; <?= e($acc['ten_vai_tro']) ?>
            </div>
          </div>

          <?php if (!$acc['is_current']): ?>
            <button type="button" class="btn btn-sm <?= $acc['can_quick_switch'] ? 'btn-primary' : 'btn-outline' ?>" onclick="switchSavedAccount(<?= (int) $acc['id'] ?>)">
              <?= $acc['can_quick_switch'] ? 'Chuyển' : 'Đăng nhập' ?>
            </button>
          <?php endif; ?>

          <div class="acc-menu-wrap">
            <button type="button" class="icon-btn" onclick="toggleAccountRowMenu(event, <?= (int) $acc['id'] ?>)" title="Tùy chọn tài khoản" aria-label="Tùy chọn tài khoản">
              <i class="fa-solid fa-ellipsis-vertical"></i>
            </button>
            <div class="acc-menu-dropdown" id="accMenu-<?= (int) $acc['id'] ?>">
              <button type="button" class="acc-menu-btn" onclick="removeSavedAccount(<?= (int) $acc['id'] ?>, <?= e(json_encode($acc['ho_ten'], JSON_UNESCAPED_UNICODE)) ?>)">
                <i class="fa-solid fa-trash-can"></i> Gỡ khỏi danh sách
              </button>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;">
      <a href="<?= e(url('login.php?add_account=1')) ?>" class="btn btn-success" style="flex:1;">
        <i class="fa-solid fa-user-plus"></i> Đăng nhập tài khoản khác
      </a>
      <a href="<?= e(url('logout.php')) ?>" class="btn btn-danger" data-confirm-logout="1">
        <i class="fa-solid fa-right-from-bracket"></i> Đăng xuất
      </a>
    </div>
  </div>
</div>

<!-- Modal cắt ảnh Avatar 1:1 hình tròn -->
<div id="avatarCropModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.72);z-index:100;align-items:center;justify-content:center;padding:16px;overflow-y:auto;">
  <div class="aq-card" style="width:100%;max-width:400px;max-height:calc(100dvh - 32px);overflow-y:auto;margin:auto;text-align:center;">
    <h3 style="margin:0 0 8px;">Cắt ảnh đại diện (Tỉ lệ 1:1 hình tròn)</h3>
    <p style="font-size:12.5px;color:var(--text-secondary);margin:0 0 12px;">Kéo ảnh để căn giữa khuôn mặt và chỉnh thanh phóng to.</p>
    <canvas id="avatarCropCanvas" width="260" height="260" style="border-radius:50%;cursor:grab;background:#0f172a;margin:0 auto 12px;display:block;"></canvas>
    <input type="range" id="avatarZoomRange" min="1" max="3" step="0.05" value="1" style="width:100%;margin-bottom:14px;">
    <div style="display:flex;gap:10px;justify-content:center;">
      <button type="button" class="btn btn-outline" id="avatarCropCancelBtn">Hủy</button>
      <button type="button" class="btn btn-success" id="avatarCropConfirmBtn">Cắt &amp; Lưu Avatar</button>
    </div>
  </div>
</div>

<script>
/** Gửi yêu cầu chọn một avatar SVG mặc định của hệ thống cho tài khoản hiện tại. */
async function selectPresetAvatar(path) {
  const res = await AlgoQuest.postJson('api/auth/avatar_upload.php', { mode: 'preset', avatar_path: path });
  await AlgoQuest.alert(res.message);
  if (res.ok) location.reload();
}

/** Áp dụng ngay chế độ giao diện (dark/light/auto) và lưu lựa chọn lên máy chủ. */
async function saveUserTheme(mode) {
  AlgoQuest.applyTheme(mode);
  const res = await AlgoQuest.postJson('api/auth/profile.php', { action: 'save_theme', che_do_giao_dien: mode });
  if (res.ok) await AlgoQuest.alert('Đã lưu giao diện: ' + mode);
}

document.getElementById('profileForm')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = e.target.querySelector('button[type="submit"]');
  const res = await AlgoQuest.postJson('api/auth/profile.php', {
    action: 'update_info',
    ho_ten: document.getElementById('inpHoTen').value,
    so_dien_thoai: document.getElementById('inpSdt').value,
    tieu_su: document.getElementById('inpTieuSu').value,
  }, { loadingButton: btn, loadingButtonText: 'Đang lưu...' });
  await AlgoQuest.alert(res.message);
});

document.getElementById('changeEmailForm')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = e.target.querySelector('button[type="submit"]');
  const res = await AlgoQuest.postJson('api/auth/profile.php', {
    action: 'request_email_change',
    new_email: document.getElementById('inpNewEmail').value,
  }, {
    loadingButton: btn,
    loadingButtonText: 'Đang gửi mã...',
    loadingOverlay: 'Đang gửi mã xác thực tới email mới...',
  });
  await AlgoQuest.alert(res.message);
});

document.getElementById('changePassForm')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = e.target.querySelector('button[type="submit"]');
  const res = await AlgoQuest.postJson('api/auth/profile.php', {
    action: 'change_password',
    old_pass: document.getElementById('oldPass').value,
    new_pass: document.getElementById('newPass').value,
    confirm_pass: document.getElementById('confirmPass').value,
  }, { loadingButton: btn, loadingButtonText: 'Đang đổi mật khẩu...' });
  await AlgoQuest.alert(res.message);
  if (res.ok) e.target.reset();
});

document.getElementById('logoutAllDevicesBtn')?.addEventListener('click', async (e) => {
  if (!(await AlgoQuest.confirm('Đăng xuất khỏi tất cả các thiết bị khác và thiết bị hiện tại?', { title: 'Thu hồi thiết bị', okText: 'Đăng xuất tất cả', danger: true }))) return;
  const res = await AlgoQuest.postJson('api/auth/devices.php', { action: 'logout_all' }, { loadingButton: e.currentTarget, loadingButtonText: 'Đang đăng xuất...' });
  if (res.ok) location.href = AlgoQuest.url('login.php');
});

document.getElementById('notifPrefsForm')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = e.target.querySelector('button[type="submit"]');
  const checked = Array.from(e.target.querySelectorAll('input[name="notif[]"]:checked')).map(c => c.value);
  const res = await AlgoQuest.postJson('api/auth/profile.php', { action: 'save_notif', enabled: checked }, { loadingButton: btn, loadingButtonText: 'Đang lưu...' });
  await AlgoQuest.alert(res.message);
});

document.getElementById('privacyForm')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = e.target.querySelector('button[type="submit"]');
  const res = await AlgoQuest.postJson('api/auth/profile.php', {
    action: 'save_privacy',
    ho_so_cong_khai: document.getElementById('chkPublicProfile').checked ? 1 : 0,
    hien_thanh_tich: document.getElementById('chkShowBadges').checked ? 1 : 0,
  }, { loadingButton: btn, loadingButtonText: 'Đang lưu...' });
  await AlgoQuest.alert(res.message);
});

const switchModal = document.getElementById('switchAccountModal');
document.getElementById('openSwitchAccountBtn')?.addEventListener('click', () => switchModal?.classList.add('open'));
document.getElementById('closeSwitchAccountBtn')?.addEventListener('click', () => switchModal?.classList.remove('open'));
switchModal?.addEventListener('click', (e) => {
  if (e.target === switchModal) switchModal.classList.remove('open');
});

/** Đóng/mở menu dấu ba chấm dọc của một dòng tài khoản trong modal Chuyển tài khoản. */
function toggleAccountRowMenu(event, accId) {
  event.stopPropagation();
  const target = document.getElementById('accMenu-' + accId);
  document.querySelectorAll('.acc-menu-dropdown.open').forEach((el) => {
    if (el !== target) el.classList.remove('open');
  });
  if (target) target.classList.toggle('open');
}

document.addEventListener('click', () => {
  document.querySelectorAll('.acc-menu-dropdown.open').forEach((el) => el.classList.remove('open'));
});

/** Chuyển sang tài khoản đã chọn trong danh sách hoặc chuyển tới trang đăng nhập nếu tài khoản đã đăng xuất. */
async function switchSavedAccount(targetId) {
  const res = await AlgoQuest.postJson('api/auth/switch_account.php', {
    action: 'switch',
    target_user_id: targetId,
  });
  if (res.ok && res.redirect) {
    location.href = res.redirect;
  } else if (res.need_login && res.redirect) {
    location.href = res.redirect;
  } else {
    await AlgoQuest.alert(res.message || 'Không thể chuyển tài khoản.');
  }
}

/** Gỡ tài khoản đã từng đăng nhập khỏi danh sách chuyển đổi trên trình duyệt. */
async function removeSavedAccount(targetId, hoTen) {
  if (!(await AlgoQuest.confirm('Gỡ tài khoản "' + hoTen + '" khỏi danh sách đã đăng nhập?', { title: 'Gỡ tài khoản', okText: 'Gỡ khỏi danh sách', danger: true }))) return;
  const res = await AlgoQuest.postJson('api/auth/switch_account.php', {
    action: 'remove',
    target_user_id: targetId,
  });
  if (res.ok) {
    const row = document.getElementById('saved-acc-row-' + targetId);
    if (row) row.remove();
    const list = document.getElementById('savedAccountsList');
    const openBtn = document.getElementById('openSwitchAccountBtn');
    const remaining = list ? list.querySelectorAll('.acc-switch-item').length : 0;
    if (openBtn) {
      openBtn.innerHTML = '<i class="fa-solid fa-repeat"></i> Chuyển tài khoản (' + remaining + ')';
    }
    if (list && remaining === 0) {
      list.innerHTML = '<div style="text-align:center;color:var(--text-muted);font-size:13px;padding:12px;">Không còn tài khoản nào trong danh sách.</div>';
    }
  } else {
    await AlgoQuest.alert(res.message || 'Không thể gỡ tài khoản.');
  }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
