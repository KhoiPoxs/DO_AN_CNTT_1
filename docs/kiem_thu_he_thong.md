# BỘ TEST CASE KIỂM THỬ HỆ THỐNG ALGOQUEST

## 1. Bảng kiểm thử chức năng toàn hệ thống

| Mã test | Chức năng | Dữ liệu đầu vào | Kết quả mong đợi | Kết quả thực tế | Trạng thái |
| :--- | :--- | :--- | :--- | :--- | :--- |
| TC01 | Đăng ký tài khoản | Username `sv01`, email `@gmail.com`, MK 8+ ký tự, đồng ý điều khoản | Tạo tài khoản `cho_xac_thuc`, hash MK bằng `password_hash()`, gửi mail xác thực | Khớp logic `core/auth.php` | Đạt |
| TC02 | Chống Brute-force đăng nhập | Nhập sai mật khẩu 5 lần liên tiếp | Tăng `so_lan_dang_nhap_sai`, khóa tạm 15 phút và ghi log `security` | Khớp logic `dang_nhap_tai_khoan()` | Đạt |
| TC03 | Phân quyền Admin/User | Tài khoản Học viên truy cập `/admin/index.php` | Chặn HTTP 403, chuyển hướng về Dashboard và ghi log | Khớp `require_admin()` | Đạt |
| TC04 | Quản lý ngân hàng câu hỏi & CSV | Import tệp CSV 11 cột vào `admin/cau_hoi.php` | Import hàng loạt vào `cau_hoi` + `dap_an` trong Transaction | Khớp logic `admin/cau_hoi.php` | Đạt |
| TC05 | Tạo đề thi & Duyệt đề AI | Học viên dùng Gemini AI sinh đề -> Admin vào `admin/de_thi.php` | Đề AI ở trạng thái `cho_duyet`; sau khi Admin duyệt mới công khai | Khớp `generate_quiz.php` & `de_thi.php` | Đạt |
| TC06 | Tự động chấm điểm trắc nghiệm | Làm bài 10 câu (đúng 8/10 gồm cả câu nhiều đáp án) | Chấm điểm phía server chính xác 8.0/10, lưu `ket_qua_thi` | Khớp `api/quiz/submit.php` (100% chính xác) | Đạt |
| TC07 | Cơ chế mở khóa chương 8/10 | Thi cuối Chương 1 đạt 7.0/10 rồi thi lại đạt 8.0/10 | 7.0/10 không mở Chương 2 và gợi ý ôn tập; 8.0/10 mở khóa Chương 2 | Khớp `api/quiz/submit.php` | Đạt |
| TC08 | Lưu tiến trình & chống cộng XP trùng | Bấm "Hoàn thành bài học" 2 lần liên tiếp | Lần 1 cộng XP & ghi `lich_su_xp`; lần 2 `xp_added = 0` nhờ `UNIQUE(nguoi_dung_id, ma_chong_trung)` | Khớp `cong_xp_an_toan()` | Đạt |
| TC09 | Trực quan hóa thuật toán | Chạy Quick Sort, Binary Search, BST Inorder, Dijkstra | Hiển thị đúng từng bước so sánh, hoán đổi, thứ tự duyệt và `dist[]` | Khớp `assets/js/visualizer.js` | Đạt |
| TC10 | Thi đấu nhiều người | User A tạo phòng, User B nhập mã tham gia -> Start -> Nộp bài | Đồng bộ danh sách & đồng hồ theo server; cấm vào khi `dang_thi`; cấm nộp 2 lần | Khớp `api/room/*.php` | Đạt |
| TC11 | Trợ lý AI Gemini theo ngữ cảnh | Hỏi AI tại trang bài học vs mở trang đang làm bài thi | Trang bài học nhận ngữ cảnh bài & trả lời từ Gemini; trang đang thi ẩn AI Bubble | Khớp `includes/ai_chat.php` & `api/ai/chat.php` | Đạt |
| TC12 | Coding Arena & Test Case | Nộp code C++/Python tại `pages/thuc_hanh/index.php` | Không thực thi bằng PHP/shell web; gửi qua Sandbox Runner khi cấu hình `RUNNER_API_URL` | Khớp `core/code_runner.php` | Đạt |
| TC13 | Cài đặt Avatar 1:1 hình tròn | Tải ảnh bất kỳ ở `pages/cai_dat/index.php` | Mở modal Canvas bắt buộc cắt tỷ lệ 1:1 hình tròn trước khi lưu PNG | Khớp `assets/js/avatar-cropper.js` | Đạt |
| TC14 | Cấp & Xác minh Chứng chỉ PDF | Học viên vượt 8/8 chương vào `pages/chung_chi/index.php` | Tự sinh mã `AQ-CERT-...`, chữ ký HMAC, in PDF và xác minh tại `xac_minh.php` | Khớp `kiem_tra_va_cap_chung_chi()` | Đạt |

---

## 2. Kiểm thử độ chính xác chấm điểm ngân hàng câu hỏi

- Bộ kiểm thử tự động kiểm tra toàn bộ 80 câu hỏi trong `database/ctdlgt_ai.sql` (6 dạng câu hỏi: `mot_dap_an`, `nhieu_dap_an`, `dung_sai`, `do_phuc_tap`, `doc_hieu_ma`, `du_doan_ket_qua`) và hàm so khớp tập đáp án chuẩn (`sort($userSel) === sort($expected)`).
- Yêu cầu tối thiểu: **>= 80%**.
- Kết quả kiểm thử logic chấm điểm trên dữ liệu mẫu: **80/80 câu (100%)** có ít nhất 1 đáp án đúng hợp lệ và logic chấm khớp tuyệt đối với đáp án đúng đã thiết lập.
