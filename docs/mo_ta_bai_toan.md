# MÔ TẢ BÀI TOÁN ĐỒ ÁN

**Đề tài:** Xây dựng Website hỗ trợ học lý thuyết Cấu trúc dữ liệu và Giải thuật có tích hợp Trí tuệ nhân tạo  
**Tên hệ thống:** AlgoQuest – Chinh phục Cấu trúc dữ liệu và Giải thuật  
**Công nghệ cốt lõi:** HTML5, CSS3, JavaScript (ES6+), PHP 8.2+, MySQL / MariaDB (`utf8mb4`), AJAX / Fetch API, Chart.js, CodeMirror, Google Gemini API, Google OAuth 2.0, SMTP Mail, Sandbox Runner API (Piston / Judge0)

---

## 1. Đặt vấn đề và Lý do chọn đề tài

Môn học **Cấu trúc dữ liệu và Giải thuật (CTDL&GT)** là học phần cốt lõi trong chương trình đào tạo Công nghệ thông tin, Khoa học máy tính và Kỹ thuật phần mềm. Kiến thức của học phần này không chỉ là nền tảng để học các môn chuyên ngành sâu hơn (Hệ điều hành, Cơ sở dữ liệu, Trí tuệ nhân tạo, Trình biên dịch) mà còn là tiêu chí trọng tâm trong các kỳ phỏng vấn tuyển dụng kỹ sư phần mềm.

Tuy nhiên, quá trình dạy và học môn CTDL&GT hiện nay vẫn tồn tại nhiều khó khăn thực tế:

1. **Tính trừu tượng cao, khó hình dung bằng tài liệu tĩnh:** Các khái niệm như cấp phát bộ nhớ mảng, thao tác con trỏ trong danh sách liên kết, cơ chế LIFO/FIFO, cây gọi hàm đệ quy (Call Stack), cây tìm kiếm nhị phân (BST/AVL), duyệt đồ thị (DFS/BFS), đường đi ngắn nhất (Dijkstra) hay độ phức tạp tiệm cận (Big-O, Big-Omega, Big-Theta) rất khó nắm bắt nếu chỉ đọc giáo trình văn bản hoặc slide tĩnh.
2. **Thiếu công cụ trực quan hóa gắn liền với bài giảng:** Người học thường phải mở rời rạc nhiều trang web khác nhau (đọc lý thuyết ở một nơi, xem mô phỏng ở nơi khác, làm trắc nghiệm và lập trình ở nền tảng thứ ba), dẫn đến đứt gãy mạch tiếp thu.
3. **Thiếu động lực duy trì việc tự học:** Các website học liệu truyền thống còn đơn điệu, thiếu lộ trình chinh phục theo từng chặng rõ ràng, không có cơ chế đánh giá năng lực trước khi chuyển chương và thiếu yếu tố trò chơi hóa (Gamification: XP, cấp độ, chuỗi ngày học Streak, nhiệm vụ, huy hiệu, thi đấu cùng bạn bè).
4. **Hạn chế trong phản hồi tức thời và cá nhân hóa:** Khi học viên trả lời sai câu hỏi trắc nghiệm, không hiểu một đoạn mã nguồn hoặc gặp lỗi tư duy khi làm bài tập lập trình, họ thường thiếu một người hướng dẫn phản hồi ngay theo đúng ngữ cảnh bài học bằng tiếng Việt.

Từ thực tiễn trên, việc xây dựng nền tảng **AlgoQuest** kết hợp **Học lý thuyết theo lộ trình 8 chương**, **Trực quan hóa thuật toán từng bước**, **Thi trắc nghiệm mở khóa chương (≥ 8/10)**, **Thi đấu phòng nhiều người**, **Thực hành Coding Arena có Test Case cô lập**, **Gamification + Chứng chỉ PDF** và **Trợ lý AI Google Gemini theo ngữ cảnh** là cần thiết và mang lại giá trị ứng dụng cao.

---

## 2. Khảo sát hiện trạng và So sánh giải pháp

| Tiêu chí so sánh | Giáo trình / LMS truyền thống | VisuAlgo | W3Schools / GeeksforGeeks | LeetCode / HackerRank | **AlgoQuest (Hệ thống đề xuất)** |
| :--- | :---: | :---: | :---: | :---: | :---: |
| Ngôn ngữ tiếng Việt chuẩn học phần đại học | Có | Một phần | Không | Không | **Có (100% tiếng Việt)** |
| Lộ trình 8 chương có điều kiện mở khóa (≥ 8/10) | Hạn chế | Không | Không | Không | **Có** |
| Trực quan hóa thuật toán tương tác từng bước | Không | Rất mạnh | Cơ bản | Không | **Có (8 nhóm thuật toán cốt lõi)** |
| Ngân hàng trắc nghiệm 6 dạng & tự tạo đề | Cơ bản | Hạn chế | Cơ bản | Không | **Có (thủ công, CSV & AI sinh đề)** |
| Thi đấu trực tuyến nhiều người theo mã phòng | Không | Không | Không | Có (Contest lớn) | **Có (Phòng thi nhóm bạn bè)** |
| Thực hành lập trình chấm Test Case cô lập | Không | Không | Hạn chế | Rất mạnh | **Có (Sandbox Runner + AI review)** |
| Trợ lý AI theo ngữ cảnh & chống gian lận khi thi | Không | Không | Không | Trả phí | **Có (Gemini API, tự ẩn khi đang thi)** |
| Gamification (XP, Streak, Nhiệm vụ, Huy hiệu, Chứng chỉ) | Rất ít | Không | Không | Một phần | **Có đầy đủ + Chứng chỉ PDF xác minh** |

---

## 3. Mục tiêu xây dựng hệ thống

### 3.1. Mục tiêu nghiệp vụ & đào tạo
1. **Chuẩn hóa lộ trình 8 chương CTDL&GT:** Biên soạn 24 bài học lý thuyết có hệ thống (3 bài/chương) bao gồm khái niệm, ví dụ minh họa, ưu/nhược điểm, độ phức tạp thời gian & bộ nhớ, mã nguồn mẫu, câu hỏi ôn tập nhanh và 16 tài liệu tham khảo chính thức từ các nguồn uy tín.
2. **Nâng cao khả năng trực quan hóa:** Xây dựng phòng thí nghiệm mô phỏng chính xác 8 nhóm cấu trúc dữ liệu & thuật toán (Mảng, Stack, Queue, Linked List, Sorting, Searching, BST, Graph) với đầy đủ điều khiển `Bắt đầu`, `Tạm dừng`, `Tiếp tục`, `Từng bước`, `Làm mới`, chỉnh tốc độ và giải thích từng bước.
3. **Đảm bảo chất lượng đầu ra từng chương:** Áp dụng cơ chế thi cuối chương bắt buộc đạt từ **8.0/10 điểm** trở lên mới mở khóa chương kế tiếp; sau khi vượt qua toàn bộ 8/8 chương sẽ tự động cấp Chứng chỉ PDF có mã xác minh công khai.
4. **Kích thích học tập chủ động và cộng tác:** Tích hợp hệ thống Gamification (XP chống cộng trùng, cấp độ, streak, nhiệm vụ ngày/tuần, 12 huy hiệu, bảng xếp hạng đa tiêu chí) cùng tính năng kết bạn và thi đấu phòng nhiều người.

### 3.2. Mục tiêu kỹ thuật
1. Vận hành ổn định trên môi trường **XAMPP/Laragon (localhost)** với PHP 8.2+ và MySQL/MariaDB, đồng thời sẵn sàng triển khai lên Shared Hosting / VPS mà không phụ thuộc tiến trình nền phức tạp.
2. Tích hợp an toàn các dịch vụ ngoài qua giao tiếp phía server (`cURL` / SMTP socket): **Google Gemini API**, **Google OAuth 2.0**, **SMTP Mail** và **Sandbox Runner API (Piston / Judge0)**.
3. Tuân thủ các nguyên tắc bảo mật web cốt lõi: chống SQL Injection, XSS, CSRF, Brute-force, kiểm soát truy cập phân quyền RBAC và toàn vẹn dữ liệu bằng Transaction.

---

## 4. Đối tượng sử dụng và Phạm vi vai trò

| Đối tượng | Mã vai trò (`vai_tro`) | Mô tả & Quyền hạn chính |
| :--- | :--- | :--- |
| **Khách vãng lai (Guest)** | *(Chưa đăng nhập)* | Xem trang giới thiệu (`index.php`), xem bảng xếp hạng công khai (ẩn thông tin nhạy cảm), tra cứu xác minh mã chứng chỉ (`xac_minh.php`), đăng ký tài khoản, đăng nhập hoặc khôi phục mật khẩu. |
| **Học viên (User)** | `hoc_vien` | Toàn bộ quyền của Khách + sử dụng Dashboard cá nhân, học lý thuyết 8 chương, lưu ghi chú & yêu thích, trực quan hóa thuật toán, làm trắc nghiệm mở khóa chương, tự tạo đề & nhờ AI sinh đề, kết bạn & thi đấu phòng nhiều người, thực hành Coding Arena, hỏi Trợ lý AI Gemini, quản lý hồ sơ/avatar 1:1/thiết bị và nhận Chứng chỉ PDF. |
| **Quản trị viên (Admin)** | `quan_tri_vien` | Toàn bộ quyền của Học viên + truy cập phân hệ `/admin/*`: xem thống kê & biểu đồ tăng trưởng, quản lý tài khoản & phân quyền, quản lý chương/bài học/tài liệu tham khảo, quản lý ngân hàng câu hỏi & import CSV, phê duyệt đề thi AI, quản lý bài tập Coding & Test Case, cấu hình hệ thống, thu hồi/khôi phục chứng chỉ và theo dõi nhật ký bảo mật. |

---

## 5. Phạm vi chức năng theo 10 phân hệ

1. **Phân hệ Xác thực, Bảo mật phiên & Hồ sơ cá nhân:** Đăng ký (xác thực email qua SMTP), đăng nhập truyền thống (chống brute-force), đăng nhập Google OAuth 2.0, Ghi nhớ đăng nhập 30 ngày, Quên mật khẩu, quản lý thiết bị đăng nhập, đổi avatar mặc định hoặc upload + cắt ảnh 1:1 hình tròn, chuyển đổi Dark/Light/Auto Mode.
2. **Phân hệ Dashboard & Gamification:** Tổng quan cấp độ, tổng XP, streak ngày học, tỷ lệ hoàn thành, biểu đồ điểm theo chương (Chart.js), nút "Tiếp tục học", nhiệm vụ hằng ngày/tuần, 12 huy hiệu thành tích, bảng xếp hạng đa tiêu chí.
3. **Phân hệ Học lý thuyết 8 chương:** Lộ trình dạng Journey Map, chi tiết chương & bài học, đánh dấu hoàn thành (cộng XP duy nhất 1 lần), ghi chú cá nhân, đánh dấu yêu thích, tìm kiếm toàn cục (`Ctrl+K`) và liên kết tài liệu tham khảo uy tín.
4. **Phân hệ Trực quan hóa thuật toán:** 8 nhóm thuật toán, nhập dữ liệu tùy chỉnh, ghi nhận chuỗi trạng thái thực (`steps` timeline), hiển thị trực quan bằng HTML/CSS/SVG/Canvas, hiển thị độ phức tạp và giải thích từng bước.
5. **Phân hệ Tự học, Thi trắc nghiệm & Tự tạo đề:** Ngân hàng 6 loại câu hỏi (`mot_dap_an`, `nhieu_dap_an`, `dung_sai`, `do_phuc_tap`, `doc_hieu_ma`, `du_doan_ket_qua`), 3 chế độ (Luyện tập, Thi thử, Kiểm tra cuối chương), tự tạo đề thủ công hoặc dùng AI sinh đề chờ duyệt.
6. **Phân hệ Kết bạn & Phòng thi đấu nhiều người:** Tìm bạn, gửi/chấp nhận/từ chối lời mời kết bạn, tạo phòng có mã phòng duy nhất, đồng bộ danh sách & đồng hồ đếm ngược theo thời gian server qua AJAX Polling, xếp hạng phòng thi.
7. **Phân hệ Thực hành lập trình (Algo Coding Arena):** Soạn thảo code trên CodeMirror (C++17, Python 3, Java), gửi chấm thực tế qua Sandbox Runner API trên từng Test Case, nhận phân tích độ phức tạp & góp ý từ Gemini AI.
8. **Phân hệ Trợ lý AI Gemini theo ngữ cảnh:** Bong bóng chat nổi và trang hội thoại chuyên sâu lưu lịch sử theo phiên, tự nhận biết chương/bài đang học, tự động ẩn và chặn gợi ý đáp án trong lúc đang thi.
9. **Phân hệ Chứng chỉ hoàn thành khóa học:** Tự động cấp chứng chỉ khi vượt qua đủ 8/8 chương, sinh mã chứng chỉ duy nhất + chữ ký số HMAC SHA-256, hỗ trợ in/xuất PDF và cổng xác minh công khai.
10. **Phân hệ Quản trị hệ thống (Admin Panel):** Quản trị toàn diện 7 nhóm dữ liệu cốt lõi kèm bộ lọc, import CSV hàng loạt, duyệt đề AI, kiểm tra trạng thái tích hợp API/SMTP và xem nhật ký hoạt động/bảo mật.

---

## 6. Quy tắc nghiệp vụ cốt lõi (Business Rules)

| Mã | Quy tắc nghiệp vụ | Cơ chế thực thi trong hệ thống |
| :--- | :--- | :--- |
| **BR01** | Mỗi tài khoản có `ten_tai_khoan` và `email` duy nhất; mật khẩu không bao giờ lưu dạng bản rõ. | `UNIQUE KEY` trong `nguoi_dung`; băm mật khẩu bằng `password_hash()` (Bcrypt). |
| **BR02** | Nhập sai mật khẩu quá 5 lần liên tiếp sẽ bị khóa tạm 15 phút để chống Brute-force. | Cột `so_lan_dang_nhap_sai`, `khoa_den_luc` trong `core/auth.php` + ghi `nhat_ky_hoat_dong` mức `security`. |
| **BR03** | Học viên mới chỉ được mở sẵn **Chương 1**; muốn mở Chương $N+1$ phải đạt tối thiểu **8.0/10** bài kiểm tra cuối Chương $N$. | Bảng `mo_khoa_chuong` + kiểm tra ở `core/permission.php` và `api/quiz/submit.php`. |
| **BR04** | Mỗi hành động thưởng XP (hoàn thành bài học, vượt chương, hoàn thành nhiệm vụ, mở huy hiệu, đạt bài Coding) chỉ cộng **1 lần duy nhất**, không thể farm điểm bằng F5. | Khóa `UNIQUE (nguoi_dung_id, ma_chong_trung)` trên bảng `lich_su_xp` kết hợp Transaction trong `core/xp_engine.php`. |
| **BR05** | Cấp độ (Level) được tính tự động từ tổng XP theo công thức $\text{Level} = \lfloor\sqrt{\text{tong\_xp} / 50}\rfloor + 1$. | Hàm `tinh_cap_do_tu_xp()` đồng bộ trong Transaction cộng XP. |
| **BR06** | Khi đang làm bài thi trắc nghiệm, thi đấu phòng hoặc chưa nộp bài thực hành, Trợ lý AI phải ẩn và không được lộ đáp án. | Cờ `$hideAiBubble` trên giao diện và kiểm tra ngữ cảnh phía server ở `api/ai/chat.php`. |
| **BR07** | Đề thi và câu hỏi do Gemini AI sinh ra phải ở trạng thái `cho_duyet`; chỉ sau khi Admin phê duyệt mới chính thức đưa vào ngân hàng câu hỏi chung. | Cột `trang_thai_duyet` trên `de_thi` và `cau_hoi`; duyệt trong Transaction tại `admin/de_thi.php`. |
| **BR08** | Phòng thi đấu khi đã chuyển sang `dang_thi` không cho người mới vào muộn; mỗi thành viên chỉ được nộp bài 1 lần trong thời hạn server. | Kiểm tra trạng thái `phong_thi`, `ket_thuc_luc` và cờ `da_nop_bai` trên `thanh_vien_phong`. |
| **BR09** | Xếp hạng trong phòng thi đấu ưu tiên **điểm số cao hơn**, nếu bằng điểm thì ưu tiên **thời gian hoàn thành ngắn hơn**. | `ORDER BY diem_so DESC, thoi_gian_hoan_thanh_giay ASC` có chỉ mục `idx_tv_rank`. |
| **BR10** | Điểm bài tập Coding Arena phụ thuộc 100% vào số Test Case chạy đúng trong Sandbox Runner; AI chỉ phân tích và gợi ý tối ưu. | Không bao giờ thực thi `exec()`/`shell_exec()` mã người dùng trên PHP; chỉ gọi `core/code_runner.php`. |
| **BR11** | Chứng chỉ chỉ được cấp tự động khi học viên vượt qua toàn bộ 8/8 chương đang hoạt động và có thể bị Admin thu hồi/khôi phục. | `kiem_tra_va_cap_chung_chi()` sinh mã `AQ-CERT-YYYY-XXXXXX` + chữ ký HMAC SHA-256 trong `chung_chi`. |
| **BR12** | Mọi thao tác quản trị (`/admin/*`) đều yêu cầu quyền `quan_tri_vien` và xác thực CSRF Token. | Middleware `require_admin()` và `require_csrf()` ở đầu mọi handler `POST`/API. |

---

## 7. Các bài toán kỹ thuật cần giải quyết

1. **Đảm bảo tính chính xác và toàn vẹn của chấm điểm & Gamification:** Toàn bộ đáp án đúng chỉ tồn tại ở phía server, việc chấm điểm trắc nghiệm (kể cả câu hỏi nhiều đáp án), mở khóa chương, cộng XP và xét huy hiệu được xử lý đồng bộ bằng PDO Transaction.
2. **Mô phỏng trực quan hóa chính xác theo từng bước:** Engine `assets/js/visualizer.js` chạy thuật toán thật để sinh mảng `steps` chứa trạng thái dữ liệu, con trỏ đang so sánh/hoán đổi/duyệt và lời giải thích chi tiết từng bước, từ đó hỗ trợ tua từng bước (`Step`), tạm dừng và điều chỉnh tốc độ mượt mà.
3. **Đồng bộ phòng thi nhiều người trên hạ tầng PHP/Shared Hosting:** Sử dụng cơ chế AJAX Polling nhẹ (chu kỳ 2–3 giây) đối chiếu trực tiếp với `NOW()` của máy chủ MySQL để tránh lệch đồng hồ phía máy khách và không yêu cầu cài đặt WebSocket daemon riêng.
4. **Sẵn sàng vận hành khi chưa cấu hình dịch vụ bên thứ ba:** Khi chưa cung cấp `GEMINI_API_KEY`, `SMTP_*`, `GOOGLE_CLIENT_*` hoặc `RUNNER_API_URL`, hệ thống phản hồi thông báo hướng dẫn cấu hình rõ ràng, giữ nguyên tính ổn định và trung thực dữ liệu.

---

## 8. Kết quả dự kiến

1. **Ứng dụng web hoàn chỉnh `AlgoQuest`** chạy ổn định trên XAMPP/Laragon và sẵn sàng triển khai lên Hosting PHP & MySQL.
2. **Cơ sở dữ liệu `ctdlgt_ai` chuẩn hóa (29 bảng)** kèm dữ liệu mẫu đầy đủ cho toàn bộ các phân hệ (người dùng, 8 chương, 24 bài học, 16 tài liệu tham khảo, 80 câu hỏi 6 dạng + 312 đáp án, 9 đề thi, 10 bài tập Coding + 30 test case, tiến độ học, kết quả thi, phòng thi đấu, bài nộp, lịch sử AI, XP, huy hiệu, nhiệm vụ, chứng chỉ mẫu và nhật ký hoạt động).
3. **Bộ tài liệu báo cáo đồ án chuẩn mực** gồm:
   - [Mô tả bài toán](mo_ta_bai_toan.md)
   - [Phân tích hệ thống (Use Case, DFD, Activity, Sequence, State, Class, RBAC)](phan_tich_he_thong.md)
   - [Thiết kế hệ thống (Kiến trúc, Cây thư mục, API, Backend, UI/UX)](thiet_ke_he_thong.md)
   - [Thiết kế Cơ sở dữ liệu & Từ điển dữ liệu 29 bảng](co_so_du_lieu.md)
   - [Hướng dẫn cài đặt](huong_dan_cai_dat.md), [Hướng dẫn sử dụng](huong_dan_su_dung.md), [Kiểm thử hệ thống](kiem_thu_he_thong.md), [Tài liệu tham khảo](tai_lieu_tham_khao.md).
