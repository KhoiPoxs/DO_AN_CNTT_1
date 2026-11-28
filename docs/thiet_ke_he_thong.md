# THIẾT KẾ HỆ THỐNG

Tài liệu này trình bày thiết kế kiến trúc phần mềm, cấu trúc mã nguồn, bản đồ điều hướng (Sitemap), thiết kế giao diện lập trình API nội bộ, thiết kế thành phần Backend, cơ chế Gamification & Bảo mật, thiết kế UI/UX và tổng quan lược đồ CSDL (chi tiết đầy đủ 29 bảng xem tại [docs/co_so_du_lieu.md](co_so_du_lieu.md)).

---

## 1. Kiến trúc tổng thể hệ thống

Hệ thống **AlgoQuest** áp dụng kiến trúc **3 tầng (3-Tier Architecture)** kết hợp **Modular PHP MVC-Lite & RESTful AJAX API**, tối ưu cho PHP 8.2+ và MySQL/MariaDB trên cả XAMPP/Laragon lẫn Shared Hosting:

```mermaid
flowchart TB
    subgraph Client ["Tầng Trình diễn (Frontend - Browser)"]
        HTML["HTML5 Semantic Pages & PHP Views"]
        CSS["CSS3 Design System (Dark/Light Mode, Responsive)"]
        JS["Vanilla JS Modules (Visualizer Engine, Quiz Timer, Room Polling, Avatar Cropper, AI Bubble)"]
        Libs["Thư viện hỗ trợ: Chart.js, CodeMirror, Font Awesome 6, Google Fonts"]
    end

    subgraph Server ["Tầng Nghiệp vụ (Backend - PHP 8.2+)"]
        Config["config/ (app, database, ai, google, mail, runner)"]
        Core["core/ (session, auth, permission, csrf, functions, ai_client, code_runner, mail_helper, xp_engine)"]
        Pages["pages/ & admin/ (Controller + View tích hợp an toàn)"]
        API["api/ (18 JSON Endpoints cho AJAX/Fetch)"]
    end

    subgraph DataExt ["Tầng Dữ liệu & Dịch vụ ngoài"]
        MySQL[("MySQL / MariaDB (ctdlgt_ai - 29 bảng)")]
        Gemini["Google Gemini API (REST HTTPS)"]
        OAuth["Google OAuth 2.0"]
        SMTP["SMTP Mail Server (STARTTLS/SSL)"]
        Sandbox["Sandbox Runner API (Piston / Judge0)"]
    end

    HTML --> Pages
    JS <-->|Fetch API / JSON + CSRF| API
    Pages --> Core
    API --> Core
    Core --> Config
    Core <-->|PDO Prepared Statements| MySQL
    Core <-->|cURL Server-side| Gemini
    Core <-->|OAuth Flow| OAuth
    Core -->|Gửi Email xác thực/khôi phục| SMTP
    Core <-->|Chấm code cô lập| Sandbox
```

---

## 2. Cây thư mục Source Code

```text
ctdlgt-ai/
│
├── index.php                       # Trang giới thiệu dự án (Landing Page)
├── login.php                       # Trang đăng nhập (+ Google OAuth callback)
├── register.php                    # Trang đăng ký + xác thực email
├── forgot_password.php             # Trang quên mật khẩu & đặt lại mật khẩu
├── verify_email.php                # Xử lý liên kết xác thực email
├── logout.php                      # Đăng xuất phiên hiện tại
├── dashboard.php                   # Dashboard người dùng sau khi đăng nhập
├── search.php                      # Tìm kiếm toàn hệ thống
│
├── config/
│   ├── env.example.php             # Mẫu cấu hình tập trung (copy thành env.local.php)
│   ├── app.php                     # Hằng số ứng dụng, BASE_URL tự động/tùy biến
│   ├── database.php                # Kết nối PDO MySQL UTF8MB4
│   ├── ai.php                      # GEMINI_API_KEY, GEMINI_MODEL, giới hạn lượt gọi
│   ├── google.php                  # GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, redirect URI
│   ├── mail.php                    # Cấu hình SMTP_HOST, PORT, USERNAME, PASSWORD
│   └── runner.php                  # Cấu hình Sandbox Runner API (Piston / Judge0)
│
├── core/
│   ├── session.php                 # Khởi tạo session an toàn, Remember Me, theo dõi thiết bị
│   ├── csrf.php                    # Sinh và kiểm tra CSRF Token
│   ├── functions.php               # Hàm dùng chung (sanitize, JSON response, upload, log, level)
│   ├── auth.php                    # Đăng ký, đăng nhập, chống brute-force, đổi mật khẩu
│   ├── permission.php              # Middleware require_login(), require_admin(), mở khóa chương
│   ├── xp_engine.php               # Tính XP chống trùng lặp, tăng cấp, streak, nhiệm vụ, huy hiệu, chứng chỉ
│   ├── ai_client.php               # Giao tiếp Google Gemini API thực tế + ngữ cảnh + log lỗi
│   ├── mail_helper.php             # Gửi email qua SMTP socket (STARTTLS/SSL)
│   └── code_runner.php             # Gửi mã nguồn + test case tới Sandbox API bên ngoài
│
├── includes/
│   ├── header.php                  # HTML <head>, Google Fonts, CSS chung, đồng bộ Dark/Light Mode
│   ├── sidebar.php                 # Menu trái thống nhất cho người học & Admin
│   ├── navbar.php                  # Topbar tìm kiếm Ctrl+K, streak, XP, thông báo, avatar menu
│   ├── right_rail.php              # Thanh bên phải gamification (Level, Daily Missions, Mini BXH)
│   ├── footer.php                  # Footer thống nhất + tải script chung + bong bóng AI
│   └── ai_chat.php                 # Widget Bong bóng chat Gemini AI (tự ẩn khi đang thi)
│
├── pages/
│   ├── ly_thuyet/                  # index.php (Journey 8 chương), chuong.php, bai_hoc.php
│   ├── truc_quan/                  # index.php (8 nhóm trực quan hóa thuật toán)
│   ├── tu_hoc/                     # index.php, lam_bai.php, ket_qua.php, tao_de.php
│   ├── phong_thi/                  # index.php (Sảnh), phong.php (Chờ -> Thi -> BXH)
│   ├── thuc_hanh/                  # index.php (Coding Arena + CodeMirror + Test Case + AI)
│   ├── ai_assistant/               # index.php (Trợ lý AI chuyên sâu + Lịch sử hội thoại)
│   ├── bang_xep_hang/              # index.php (BXH 6 tiêu chí)
│   ├── thanh_tich/                 # index.php (Nhiệm vụ, Huy hiệu, Bạn bè)
│   ├── chung_chi/                  # index.php (Xem/In PDF), xac_minh.php (Tra cứu mã công khai)
│   └── cai_dat/                    # ho_so.php (Hồ sơ), index.php (Cài đặt & Avatar Cropper 1:1)
│
├── admin/
│   ├── index.php                   # Dashboard Admin + Chart.js tăng trưởng + Nhật ký
│   ├── nguoi_dung.php              # Quản lý tài khoản, khóa/mở khóa, phân quyền
│   ├── chuong_hoc.php              # Quản lý 8 chương học
│   ├── bai_hoc.php                 # Quản lý bài học lý thuyết & tài liệu tham khảo
│   ├── cau_hoi.php                 # Quản lý ngân hàng câu hỏi + Import CSV
│   ├── de_thi.php                  # Quản lý đề thi + Phê duyệt đề AI
│   ├── bai_tap.php                 # Quản lý bài tập Coding Arena & Test Case
│   └── cai_dat.php                 # Cấu hình hệ thống, kiểm tra API/SMTP, chứng chỉ, nhật ký
│
├── api/
│   ├── auth/                       # avatar_upload.php, devices.php, profile.php
│   ├── progress/                   # lesson_complete.php, note_save.php, favorite_toggle.php, notification_read.php
│   ├── quiz/                       # submit.php
│   ├── room/                       # create.php, join.php, state.php, start.php, submit.php
│   ├── practice/                   # submit.php
│   ├── social/                     # friends.php
│   └── ai/                         # chat.php, generate_quiz.php, analyze_code.php
│
├── assets/
│   ├── css/                        # design-system.css, visualizer.css
│   ├── js/                         # app.js, visualizer.js, avatar-cropper.js
│   └── images/avatars/             # 6 avatar SVG mặc định + default_avatars.php
│
├── database/
│   └── ctdlgt_ai.sql               # Kịch bản SQL tạo 29 bảng + dữ liệu mẫu đầy đủ
│
├── uploads/avatars/                # Ảnh đại diện 1:1 tải lên (.htaccess chặn chạy PHP)
├── storage/logs/                   # Nhật ký ứng dụng (.htaccess chặn truy cập HTTP)
└── docs/                           # Bộ tài liệu phân tích, thiết kế, CSDL, cài đặt, kiểm thử
```

---

## 3. Sơ đồ điều hướng hệ thống (Sitemap)

```mermaid
flowchart TB
    Root["AlgoQuest (index.php)"]

    Root --> AuthPages["Xác thực: login.php, register.php, forgot_password.php, verify_email.php"]
    Root --> PublicVerify["Công khai: Bảng xếp hạng, Xác minh chứng chỉ (xac_minh.php)"]
    Root --> LearnerApp["Không gian Học viên (dashboard.php)"]
    Root --> AdminApp["Không gian Quản trị (admin/index.php)"]

    LearnerApp --> L1["Hành trình 8 chương (ly_thuyet/index -> chuong -> bai_hoc)"]
    LearnerApp --> L2["Trực quan thuật toán (truc_quan/index.php)"]
    LearnerApp --> L3["Tự học & Trắc nghiệm (tu_hoc/index -> lam_bai -> ket_qua, tao_de)"]
    LearnerApp --> L4["Phòng thi đấu (phong_thi/index -> phong)"]
    LearnerApp --> L5["Coding Arena (thuc_hanh/index.php)"]
    LearnerApp --> L6["Trợ lý AI Gemini (ai_assistant/index.php)"]
    LearnerApp --> L7["Nhiệm vụ, Bạn bè, BXH, Chứng chỉ, Hồ sơ & Cài đặt"]

    AdminApp --> A1["Người dùng (admin/nguoi_dung.php)"]
    AdminApp --> A2["Chương & Bài học (chuong_hoc.php, bai_hoc.php)"]
    AdminApp --> A3["Ngân hàng Câu hỏi & CSV (cau_hoi.php)"]
    AdminApp --> A4["Đề thi & Duyệt AI (de_thi.php)"]
    AdminApp --> A5["Bài tập Coding & Test Case (bai_tap.php)"]
    AdminApp --> A6["Cấu hình, Chứng chỉ & Nhật ký (cai_dat.php)"]
```

---

## 4. Thiết kế API nội bộ (18 AJAX / JSON Endpoints)

Mọi API thay đổi dữ liệu đều yêu cầu phiên đăng nhập (`require_login(true)`) và mã `CSRF` hợp lệ (`require_csrf(true)`).

| Nhóm | Endpoint | Method | Đầu vào chính | Kết quả trả về / Hành vi |
| :--- | :--- | :---: | :--- | :--- |
| **Auth** | `api/auth/avatar_upload.php` | `POST` | `mode` (`preset` \| `upload_cropped`), `avatar_path` hoặc `image_base64` (PNG 1:1) | Lưu ảnh đại diện mới vào `uploads/avatars/` và cập nhật `nguoi_dung.anh_dai_dien`. |
| **Auth** | `api/auth/devices.php` | `POST` | CSRF Token | Thu hồi toàn bộ `phien_dang_nhap` của user hiện tại và ghi nhật ký bảo mật. |
| **Auth** | `api/auth/profile.php` | `POST` | `che_do_giao_dien` / thông tin tùy chọn giao diện | Đồng bộ chế độ Dark/Light/Auto và cấu hình cá nhân vào DB. |
| **Progress** | `api/progress/lesson_complete.php` | `POST` | `bai_hoc_id` | Đánh dấu hoàn thành bài trong `tien_do_hoc`, cộng XP chống trùng, cập nhật Streak/Nhiệm vụ/Huy hiệu. |
| **Progress** | `api/progress/note_save.php` | `POST` | `bai_hoc_id`, `ghi_chu_ca_nhan` | Lưu ghi chú cá nhân của học viên cho bài học tương ứng. |
| **Progress** | `api/progress/favorite_toggle.php` | `POST` | `bai_hoc_id` | Bật/tắt cờ `yeu_thich` của bài học. |
| **Progress** | `api/progress/notification_read.php` | `POST` | `id` (hoặc đánh dấu tất cả) | Cập nhật `thong_bao.da_doc = 1`. |
| **Quiz** | `api/quiz/submit.php` | `POST` | `de_thi_id`, `chuong_id`, `che_do_thi`, `answers`, `bat_dau_luc` | Chấm điểm phía server, lưu `ket_qua_thi`, mở khóa chương nếu ≥ 8.0/10, cộng XP & xét chứng chỉ. |
| **Room** | `api/room/create.php` | `POST` | `ten_phong`, `chuong_id`, `muc_do`, `so_cau_hoi`, `thoi_gian_phut` | Sinh bộ câu hỏi, tạo `phong_thi` với mã phòng duy nhất và thêm chủ phòng. |
| **Room** | `api/room/join.php` | `POST` | `ma_phong` | Kiểm tra phòng ở trạng thái `cho` & còn chỗ, thêm vào `thanh_vien_phong`. |
| **Room** | `api/room/state.php` | `GET` | `room_id` | Trả trạng thái phòng, danh sách thành viên, điểm, thứ hạng và `seconds_left` theo giờ server. |
| **Room** | `api/room/start.php` | `POST` | `room_id` | Xác thực chủ phòng, chuyển `trang_thai='dang_thi'` và ấn định `bat_dau_luc`/`ket_thuc_luc`. |
| **Room** | `api/room/submit.php` | `POST` | `room_id`, `answers` | Chấm bài 1 lần duy nhất, cập nhật `thanh_vien_phong`, tính thứ hạng và cộng XP. |
| **Practice** | `api/practice/submit.php` | `POST` | `bai_tap_id`, `ngon_ngu`, `ma_nguon` | Chạy tất cả `test_case` qua Sandbox Runner, gọi Gemini nhận xét, lưu `bai_nop` & cộng XP. |
| **Social** | `api/social/friends.php` | `POST` | `action` (`send`, `accept`, `reject`, `remove`), `target_id` | Quản lý quan hệ kết bạn trong `ket_ban` và gửi thông báo. |
| **AI** | `api/ai/chat.php` | `POST` | `message`, `phien_chat`, `chuong_id`, `bai_hoc_id` | Kiểm tra quota ngày, nạp ngữ cảnh học tập, gọi Gemini, lưu `lich_su_ai`. |
| **AI** | `api/ai/generate_quiz.php` | `POST` | `ten_de_thi`, `chuong_id`, `chu_de`, `muc_do`, `so_cau`, `thoi_gian` | Gọi Gemini sinh câu hỏi JSON, lưu vào `cau_hoi`/`dap_an`/`de_thi` với trạng thái `cho_duyet`. |
| **AI** | `api/ai/analyze_code.php` | `POST` | `ma_nguon` | Gọi Gemini phân tích lỗi logic, độ phức tạp Big-O và đề xuất tối ưu mã nguồn. |

---

## 5. Tổng quan sơ đồ ERD Cơ sở dữ liệu (`ctdlgt_ai`)

Cơ sở dữ liệu `ctdlgt_ai` gồm **29 bảng** InnoDB (`utf8mb4_unicode_ci`), đặt tên tiếng Việt không dấu `snake_case`. Xem đặc tả chi tiết toàn bộ 29 bảng, thuộc tính, khóa ngoại, chỉ mục và thống kê dữ liệu mẫu tại [docs/co_so_du_lieu.md](co_so_du_lieu.md).

```mermaid
erDiagram
    vai_tro ||--o{ nguoi_dung : "phan_quyen"
    nguoi_dung ||--o{ phien_dang_nhap : "co_thiet_bi"
    nguoi_dung ||--o{ tien_do_hoc : "hoc_bai"
    nguoi_dung ||--o{ mo_khoa_chuong : "mo_khoa"
    nguoi_dung ||--o{ ket_qua_thi : "lam_bai"
    nguoi_dung ||--o{ bai_nop : "nop_code"
    nguoi_dung ||--o{ lich_su_xp : "nhan_xp"
    nguoi_dung ||--o{ nguoi_dung_thanh_tich : "dat_huy_hieu"
    nguoi_dung ||--o{ tien_do_nhiem_vu : "lam_nhiem_vu"
    nguoi_dung ||--o{ chung_chi : "duoc_cap"
    nguoi_dung ||--o{ thong_bao : "nhan_tb"
    nguoi_dung ||--o{ lich_su_ai : "hoi_ai"
    nguoi_dung ||--o{ nhat_ky_hoat_dong : "ghi_log"
    nguoi_dung ||--o{ ket_ban : "ket_ban"

    chuong_hoc ||--o{ bai_hoc : "chua_bai"
    chuong_hoc ||--o{ tai_lieu_tham_khao : "co_tai_lieu"
    chuong_hoc ||--o{ cau_hoi : "thuoc_chuong"
    chuong_hoc ||--o{ de_thi : "kiem_tra_chuong"
    chuong_hoc ||--o{ bai_tap : "thuc_hanh"
    bai_hoc ||--o{ tien_do_hoc : "tien_trinh"

    cau_hoi ||--o{ dap_an : "co_lua_chon"
    de_thi ||--o{ de_thi_cau_hoi : "bao_gom"
    cau_hoi ||--o{ de_thi_cau_hoi : "duoc_chon"
    de_thi ||--o{ ket_qua_thi : "luu_diem"

    de_thi ||--o{ phong_thi : "su_dung_de"
    phong_thi ||--o{ thanh_vien_phong : "nguoi_choi"
    nguoi_dung ||--o{ thanh_vien_phong : "tham_gia"

    bai_tap ||--o{ test_case : "co_test"
    bai_tap ||--o{ bai_nop : "duoc_nop"

    thanh_tich ||--o{ nguoi_dung_thanh_tich : "mo_ta_huy_hieu"
    nhiem_vu ||--o{ tien_do_nhiem_vu : "theo_doi"
```

---

## 6. Thiết kế thành phần Backend & Gamification

### 6.1. Động cơ Gamification (`core/xp_engine.php`)
- **Cộng XP chống trùng lặp (`cong_xp_an_toan`):** Thực thi `INSERT IGNORE INTO lich_su_xp` với khóa duy nhất `(nguoi_dung_id, ma_chong_trung)` trong PDO Transaction. Chỉ khi `rowCount() > 0` mới cộng `tong_xp`, tính lại cấp độ theo công thức:
  $$\text{cap\_do} = \left\lfloor \sqrt{\frac{\text{tong\_xp}}{50}} \right\rfloor + 1$$
  và cập nhật tiến độ nhiệm vụ `nhan_xp`.
- **Chuỗi ngày học (`cap_nhat_streak`):** So sánh `ngay_hoc_gan_nhat` với ngày hiện tại: cùng ngày giữ nguyên, cách 1 ngày tăng `+1`, gián đoạn > 1 ngày đặt lại về `1`.
- **Xét cấp chứng chỉ (`kiem_tra_va_cap_chung_chi`):** Đối chiếu số chương đã vượt qua (`da_vuot_qua = 1`) với tổng số `chuong_hoc` đang hoạt động. Khi đủ 8/8 chương, sinh mã `AQ-CERT-YYYY-XXXXXX` cùng chữ ký số `hash_hmac('sha256', "$userId|$maChungChi|$ngayCap|$hoTen", APP_SECRET)`.

### 6.2. Thiết kế bảo mật đa lớp
- **Chống SQL Injection:** 100% câu truy vấn sử dụng PDO Prepared Statements (`PDO::ATTR_EMULATE_PREPARES => false`).
- **Chống XSS:** Mọi dữ liệu xuất ra HTML đều đi qua hàm helper `e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`).
- **Chống CSRF:** `core/csrf.php` tạo token 32-byte ngẫu nhiên trong Session và kiểm tra bằng `hash_equals()` qua trường ẩn form hoặc header `X-CSRF-Token`.
- **Bảo vệ thư mục tải lên & nhật ký:** `uploads/avatars/.htaccess` vô hiệu hóa PHP engine trong thư mục ảnh; `storage/logs/.htaccess` từ chối mọi truy cập HTTP trực tiếp.

---

## 7. Thiết kế giao diện người dùng (UI/UX Design)

- **Hệ màu Dark Mode (mặc định):** Nền chính `#0d1117`, bề mặt thẻ `#161b22`, bề mặt nổi `#1c2128`, viền `#30363d`, chữ chính `#e6edf3`, nhấn chính Teal/Cyan `#0ea5e9`, phụ Indigo `#6366f1`, thành công `#10b981`, cảnh báo `#f59e0b`, lỗi `#ef4444`.
- **Hệ màu Light Mode:** Nền chính `#f4f6fb`, bề mặt thẻ `#ffffff`, viền `#e2e8f0`, chữ chính `#0f172a`, giữ độ tương phản đạt chuẩn WCAG AA.
- **Bố cục chuẩn Responsive:**
  - **Sidebar trái (`250px`):** Điều hướng phân hệ, tự thu gọn thành drawer trên Mobile/Tablet.
  - **Topbar (`64px`):** Ô tìm kiếm nhanh (`Ctrl+K`), hiển thị Streak, XP, chuông thông báo, nút chuyển Dark/Light Mode và menu Avatar.
  - **Nội dung chính + Right Rail (`300px`):** Hiển thị thẻ Level, nhiệm vụ hằng ngày, mini BXH (ẩn trên trang Admin và màn hình hẹp để tối ưu diện tích thao tác).
  - **AI Bubble góc dưới phải:** Hiện ở các trang học tập/trực quan hóa và tự ẩn tuyệt đối khi học viên đang làm bài thi (`lam_bai.php`, `phong.php` trạng thái `dang_thi`) hoặc chưa nộp bài thực hành.
