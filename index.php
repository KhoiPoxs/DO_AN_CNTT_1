<?php
/**
 * Trang giới thiệu dự án AlgoQuest (Landing Page theo phong cách Gamified Learning Platform).
 */
require_once __DIR__ . '/core/session.php';

$pdo = null;
$stats = ['bai_hoc' => 24, 'cau_hoi' => 80, 'bai_tap' => 10, 'chuong' => 8];
$chapters = [];
try {
    $pdo = get_db();
    $stats['chuong'] = (int) $pdo->query('SELECT COUNT(*) FROM chuong_hoc WHERE is_active = 1')->fetchColumn();
    $stats['bai_hoc'] = (int) $pdo->query('SELECT COUNT(*) FROM bai_hoc WHERE is_active = 1')->fetchColumn();
    $stats['cau_hoi'] = (int) $pdo->query('SELECT COUNT(*) FROM cau_hoi WHERE trang_thai_duyet = "da_duyet"')->fetchColumn();
    $stats['bai_tap'] = (int) $pdo->query('SELECT COUNT(*) FROM bai_tap WHERE is_active = 1')->fetchColumn();
    $chapters = $pdo->query('SELECT thu_tu, ma_chuong, ten_chuong, bieu_tuong, mau_sac FROM chuong_hoc WHERE is_active = 1 ORDER BY thu_tu ASC')->fetchAll();
} catch (Throwable $e) {
}

$pageTitle = 'AlgoQuest – Chinh phục Cấu trúc dữ liệu và Giải thuật';
$activeNav = 'home';
$hideRightRail = true;
include __DIR__ . '/includes/header.php';
?>

<section class="aq-card" style="padding:36px 32px;background:radial-gradient(circle at 85% 20%, rgba(14,165,233,0.18), transparent 45%), radial-gradient(circle at 15% 80%, rgba(99,102,241,0.14), transparent 45%), var(--bg-surface);margin-bottom:24px;">
  <div style="display:grid;grid-template-columns:1.25fr 0.9fr;gap:32px;align-items:center;">
    <div>
      <span class="aq-badge badge-info" style="margin-bottom:14px;">
        <i class="fa-solid fa-rocket"></i> LỘ TRÌNH HỌC TẬP GAMIFIED &bull; TÍCH HỢP GEMINI AI
      </span>
      <h1 style="font-size:36px;line-height:1.2;margin:0 0 14px;font-weight:800;">
        Cấu trúc dữ liệu và Giải thuật <span style="color:var(--accent-primary);">trực quan &amp; tương tác</span>
      </h1>
      <p style="color:var(--text-secondary);font-size:15.5px;margin-bottom:20px;">
        Nắm vững từ <code>Big-O</code>, <code>Mảng</code>, <code>Linked List</code>, <code>Stack/Queue</code>, <code>Đệ quy</code> đến <code>Cây</code>, <code>Đồ thị</code> và <code>Hash Table</code> qua mô phỏng từng bước, thi đấu nhiều người, Coding Arena và Trợ lý AI Google Gemini.
      </p>

      <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:22px;">
        <span class="aq-badge"><i class="fa-solid fa-code" style="color:#0ea5e9;"></i> C++17</span>
        <span class="aq-badge"><i class="fa-brands fa-python" style="color:#f59e0b;"></i> Python 3</span>
        <span class="aq-badge"><i class="fa-brands fa-java" style="color:#ef4444;"></i> Java</span>
        <span class="aq-badge"><i class="fa-solid fa-wand-magic-sparkles" style="color:#a855f7;"></i> Trực quan JS</span>
        <span class="aq-badge"><i class="fa-solid fa-robot" style="color:#10b981;"></i> Gemini AI</span>
      </div>

      <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin-bottom:20px;">
        <?php if ($currentUser): ?>
          <a href="<?= e(url('dashboard.php')) ?>" class="btn btn-primary" style="padding:12px 24px;font-size:15px;">
            <i class="fa-solid fa-play"></i> Tiếp tục hành trình học
          </a>
        <?php else: ?>
          <a href="<?= e(url('register.php')) ?>" class="btn btn-primary" style="padding:12px 24px;font-size:15px;">
            <i class="fa-solid fa-bolt"></i> Bắt đầu học miễn phí
          </a>
          <a href="<?= e(url('login.php')) ?>" class="btn btn-outline" style="padding:12px 20px;">
            Đã có tài khoản? Đăng nhập
          </a>
        <?php endif; ?>
      </div>

      <div style="display:flex;flex-wrap:wrap;gap:18px;font-size:13.5px;color:var(--text-secondary);">
        <span><strong style="color:var(--text-primary);"><?= $stats['chuong'] ?></strong> chương lộ trình</span>
        <span>&bull;</span>
        <span><strong style="color:var(--text-primary);"><?= $stats['bai_hoc'] ?></strong> bài học chi tiết</span>
        <span>&bull;</span>
        <span><strong style="color:var(--text-primary);"><?= $stats['cau_hoi'] ?></strong> câu hỏi trắc nghiệm</span>
        <span>&bull;</span>
        <span><strong style="color:var(--text-primary);"><?= $stats['bai_tap'] ?></strong> thử thách Coding Arena</span>
      </div>
    </div>

    <div class="aq-card" style="background:rgba(13,17,23,0.55);border-style:dashed;">
      <div style="font-size:12px;font-weight:700;color:var(--text-muted);margin-bottom:14px;letter-spacing:0.06em;">BẢN ĐỒ CHINH PHỤC 8 CHƯƠNG</div>
      <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;text-align:center;">
        <?php foreach ($chapters as $idx => $ch): ?>
          <div style="padding:12px 8px;border-radius:14px;background:var(--bg-elevated);border:1px solid <?= e($ch['mau_sac']) ?>55;">
            <div style="width:38px;height:38px;border-radius:10px;background:<?= e($ch['mau_sac']) ?>22;color:<?= e($ch['mau_sac']) ?>;display:inline-flex;align-items:center;justify-content:center;margin-bottom:6px;">
              <i class="fa-solid <?= e($ch['bieu_tuong']) ?>"></i>
            </div>
            <div style="font-size:11.5px;font-weight:700;">Chương <?= (int) $ch['thu_tu'] ?></div>
          </div>
        <?php endforeach; ?>
        <div style="padding:12px 8px;border-radius:14px;background:rgba(245,158,11,0.12);border:1px solid rgba(245,158,11,0.45);">
          <div style="width:38px;height:38px;border-radius:10px;background:rgba(245,158,11,0.2);color:#fbbf24;display:inline-flex;align-items:center;justify-content:center;margin-bottom:6px;">
            <i class="fa-solid fa-certificate"></i>
          </div>
          <div style="font-size:11.5px;font-weight:700;color:#fbbf24;">Chứng chỉ</div>
        </div>
      </div>
    </div>
  </div>
</section>

<div class="grid-3" style="margin-bottom:24px;">
  <div class="aq-card aq-card-hover">
    <div style="font-size:22px;color:var(--accent-primary);margin-bottom:10px;"><i class="fa-solid fa-wand-magic-sparkles"></i></div>
    <h3 style="margin:0 0 6px;font-size:16px;">Trực quan hóa từng bước</h3>
    <p style="margin:0;color:var(--text-secondary);font-size:13.5px;">Nhập mảng, cây BST hay đồ thị của riêng bạn để quan sát Stack, Queue, Sorting, DFS/BFS và Dijkstra chạy chính xác từng thao tác.</p>
  </div>
  <div class="aq-card aq-card-hover">
    <div style="font-size:22px;color:var(--accent-success);margin-bottom:10px;"><i class="fa-solid fa-lock-open"></i></div>
    <h3 style="margin:0 0 6px;font-size:16px;">Mở khóa chuẩn năng lực 8/10</h3>
    <p style="margin:0;color:var(--text-secondary);font-size:13.5px;">Học theo lộ trình bài bản. Đạt tối thiểu 8/10 điểm cuối chương để mở khóa chương tiếp theo và tiến tới Chứng chỉ PDF.</p>
  </div>
  <div class="aq-card aq-card-hover">
    <div style="font-size:22px;color:var(--accent-warning);margin-bottom:10px;"><i class="fa-solid fa-swords"></i></div>
    <h3 style="margin:0 0 6px;font-size:16px;">Phòng thi đấu &amp; Coding Arena</h3>
    <p style="margin:0;color:var(--text-secondary);font-size:13.5px;">Kết bạn, tạo phòng thi đấu thời gian thực theo mã phòng hoặc luyện giải thuật toán với Test Case thực tế và AI đánh giá Big-O.</p>
  </div>
</div>

<div class="grid-3">
  <div class="aq-card">
    <div style="display:flex;gap:12px;align-items:center;">
      <i class="fa-solid fa-robot" style="font-size:20px;color:#a855f7;"></i>
      <div>
        <div style="font-weight:700;font-size:14.5px;">Trợ lý Gemini theo ngữ cảnh</div>
        <div style="font-size:13px;color:var(--text-secondary);">Tự động hiểu bài đang học, tự ẩn khi đang thi để đảm bảo công bằng.</div>
      </div>
    </div>
  </div>
  <div class="aq-card">
    <div style="display:flex;gap:12px;align-items:center;">
      <i class="fa-solid fa-trophy" style="font-size:20px;color:#fbbf24;"></i>
      <div>
        <div style="font-weight:700;font-size:14.5px;">XP, Streak &amp; Nhiệm vụ hằng ngày</div>
        <div style="font-size:13px;color:var(--text-secondary);">Hệ thống tính XP phía máy chủ chống trùng lặp, bảng xếp hạng đa tiêu chí.</div>
      </div>
    </div>
  </div>
  <div class="aq-card">
    <div style="display:flex;gap:12px;align-items:center;">
      <i class="fa-solid fa-shield-check" style="font-size:20px;color:#10b981;"></i>
      <div>
        <div style="font-weight:700;font-size:14.5px;">Xác minh chứng chỉ trực tuyến</div>
        <div style="font-size:13px;color:var(--text-secondary);">Mỗi chứng chỉ có mã định danh và chữ ký số xác thực tại <a href="<?= e(url('pages/chung_chi/xac_minh.php')) ?>">cổng tra cứu</a>.</div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
