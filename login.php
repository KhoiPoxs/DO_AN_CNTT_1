<?php
/**
 * Trang đăng nhập (Tài khoản/Mật khẩu, Ghi nhớ đăng nhập & Google OAuth 2.0).
 */
require_once __DIR__ . '/core/auth.php';
require_once __DIR__ . '/core/permission.php';
require_once __DIR__ . '/config/google.php';

$isAddAccount = !empty($_GET['add_account']) || !empty($_POST['add_account']);
if (current_user() && !$isAddAccount) {
    redirect('dashboard.php');
}

$pdo = get_db();
$errorMsg = '';

// Xử lý callback từ Google OAuth 2.0
if (isset($_GET['google_callback']) && !empty($_GET['code'])) {
    if (GOOGLE_CLIENT_ID === '' || GOOGLE_CLIENT_SECRET === '') {
        $errorMsg = 'Google OAuth 2.0 chưa được cấu hình (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET).';
    } else {
        $tokenCh = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($tokenCh, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'code' => $_GET['code'],
                'client_id' => GOOGLE_CLIENT_ID,
                'client_secret' => GOOGLE_CLIENT_SECRET,
                'redirect_uri' => GOOGLE_REDIRECT_URI,
                'grant_type' => 'authorization_code',
            ]),
            CURLOPT_TIMEOUT => 15,
        ]);
        $tokenResp = json_decode((string) curl_exec($tokenCh), true);
        curl_close($tokenCh);

        if (!empty($tokenResp['access_token'])) {
            $infoCh = curl_init('https://www.googleapis.com/oauth2/v2/userinfo');
            curl_setopt_array($infoCh, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $tokenResp['access_token']],
                CURLOPT_TIMEOUT => 15,
            ]);
            $gUser = json_decode((string) curl_exec($infoCh), true);
            curl_close($infoCh);

            if (!empty($gUser['email']) && !empty($gUser['id'])) {
                $email = strtolower($gUser['email']);
                $gid = $gUser['id'];
                $stmt = $pdo->prepare('
                    SELECT nd.*, vt.ma_vai_tro, vt.ten_vai_tro FROM nguoi_dung nd
                    INNER JOIN vai_tro vt ON vt.id = nd.vai_tro_id
                    WHERE nd.google_id = ? OR nd.email = ? LIMIT 1
                ');
                $stmt->execute([$gid, $email]);
                $u = $stmt->fetch();

                if ($u) {
                    if ($u['trang_thai'] === 'bi_khoa') {
                        $errorMsg = 'Tài khoản của bạn đã bị khóa.';
                    } else {
                        $pdo->prepare('UPDATE nguoi_dung SET google_id = ?, da_xac_thuc_email = 1, trang_thai = "hoat_dong" WHERE id = ?')
                            ->execute([$gid, (int) $u['id']]);
                        khoi_tao_phien_nguoi_dung($pdo, $u, true);
                        $nextUrl = $_SESSION['login_redirect'] ?? null;
                        unset($_SESSION['login_redirect']);
                        redirect(($nextUrl && !str_contains($nextUrl, '://')) ? $nextUrl : 'dashboard.php');
                    }
                } else {
                    $baseUsername = preg_replace('/[^a-zA-Z0-9_]/', '', explode('@', $email)[0]) ?: 'user';
                    $uname = substr($baseUsername, 0, 20) . '_' . random_int(100, 999);
                    $ins = $pdo->prepare('
                        INSERT INTO nguoi_dung (vai_tro_id, ten_tai_khoan, ho_ten, email, google_id, da_xac_thuc_email, trang_thai, cai_dat_thong_bao)
                        VALUES (2, ?, ?, ?, ?, 1, "hoat_dong", ?)
                    ');
                    $ins->execute([
                        $uname,
                        $gUser['name'] ?? $uname,
                        $email,
                        $gid,
                        json_encode(['hoc_tap' => true, 'nhac_nho' => true, 'thanh_tich' => true, 'thi_dau' => true, 'he_thong' => true]),
                    ]);
                    $newId = (int) $pdo->lastInsertId();
                    $pdo->prepare('INSERT IGNORE INTO mo_khoa_chuong (nguoi_dung_id, chuong_id, da_mo_khoa, mo_khoa_luc) VALUES (?, 1, 1, NOW())')->execute([$newId]);

                    $stmt->execute([$gid, $email]);
                    $newUser = $stmt->fetch();
                    khoi_tao_phien_nguoi_dung($pdo, $newUser, true);
                    $nextUrl = $_SESSION['login_redirect'] ?? null;
                    unset($_SESSION['login_redirect']);
                    redirect(($nextUrl && !str_contains($nextUrl, '://')) ? $nextUrl : 'dashboard.php');
                }
            } else {
                $errorMsg = 'Không lấy được thông tin tài khoản Google.';
            }
        } else {
            $errorMsg = 'Xác thực Google OAuth thất bại.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $res = dang_nhap_tai_khoan(
        $pdo,
        (string) ($_POST['identifier'] ?? ''),
        (string) ($_POST['mat_khau'] ?? ''),
        !empty($_POST['ghi_nho'])
    );
    if ($res['ok']) {
        set_flash('success', 'Đăng nhập thành công! Chào mừng ' . $res['user']['ho_ten'] . '.');
        $nextUrl = $_SESSION['login_redirect'] ?? null;
        unset($_SESSION['login_redirect']);
        if ($nextUrl && !str_contains($nextUrl, '://')) {
            redirect($nextUrl);
        }
        redirect(is_admin($res['user']) ? 'admin/index.php' : 'dashboard.php');
    }
    $errorMsg = $res['message'];
}

$googleOAuthReady = (GOOGLE_CLIENT_ID !== '' && GOOGLE_CLIENT_SECRET !== '');
$googleAuthUrl = $googleOAuthReady
    ? 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => GOOGLE_CLIENT_ID,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'access_type' => 'online',
    ])
    : '#';

$pageTitle = 'Đăng nhập – AlgoQuest';
$isMinimalLayout = true;
include __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
  <div class="aq-card" style="width:100%;max-width:440px;padding:30px;">
    <div style="text-align:center;margin-bottom:24px;">
      <a href="<?= e(url('index.php')) ?>" style="display:inline-flex;align-items:center;gap:10px;font-size:22px;font-weight:800;color:var(--text-primary);">
        <span class="brand-logo-badge"><i class="fa-solid fa-diagram-project"></i></span> AlgoQuest
      </a>
      <p style="color:var(--text-secondary);font-size:14px;margin:8px 0 0;">Đăng nhập để tiếp tục hành trình chinh phục CTDL&amp;GT</p>
    </div>

    <?php if ($isAddAccount): ?>
      <div class="alert alert-info"><i class="fa-solid fa-users"></i><div>Đăng nhập tài khoản mới để thêm vào danh sách <strong>Chuyển tài khoản</strong>.</div></div>
    <?php endif; ?>
    <?php foreach (get_flashes() as $fl): ?>
      <div class="alert alert-<?= e($fl['type']) ?>"><?= e($fl['message']) ?></div>
    <?php endforeach; ?>
    <?php if ($errorMsg !== ''): ?>
      <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i><div><?= e($errorMsg) ?></div></div>
    <?php endif; ?>

    <form method="POST">
      <?= csrf_field() ?>
      <?php if ($isAddAccount): ?><input type="hidden" name="add_account" value="1"><?php endif; ?>
      <div class="form-group">
        <label class="form-label">Tên tài khoản hoặc Email Gmail</label>
        <input type="text" name="identifier" class="form-control" required value="<?= e($_POST['identifier'] ?? $_GET['identifier'] ?? '') ?>" placeholder="VD: minhanh hoặc email@gmail.com">
      </div>
      <div class="form-group">
        <label class="form-label">Mật khẩu</label>
        <input type="password" name="mat_khau" class="form-control" required placeholder="Nhập mật khẩu">
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;font-size:13.5px;">
        <label style="display:flex;align-items:center;gap:7px;cursor:pointer;">
          <input type="checkbox" name="ghi_nho" value="1"> Ghi nhớ đăng nhập (30 ngày)
        </label>
        <a href="<?= e(url('forgot_password.php')) ?>">Quên mật khẩu?</a>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;padding:11px;" data-loading-text="Đang đăng nhập...">
        <i class="fa-solid fa-right-to-bracket"></i> Đăng nhập
      </button>
    </form>

    <div style="text-align:center;margin:16px 0;color:var(--text-muted);font-size:13px;">hoặc</div>

    <?php if ($googleOAuthReady): ?>
      <a href="<?= e($googleAuthUrl) ?>" class="btn btn-outline" style="width:100%;">
        <i class="fa-brands fa-google" style="color:#ea4335;"></i> Đăng nhập bằng Google
      </a>
    <?php else: ?>
      <button type="button" class="btn btn-outline" style="width:100%;opacity:0.7;" data-alert="Quản trị viên chưa cấu hình GOOGLE_CLIENT_ID và GOOGLE_CLIENT_SECRET trong config/env.local.php.">
        <i class="fa-brands fa-google" style="color:#ea4335;"></i> Đăng nhập bằng Google (Chưa cấu hình)
      </button>
    <?php endif; ?>

    <div style="text-align:center;margin-top:20px;font-size:13.5px;color:var(--text-secondary);">
      <?php if ($isAddAccount && current_user()): ?>
        <a href="<?= e(url('pages/cai_dat/index.php')) ?>" style="font-weight:600;">&larr; Quay lại Cài đặt tài khoản</a>
      <?php else: ?>
        Chưa có tài khoản? <a href="<?= e(url('register.php')) ?>" style="font-weight:600;">Đăng ký ngay</a>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
