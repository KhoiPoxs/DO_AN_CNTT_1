# PHÂN TÍCH HỆ THỐNG

Tài liệu này trình bày chi tiết phân tích yêu cầu và hệ thống các mô hình phân tích của nền tảng **AlgoQuest** (Use Case & Đặc tả Use Case, DFD mức 0 & mức 1, Biểu đồ hoạt động Activity, Biểu đồ tuần tự Sequence, Biểu đồ trạng thái State Machine, Biểu đồ lớp miền nghiệp vụ Class Diagram và Sơ đồ phân quyền RBAC).

---

## 1. Phân tích yêu cầu

### 1.1. Yêu cầu chức năng

1. **Tài khoản, xác thực & bảo mật phiên:**
   - Đăng ký tài khoản (`ten_tai_khoan`, `ho_ten`, `email` Gmail, mật khẩu ≥ 8 ký tự, đồng ý điều khoản) kèm xác thực email qua token SMTP (`verify_email.php`).
   - Đăng nhập truyền thống (chống brute-force khóa 15 phút sau 5 lần sai liên tiếp), Google OAuth 2.0, Ghi nhớ đăng nhập 30 ngày, Quên mật khẩu & đặt lại qua email, Đăng xuất.
   - Quản lý danh sách thiết bị đang đăng nhập (`phien_dang_nhap`) và thu hồi toàn bộ phiên đăng nhập.
2. **Dashboard người học & Gamification:**
   - Thống kê cá nhân: cấp độ, tổng XP, chuỗi ngày học (Streak), số chương đã mở/hoàn thành, tổng bài thi, điểm trung bình, tỷ lệ hoàn thành khóa học.
   - Biểu đồ điểm từng chương (Chart.js), lịch sử học gần đây, nút "Tiếp tục học", nhiệm vụ hằng ngày/tuần, 12 huy hiệu thành tích, bảng xếp hạng mini.
3. **Học lý thuyết & Lộ trình 8 chương:**
   - Lộ trình 8 chương dạng Journey Map (chỉ mở Chương 1 ban đầu; đạt ≥ 8.0/10 bài kiểm tra cuối chương mới mở chương tiếp theo).
   - Mỗi bài học gồm lý thuyết, ví dụ minh họa, ưu/nhược điểm, độ phức tạp thời gian & bộ nhớ, mã nguồn mẫu, câu hỏi ôn tập nhanh, tài liệu tham khảo chính thức (mở tab mới).
   - Đánh dấu hoàn thành (cộng XP duy nhất 1 lần), yêu thích bài học, ghi chú cá nhân, tìm kiếm toàn cục (`Ctrl+K`).
4. **Trực quan hóa thuật toán (Algorithm Visualizer):**
   - Hỗ trợ 8 nhóm: Mảng, Stack, Queue, Linked List, Sorting (Bubble, Selection, Insertion, Merge, Quick), Searching (Linear, Binary), BST (chèn, xóa, tìm, Preorder, Inorder, Postorder), Graph (tạo đỉnh/cạnh, DFS, BFS, Dijkstra).
   - Điều khiển: Bắt đầu, Tạm dừng, Tiếp tục, Chạy từng bước, Làm mới, chỉnh tốc độ; hiển thị trạng thái, giải thích từng bước, mã nguồn và Big-O.
5. **Tự học, Thi trắc nghiệm & Tự tạo đề:**
   - 6 loại câu hỏi: `mot_dap_an`, `nhieu_dap_an`, `dung_sai`, `do_phuc_tap`, `doc_hieu_ma`, `du_doan_ket_qua`.
   - 3 chế độ: Luyện tập không giới hạn thời gian, Thi thử/Kiểm tra theo cấu hình, Kiểm tra cuối chương (đạt ≥ 8.0/10 mở khóa chương sau).
   - Đồng hồ đếm ngược đối chiếu server, tự động nộp khi hết giờ, lưu lịch sử chi tiết, giải thích đáp án và gợi ý ôn tập khi chưa đạt.
   - Tự tạo đề thi thủ công hoặc nhờ Gemini AI sinh đề (đề AI ở trạng thái `cho_duyet` chờ Admin phê duyệt).
6. **Kết bạn & Phòng thi đấu nhiều người:**
   - Tìm kiếm người dùng, gửi/chấp nhận/từ chối lời mời kết bạn, xem danh sách bạn bè và hồ sơ công khai.
   - Tạo phòng với mã phòng duy nhất (`AQxxxx`), cấu hình chương/độ khó/số câu/thời gian; bạn bè nhập mã tham gia; chủ phòng bấm bắt đầu; đồng bộ danh sách & đồng hồ theo máy chủ qua AJAX Polling; cấm vào muộn, cấm nộp 2 lần; xếp hạng theo điểm rồi thời gian.
7. **Thực hành lập trình (Algo Coding Arena):**
   - Chọn nhóm kiến thức → viết mã nguồn trên CodeMirror (C++17, Python 3, Java) → nộp chấm qua Sandbox Runner API (Piston / Judge0) đối chiếu từng Test Case.
   - AI Gemini phân tích lỗi logic, độ phức tạp Big-O và gợi ý tối ưu (không thay thế điểm Test Case).
8. **Trợ lý AI Gemini theo ngữ cảnh:**
   - Bong bóng chat nổi góc dưới phải và trang hội thoại chuyên sâu lưu lịch sử theo phiên, nhận biết chương/bài/câu hỏi/mã nguồn đang xem.
   - Tự ẩn khi đang làm bài thi trắc nghiệm, phòng thi đấu hoặc chưa nộp bài Coding Arena; mở lại sau khi nộp bài.
9. **Bảng xếp hạng, Thành tích & Chứng chỉ PDF:**
   - Bảng xếp hạng 6 tiêu chí (Tổng XP, Điểm trắc nghiệm, Thi đấu phòng, Coding Arena, Tuần, Tháng).
   - Tự động cấp Chứng chỉ khi hoàn thành đủ 8/8 chương; in/xuất PDF và cổng tra cứu xác minh mã chứng chỉ công khai.
10. **Cài đặt cá nhân & Quản trị Admin:**
    - Chọn avatar mặc định hoặc upload + cắt ảnh 1:1 hình tròn (HTML5 Canvas), cập nhật hồ sơ, đổi email xác thực lại, quản lý thiết bị, tùy chọn thông báo, Dark/Light/Auto theme, quyền riêng tư.
    - Trang Admin (`/admin/*`): Dashboard thống kê & biểu đồ tăng trưởng, quản lý người dùng & phân quyền, quản lý chương/bài học/tài liệu tham khảo, quản lý câu hỏi & import CSV, duyệt đề thi AI, quản lý bài tập Coding & Test Case, cấu hình hệ thống, thu hồi/khôi phục chứng chỉ và nhật ký hoạt động.

---

### 1.2. Yêu cầu phi chức năng

- **Bảo mật:** Băm mật khẩu bằng `password_hash()` (Bcrypt), PDO Prepared Statements (`ATTR_EMULATE_PREPARES => false`), CSRF token cho mọi POST/AJAX ghi dữ liệu, `htmlspecialchars()` chống XSS, cookie Session `HttpOnly` + `SameSite=Lax`, chống Brute-force khóa tạm 15 phút, cô lập khóa API/SMTP phía server trong `config/env.local.php`, kiểm tra RBAC (`require_login()`, `require_admin()`) trên mọi endpoint.
- **Hiệu năng:** Đánh chỉ mục (INDEX) trên khóa ngoại và các cột xếp hạng/lọc (`tong_xp`, `chuong_id`, `ma_phong`, `nguoi_dung_id`, `da_doc`), AJAX Polling JSON gọn nhẹ (chu kỳ 2–3 giây), sử dụng Transaction cho các nghiệp vụ cập nhật nhiều bảng.
- **Khả năng triển khai & mở rộng:** Kiến trúc phân tầng tách biệt (`config/`, `core/`, `includes/`, `pages/`, `admin/`, `api/`), tự động nhận diện `BASE_URL` cho cả XAMPP, `php -S` và Shared Hosting.

---

## 2. Biểu đồ Use Case và Đặc tả Use Case

### 2.1. Biểu đồ Use Case tổng quát

```mermaid
flowchart LR
    Guest([Khách vãng lai])
    User([Học viên])
    Admin([Quản trị viên])

    subgraph Auth ["Xác thực & Tài khoản"]
        UC1["UC01: Đăng ký & Xác thực Email"]
        UC2["UC02: Đăng nhập / Google OAuth / Quên MK"]
        UC3["UC03: Cài đặt hồ sơ, Avatar 1:1, Thiết bị"]
    end

    subgraph Learning ["Học tập & Trực quan hóa"]
        UC4["UC04: Học lý thuyết 8 chương & Ghi chú"]
        UC5["UC05: Trực quan hóa thuật toán"]
        UC6["UC06: Hỏi đáp Trợ lý AI Gemini"]
    end

    subgraph Assessment ["Kiểm tra, Thi đấu & Thực hành"]
        UC7["UC07: Thi trắc nghiệm & Mở khóa chương 8/10"]
        UC8["UC08: Tự tạo đề & Nhờ AI sinh đề"]
        UC9["UC09: Kết bạn & Thi đấu phòng nhiều người"]
        UC10["UC10: Thực hành Coding Arena & Chấm Test Case"]
    end

    subgraph Progress ["Gamification & Chứng chỉ"]
        UC11["UC11: Dashboard, Nhiệm vụ, Huy hiệu, BXH"]
        UC12["UC12: Nhận & Xác minh Chứng chỉ PDF"]
    end

    subgraph AdminSys ["Quản trị Hệ thống"]
        UC13["UC13: Quản lý Người dùng & Phân quyền"]
        UC14["UC14: Quản lý Chương, Bài học, Tài liệu"]
        UC15["UC15: Quản lý Câu hỏi (CSV) & Duyệt đề AI"]
        UC16["UC16: Quản lý Bài tập Coding & Test Case"]
        UC17["UC17: Cấu hình Hệ thống & Xem Nhật ký"]
    end

    Guest --> UC1
    Guest --> UC2
    Guest --> UC12

    User --> UC2
    User --> UC3
    User --> UC4
    User --> UC5
    User --> UC6
    User --> UC7
    User --> UC8
    User --> UC9
    User --> UC10
    User --> UC11
    User --> UC12

    Admin --> UC13
    Admin --> UC14
    Admin --> UC15
    Admin --> UC16
    Admin --> UC17
    Admin -. kế thừa .-> User
```

### 2.2. Đặc tả chi tiết các Use Case cốt lõi

| Mã UC | Tên Use Case | Tác nhân | Tiền điều kiện | Luồng sự kiện chính | Ngoại lệ / Rẽ nhánh | Hậu điều kiện |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **UC01** | Đăng ký & Xác thực Email | Khách | Chưa đăng nhập; hệ thống bật `cho_phep_dang_ky=1`. | 1. Nhập username, họ tên, Gmail, mật khẩu, tích điều khoản.<br>2. Hệ thống kiểm tra CSRF, định dạng, trùng lặp.<br>3. Lưu `nguoi_dung` (`cho_xac_thuc`), mở Chương 1 trong `mo_khoa_chuong`, sinh token và gửi email SMTP.<br>4. Người dùng mở link `verify_email.php?token=...` để kích hoạt. | Trùng username/email -> báo lỗi; Token hết hạn/sai -> báo lỗi và yêu cầu đăng ký/gửi lại; chưa cấu hình SMTP -> thông báo rõ. | Tài khoản chuyển `hoat_dong`, `da_xac_thuc_email=1`. |
| **UC04** | Học lý thuyết & Hoàn thành bài học | Học viên | Đã đăng nhập; chương chứa bài học đã mở khóa. | 1. Chọn chương và mở bài học (`bai_hoc.php`).<br>2. Đọc lý thuyết, mã mẫu, làm câu ôn tập, ghi chú/yêu thích.<br>3. Bấm **Đánh dấu hoàn thành** (`api/progress/lesson_complete.php`).<br>4. Server cập nhật `tien_do_hoc`, cộng XP chống trùng, cập nhật Streak, nhiệm vụ, huy hiệu. | Chương chưa mở -> chặn truy cập; bấm hoàn thành lại lần 2 -> không cộng thêm XP (`xp_added = 0`). | Lưu tiến độ, tăng XP/Level và cập nhật `lich_su_xp`. |
| **UC07** | Thi cuối chương & Mở khóa chương | Học viên | Đã đăng nhập; chương $N$ đã mở khóa. | 1. Chọn bài kiểm tra cuối Chương $N$ (`lam_bai.php`).<br>2. Hệ thống ẩn AI Bubble, khởi động đồng hồ.<br>3. Học viên chọn đáp án và nộp bài (`api/quiz/submit.php`).<br>4. Server chấm điểm với bảng `dap_an`, lưu `ket_qua_thi`, mở lại AI.<br>5. Nếu điểm ≥ 8.0/10 → mở khóa Chương $N+1$ và kiểm tra cấp chứng chỉ. | Hết thời gian -> tự động nộp bài; điểm < 8.0/10 -> giữ khóa Chương $N+1$ và gợi ý ôn tập. | Lưu `ket_qua_thi`, cập nhật `mo_khoa_chuong`, cộng XP & xét chứng chỉ. |
| **UC08** | Nhờ AI sinh đề & Admin duyệt đề | Học viên, Admin | Học viên đăng nhập; `GEMINI_API_KEY` hợp lệ. | 1. Học viên chọn chương, chủ đề, mức độ, số câu ở `tao_de.php`.<br>2. `api/ai/generate_quiz.php` gọi Gemini sinh JSON câu hỏi, lưu vào `cau_hoi`, `dap_an`, `de_thi` với `trang_thai_duyet='cho_duyet'`.<br>3. Admin vào `admin/de_thi.php` kiểm tra và bấm **Duyệt**. | Chưa cấu hình API Key hoặc AI trả JSON lỗi -> thông báo lỗi rõ ràng; Admin bấm **Từ chối** -> chuyển `tu_choi`. | Đề thi & toàn bộ câu hỏi AI chuyển `da_duyet` trong Transaction. |
| **UC09** | Thi đấu phòng nhiều người | Học viên (Host & Player) | Đã đăng nhập. | 1. Host tạo phòng (`api/room/create.php`) nhận mã `AQxxxx`.<br>2. Bạn bè nhập mã (`api/room/join.php`) vào phòng chờ.<br>3. Client polling `api/room/state.php` mỗi 2.5s.<br>4. Host bấm **Bắt đầu** (`api/room/start.php`).<br>5. Người chơi làm bài và nộp (`api/room/submit.php`).<br>6. Hết giờ hoặc tất cả đã nộp → chốt bảng xếp hạng. | Phòng đang thi/đã đầy -> từ chối vào muộn; nộp lại lần 2 -> từ chối. | Lưu điểm, thứ hạng trong `thanh_vien_phong` và cộng XP thi đấu. |
| **UC10** | Thực hành Coding Arena | Học viên | Đã đăng nhập; `RUNNER_API_URL` được cấu hình. | 1. Chọn bài tập, ngôn ngữ (C++/Python/Java), viết code trên CodeMirror.<br>2. Bấm Nộp bài (`api/practice/submit.php`).<br>3. Server chạy từng `test_case` qua `core/code_runner.php`.<br>4. Tính điểm theo tỷ lệ test đạt, gọi AI nhận xét code.<br>5. Lưu `bai_nop` và cộng XP nếu đạt. | Chưa cấu hình Sandbox -> trả trạng thái `chua_cau_hinh_runner`; lỗi biên dịch/TLE -> hiển thị chi tiết test lỗi. | Lưu `bai_nop`, cập nhật nhiệm vụ coding & huy hiệu. |
| **UC12** | Cấp & Xác minh Chứng chỉ | Học viên, Khách | Học viên vượt qua 8/8 chương. | 1. Hệ thống tự gọi `kiem_tra_va_cap_chung_chi()`.<br>2. Sinh mã `AQ-CERT-YYYY-XXXXXX` và chữ ký số HMAC SHA-256 lưu vào `chung_chi`.<br>3. Học viên xem/in PDF ở `pages/chung_chi/index.php`.<br>4. Bất kỳ ai nhập mã ở `xac_minh.php` để kiểm chứng. | Chứng chỉ bị Admin thu hồi -> trang xác minh cảnh báo không còn hiệu lực. | Chứng chỉ hợp lệ được lưu trữ và xác minh công khai. |
| **UC15** | Quản lý câu hỏi & Import CSV | Admin | Đăng nhập quyền `quan_tri_vien`. | 1. Vào `admin/cau_hoi.php`.<br>2. Thêm/sửa/xóa từng câu hỏi hoặc upload file CSV 11 cột.<br>3. Hệ thống đọc CSV trong Transaction, lưu vào `cau_hoi` và `dap_an`. | Sai định dạng CSV hoặc lỗi DB -> `rollBack()` toàn bộ lô import. | Ngân hàng câu hỏi được cập nhật an toàn ở trạng thái `da_duyet`. |

---

## 3. Sơ đồ luồng dữ liệu (DFD)

### 3.1. DFD mức 0 (Biểu đồ ngữ cảnh - Context Diagram)

```mermaid
flowchart LR
    Guest["Khách vãng lai"]
    Learner["Học viên"]
    Admin["Quản trị viên"]
    ExtServices["Dịch vụ ngoài (Gemini AI, Google OAuth, SMTP, Sandbox Runner)"]

    System(("0.0 Hệ thống Học tập CTDL&GT AlgoQuest"))

    Guest -->|Đăng ký, Đăng nhập, Mã xác minh chứng chỉ| System
    System -->|Thông tin khóa học, Kết quả xác minh, BXH công khai| Guest

    Learner -->|Bài học, Ghi chú, Bài thi, Mã phòng, Mã nguồn, Câu hỏi AI| System
    System -->|Nội dung lý thuyết, Trực quan hóa, Điểm, BXH, Gợi ý AI, Chứng chỉ PDF| Learner

    Admin -->|Quản trị User, Nội dung, Câu hỏi CSV, Duyệt đề AI, Cấu hình| System
    System -->|Thống kê, Biểu đồ tăng trưởng, Nhật ký bảo mật| Admin

    System -->|Prompt ngữ cảnh, OAuth code, Email, Mã nguồn + Test Case| ExtServices
    ExtServices -->|Phản hồi AI, Hồ sơ Google, Trạng thái mail, Kết quả chạy Test| System
```

### 3.2. DFD mức 1 (Phân rã các tiến trình chính)

```mermaid
flowchart TB
    Learner([Học viên])
    Admin([Quản trị viên])
    GeminiExt([Google Gemini & Sandbox])

    P1(("1.0 Xác thực & Quản lý Tài khoản"))
    P2(("2.0 Học lý thuyết & Trực quan hóa"))
    P3(("3.0 Kiểm tra Trắc nghiệm & Mở khóa"))
    P4(("4.0 Thi đấu Phòng nhiều người"))
    P5(("5.0 Thực hành Coding Arena"))
    P6(("6.0 Trợ lý AI & Sinh đề"))
    P7(("7.0 Gamification & Chứng chỉ"))
    P8(("8.0 Quản trị Hệ thống"))

    D1[("D1: nguoi_dung, vai_tro, phien_dang_nhap")]
    D2[("D2: chuong_hoc, bai_hoc, tien_do_hoc, mo_khoa_chuong")]
    D3[("D3: cau_hoi, dap_an, de_thi, ket_qua_thi")]
    D4[("D4: phong_thi, thanh_vien_phong, ket_ban")]
    D5[("D5: bai_tap, test_case, bai_nop")]
    D6[("D6: lich_su_ai")]
    D7[("D7: lich_su_xp, thanh_tich, nhiem_vu, chung_chi")]
    D8[("D8: cau_hinh_he_thong, nhat_ky_hoat_dong")]

    Learner <--> P1
    P1 <--> D1
    P1 --> D8

    Learner <--> P2
    P2 <--> D2
    P2 -->|Hoàn thành bài| P7

    Learner <--> P3
    P3 <--> D3
    P3 -->|Đạt >= 8/10| D2
    P3 -->|Thưởng XP & Xét chứng chỉ| P7

    Learner <--> P4
    P4 <--> D4
    P4 <--> D3
    P4 -->|Hoàn thành trận| P7

    Learner <--> P5
    P5 <--> D5
    P5 <--> GeminiExt
    P5 -->|Đạt bài Coding| P7

    Learner <--> P6
    P6 <--> D6
    P6 <--> GeminiExt
    P6 -->|Lưu đề chờ duyệt| D3

    P7 <--> D7
    P7 <--> D1

    Admin <--> P8
    P8 <--> D1
    P8 <--> D2
    P8 <--> D3
    P8 <--> D5
    P8 <--> D7
    P8 <--> D8
```

---

## 4. Biểu đồ hoạt động (Activity Diagrams)

### 4.1. Cơ chế thi cuối chương và mở khóa chương tiếp theo

```mermaid
flowchart TD
    Start([Học viên chọn Bài kiểm tra cuối Chương N]) --> CheckUnlock{"Chương N đã mở khóa?"}
    CheckUnlock -- Chưa --> Deny([Thông báo cần vượt qua Chương N-1])
    CheckUnlock -- Đã mở --> HideAI["Ẩn bong bóng AI & Khởi tạo phiên thi"]
    HideAI --> StartTimer["Bắt đầu đếm ngược theo thời gian server"]
    StartTimer --> DoQuiz["Học viên chọn đáp án từng câu"]
    DoQuiz --> SubmitOrTimeout{"Nộp bài hoặc hết giờ?"}
    SubmitOrTimeout -- Chưa --> DoQuiz
    SubmitOrTimeout -- Đã nộp / Hết giờ --> Grade["Backend chấm điểm đối chiếu bảng dap_an"]
    Grade --> SaveResult["Transaction: Lưu ket_qua_thi + Cộng XP chống trùng"]
    SaveResult --> ShowAI["Mở lại Trợ lý AI để phân tích câu sai"]
    ShowAI --> CheckPass{"Điểm thang 10 >= 8.0?"}
    CheckPass -- Đạt --> UnlockNext["Mở khóa Chương N+1 trong mo_khoa_chuong & Kiểm tra cấp chứng chỉ"]
    CheckPass -- Chưa đạt --> SuggestReview["Gợi ý bài học cần ôn tập & Cho phép thi lại"]
    UnlockNext --> End([Kết thúc])
    SuggestReview --> End
```

### 4.2. Quy trình đăng nhập và chống tấn công Brute-force

```mermaid
flowchart TD
    Start([Người dùng gửi form đăng nhập]) --> Csrf{"CSRF Token hợp lệ?"}
    Csrf -- Không --> ErrCsrf([Chặn yêu cầu - 403])
    Csrf -- Có --> FindUser["Tìm tài khoản theo ten_tai_khoan hoặc email"]
    FindUser --> Exists{"Tài khoản tồn tại?"}
    Exists -- Không --> FailMsg([Báo sai thông tin đăng nhập])
    Exists -- Có --> CheckLock{"trang_thai = bi_khoa hoặc khoa_den_luc > NOW()?"}
    CheckLock -- Có --> LockedMsg([Thông báo tài khoản bị khóa + Thời gian mở lại])
    CheckLock -- Không --> VerifyPw{"password_verify() khớp?"}
    VerifyPw -- Không --> IncFail["Tăng so_lan_dang_nhap_sai"]
    IncFail --> Over5{"so_lan_dang_nhap_sai >= 5?"}
    Over5 -- Có --> TempLock["Đặt khoa_den_luc = NOW() + 15 phút & Ghi log security"]
    Over5 -- Không --> FailMsg
    TempLock --> LockedMsg
    VerifyPw -- Có --> CheckVerify{"da_xac_thuc_email = 1?"}
    CheckVerify -- Không --> NeedVerify([Yêu cầu xác thực email trước khi đăng nhập])
    CheckVerify -- Có --> ResetFail["Reset số lần sai, tạo phiên phien_dang_nhap & cập nhật Streak"]
    ResetFail --> RoleRoute{"Vai trò là Admin?"}
    RoleRoute -- Có --> GoAdmin([Chuyển hướng /admin/index.php])
    RoleRoute -- Không --> GoDash([Chuyển hướng /dashboard.php])
```

---

## 5. Biểu đồ tuần tự (Sequence Diagrams)

### 5.1. Phòng thi đấu nhiều người (AJAX Polling đồng bộ server)

```mermaid
sequenceDiagram
    actor Host as Chủ phòng (User A)
    actor Guest as Người chơi (User B)
    participant UI as Giao diện Phòng thi (JS)
    participant API as api/room/*.php
    participant DB as MySQL (ctdlgt_ai)

    Host->>API: POST create.php (chương, độ khó, số câu, thời gian)
    API->>DB: INSERT de_thi + phong_thi (ma_phong duy nhất, trạng thái='cho') + Host
    API-->>Host: Chuyển tới phong.php?id=... (Mã phòng AQxxxx)

    Guest->>API: POST join.php (ma_phong)
    API->>DB: Kiểm tra trạng thái='cho' & chưa đầy -> INSERT thanh_vien_phong
    API-->>Guest: Vào phòng chờ

    loop Mỗi 2.5 giây (AJAX Polling)
        UI->>API: GET state.php?room_id=...
        API->>DB: Truy vấn phong_thi + thanh_vien_phong + UNIX_TIMESTAMP(NOW())
        API-->>UI: JSON trạng thái, danh sách người chơi, seconds_left
    end

    Host->>API: POST start.php (room_id)
    API->>DB: Kiểm tra chu_phong_id -> UPDATE trang_thai='dang_thi', bat_dau_luc, ket_thuc_luc
    API-->>UI: Chuyển toàn bộ thành viên sang màn hình làm bài

    Guest->>API: POST submit.php (room_id, answers)
    API->>DB: Kiểm tra da_nop_bai=0 -> Chấm điểm -> UPDATE thanh_vien_phong + Cộng XP
    API-->>Guest: Trả về điểm cá nhân & số câu đúng

    API->>DB: Khi hết giờ hoặc tất cả đã nộp -> Cập nhật thu_hang (diem_so DESC, thoi_gian ASC)
    API-->>UI: Hiển thị Bảng xếp hạng phòng thi
```

### 5.2. Thực hành Coding Arena & AI Phân tích lời giải

```mermaid
sequenceDiagram
    actor Learner as Học viên
    participant Editor as CodeMirror IDE
    participant API as api/practice/submit.php
    participant Runner as Sandbox Runner API (Piston/Judge0)
    participant Gemini as Google Gemini API
    participant DB as MySQL (ctdlgt_ai)

    Learner->>Editor: Chọn ngôn ngữ (C++/Python/Java) & viết mã nguồn
    Learner->>API: POST submit.php (bai_tap_id, ngon_ngu, ma_nguon, csrf_token)
    API->>DB: Lấy thông tin bài tập & danh sách test_case
    loop Từng Test Case
        API->>Runner: POST mã nguồn + stdin trong sandbox cô lập
        Runner-->>API: stdout, stderr, exit_code, time_ms
        API->>API: Chuẩn hóa & so sánh stdout với dau_ra_mong_doi
    end
    API->>API: Tính điểm = (so_test_dat / tong_test) * diem_toi_da
    opt Nếu GEMINI_API_KEY đã cấu hình
        API->>Gemini: Gửi đề bài + code + kết quả test (chỉ nhận xét, không cho điểm)
        Gemini-->>API: Phân tích lỗi logic, độ phức tạp Big-O & gợi ý tối ưu
    end
    API->>DB: Transaction: INSERT bai_nop + Cộng XP chống trùng + Kiểm tra huy hiệu
    API-->>Learner: JSON chi tiết từng test case, điểm số & nhận xét AI
```

### 5.3. Hỏi đáp Trợ lý AI Gemini theo ngữ cảnh

```mermaid
sequenceDiagram
    actor Learner as Học viên
    participant Bubble as AI Bubble / AI Page
    participant API as api/ai/chat.php
    participant DB as MySQL (ctdlgt_ai)
    participant Gemini as Google Gemini API

    Learner->>Bubble: Gửi câu hỏi kèm ngữ cảnh (chuong_id, bai_hoc_id, phien_chat)
    Bubble->>API: POST chat.php (JSON + CSRF)
    API->>DB: Kiểm tra giới hạn lượt hỏi AI/ngày (cau_hinh_he_thong + lich_su_ai)
    alt Vượt giới hạn ngày
        API-->>Bubble: HTTP 429 Thông báo hết lượt hôm nay
    else Còn lượt
        API->>DB: Đọc nội dung bài học/chương + lịch sử hội thoại gần nhất
        API->>Gemini: Gửi System Prompt (chống lộ đáp án thi) + Ngữ cảnh + Câu hỏi
        Gemini-->>API: Nội dung giải thích bằng tiếng Việt
        API->>DB: INSERT 2 bản ghi (user & assistant) vào lich_su_ai
        API-->>Bubble: JSON trả lời AI + số lượt còn lại
    end
```

---

## 6. Biểu đồ trạng thái (State Machine Diagrams)

### 6.1. Vòng đời Phòng thi đấu (`phong_thi.trang_thai`)

```mermaid
stateDiagram-v2
    [*] --> cho : Chủ phòng tạo phòng (ma_phong duy nhất)
    cho --> cho : Học viên nhập mã tham gia (<= so_nguoi_toi_da)
    cho --> dang_thi : Chủ phòng bấm Bắt đầu (đặt bat_dau_luc, ket_thuc_luc)
    dang_thi --> dang_thi : Thành viên làm bài & nộp 1 lần (chặn người mới vào)
    dang_thi --> ket_thuc : Hết thời gian server hoặc tất cả thành viên đã nộp
    ket_thuc --> [*] : Chốt bảng xếp hạng & trao XP
```

### 6.2. Vòng đời Tài khoản (`nguoi_dung.trang_thai`)

```mermaid
stateDiagram-v2
    [*] --> cho_xac_thuc : Đăng ký bằng Email + Mật khẩu
    [*] --> hoat_dong : Đăng nhập lần đầu bằng Google OAuth 2.0 / Admin tạo trực tiếp
    cho_xac_thuc --> hoat_dong : Xác thực thành công token email (verify_email.php)
    hoat_dong --> bi_khoa : Admin khóa tài khoản (hoặc khóa tạm 15p khi sai MK >= 5 lần)
    bi_khoa --> hoat_dong : Admin mở khóa (hoặc hết thời gian khóa tạm)
```

### 6.3. Vòng đời Đề thi do AI tạo (`de_thi.trang_thai_duyet`)

```mermaid
stateDiagram-v2
    [*] --> cho_duyet : Học viên dùng Gemini AI sinh đề mới
    cho_duyet --> da_duyet : Admin phê duyệt (duyệt luôn toàn bộ câu hỏi AI vào ngân hàng)
    cho_duyet --> tu_choi : Admin từ chối đề không đạt chất lượng
    tu_choi --> da_duyet : Admin chỉnh sửa và phê duyệt lại
```

---

## 7. Biểu đồ lớp miền nghiệp vụ (Class Diagram)

```mermaid
classDiagram
    class VaiTro {
        +int id
        +string ma_vai_tro
        +string ten_vai_tro
    }

    class NguoiDung {
        +int id
        +string ten_tai_khoan
        +string ho_ten
        +string email
        +string mat_khau_hash
        +int tong_xp
        +int cap_do
        +int chuoi_ngay_hoc
        +string trang_thai
        +dangNhap()
        +capNhatHoSo()
        +doiAvatar1x1()
    }

    class ChuongHoc {
        +int id
        +int thu_tu
        +string ma_chuong
        +string ten_chuong
        +decimal diem_dat_toi_thieu
        +kiemTraMoKhoa(userId)
    }

    class BaiHoc {
        +int id
        +string ma_bai
        +string tieu_de
        +text noi_dung_ly_thuyet
        +string do_phuc_tap_thoi_gian
        +string do_phuc_tap_bo_nho
        +int xp_thuong
        +danhDauHoanThanh(userId)
    }

    class CauHoi {
        +int id
        +string loai_cau_hoi
        +string muc_do
        +text noi_dung
        +text giai_thich
        +string nguon_tao
        +string trang_thai_duyet
    }

    class DapAn {
        +int id
        +text noi_dung
        +bool la_dap_an_dung
        +int thu_tu
    }

    class DeThi {
        +int id
        +string ma_de
        +string ten_de_thi
        +string loai_de
        +int so_cau_hoi
        +int thoi_gian_phut
        +bool do_ai_tao
        +string trang_thai_duyet
        +chamDiem(answers)
    }

    class KetQuaThi {
        +int id
        +string che_do_thi
        +decimal thang_diem_10
        +int so_cau_dung
        +bool da_dat
        +int xp_nhan_duoc
    }

    class PhongThi {
        +int id
        +string ma_phong
        +string trang_thai
        +datetime bat_dau_luc
        +datetime ket_thuc_luc
        +batDauThi()
        +xepHangThanhVien()
    }

    class BaiTapCoding {
        +int id
        +string ma_bai_tap
        +string nhom_kien_thuc
        +string muc_do
        +int diem_toi_da
        +chaySandboxRunner(code, lang)
    }

    class TestCase {
        +int id
        +text dau_vao
        +text dau_ra_mong_doi
        +bool la_test_mau
    }

    class BaiNop {
        +int id
        +string ngon_ngu
        +string trang_thai
        +decimal diem_so
        +int so_test_dat
        +text nhan_xet_ai
    }

    class ChungChi {
        +int id
        +string ma_chung_chi
        +date ngay_cap
        +string trang_thai
        +string chu_ky_so
        +xacMinhHopLe()
    }

    VaiTro "1" --> "*" NguoiDung : phân quyền
    ChuongHoc "1" *-- "*" BaiHoc : chứa
    ChuongHoc "1" --> "*" CauHoi : thuộc
    CauHoi "1" *-- "2..4" DapAn : có
    DeThi "*" -- "*" CauHoi : gồm câu hỏi
    NguoiDung "1" --> "*" KetQuaThi : thực hiện
    DeThi "1" --> "*" KetQuaThi : tạo kết quả
    DeThi "1" --> "*" PhongThi : dùng cho phòng
    NguoiDung "*" -- "*" PhongThi : tham gia
    BaiTapCoding "1" *-- "*" TestCase : có bộ test
    NguoiDung "1" --> "*" BaiNop : nộp bài
    BaiTapCoding "1" --> "*" BaiNop : nhận bài nộp
    NguoiDung "1" --> "0..1" ChungChi : được cấp
```

---

## 8. Sơ đồ phân quyền người dùng (RBAC)

```mermaid
flowchart TD
    Request([HTTP Request tới Page hoặc API]) --> SessionCheck["core/session.php kiểm tra PHP Session & Remember Token"]
    SessionCheck --> RoleResolve{"Xác định Vai trò"}
    RoleResolve -- Chưa đăng nhập --> GuestScope["Phạm vi Guest: Trang chủ, Đăng nhập/Đăng ký, Quên MK, Xác minh chứng chỉ, BXH công khai"]
    RoleResolve -- hoc_vien --> UserScope["Phạm vi Học viên: Dashboard, Học 8 chương, Trực quan hóa, Thi trắc nghiệm, Tạo đề, Phòng thi, Coding Arena, AI Chat, Bạn bè, Cài đặt, Chứng chỉ"]
    RoleResolve -- quan_tri_vien --> AdminScope["Phạm vi Quản trị: Toàn quyền Học viên + /admin/* (Người dùng, Câu hỏi/CSV, Duyệt đề AI, Bài tập/TestCase, Nội dung, Cấu hình & Nhật ký)"]

    UserScope --> AdminGuard{"Truy cập /admin/* hoặc API admin?"}
    AdminGuard -- Có --> Block403["Trả HTTP 403 / Chuyển hướng báo không có quyền + Ghi log"]
    AdminGuard -- Không --> AllowExec["Cho phép thực thi & kiểm tra CSRF cho mọi ghi dữ liệu"]
```
