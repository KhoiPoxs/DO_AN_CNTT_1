# HƯỚNG DẪN SỬ DỤNG & MÔ TẢ CÁC MÀN HÌNH CHÍNH

## 1. Dành cho Học viên

1. **Trang Giới thiệu (`index.php`) & Đăng nhập/Đăng ký (`login.php`, `register.php`):**
   - Xem tổng quan lộ trình 8 chương, số lượng bài học, câu hỏi và bài tập.
   - Đăng ký bằng Gmail và xác thực qua liên kết email; hoặc đăng nhập bằng Google OAuth 2.0 / tài khoản truyền thống.
2. **Dashboard (`dashboard.php`):**
   - Theo dõi Cấp độ, Tổng XP, Chuỗi ngày học (Streak), Tỷ lệ hoàn thành, Điểm trung bình và Biểu đồ điểm từng chương (Chart.js).
   - Nhấn nút **Tiếp tục học** để quay lại ngay bài học đang dở.
3. **Học lý thuyết 8 chương (`pages/ly_thuyet/`):**
   - Chỉ Chương 1 được mở sẵn ban đầu. Học từng bài, xem ví dụ mã nguồn, câu hỏi ôn tập, ghi chú cá nhân, đánh dấu yêu thích và nhấn **Đánh dấu hoàn thành** để nhận XP (mỗi bài chỉ cộng XP 1 lần duy nhất).
   - Tham khảo tài liệu mở rộng từ GeeksforGeeks, Programiz, W3Schools, VisuAlgo (mở tab mới).
4. **Trực quan hóa thuật toán (`pages/truc_quan/index.php`):**
   - Chọn 1 trong 8 nhóm: Sorting, Searching, Mảng, Stack, Queue, Linked List, BST, Graph.
   - Nhập mảng/dữ liệu tùy ý, nhấn **Bắt đầu**, **Tạm dừng**, **Tiếp tục**, **Từng bước**, điều chỉnh thanh tốc độ và theo dõi giải thích từng bước kèm độ phức tạp.
5. **Tự học, Thi trắc nghiệm & Mở khóa chương (`pages/tu_hoc/`):**
   - Chọn chế độ Luyện tập không giới hạn giờ, Thi thử hoặc Thi cuối chương.
   - Khi đang làm bài, bong bóng AI tự động ẩn. Đạt **>= 8/10** điểm cuối chương để mở khóa chương tiếp theo.
   - Tại mục **Tạo đề thi (`tao_de.php`)**, có thể tự chọn câu hỏi hoặc dùng Gemini AI sinh đề (đề AI sẽ chờ Admin duyệt).
6. **Phòng thi đấu nhiều người (`pages/phong_thi/`):**
   - Tạo phòng và chia sẻ mã phòng `AQxxxx` cho bạn bè. Khi chủ phòng bấm Bắt đầu, toàn bộ người chơi làm cùng đề với đồng hồ đồng bộ theo máy chủ.
7. **ALGO CODING ARENA (`pages/thuc_hanh/index.php`):**
   - Chọn nhóm kiến thức -> viết code C++/Python/Java trên CodeMirror -> nộp bài kiểm tra theo Test Case và xem nhận xét độ phức tạp từ Gemini AI.
8. **Nhiệm vụ, Bạn bè, Bảng xếp hạng, Chứng chỉ PDF & Cài đặt:**
   - Tìm và kết bạn học tập (`pages/thanh_tich/index.php`), xem bảng xếp hạng 6 tiêu chí (`pages/bang_xep_hang/index.php`).
   - Sau khi vượt qua 8/8 chương, nhận và tải chứng chỉ PDF (`pages/chung_chi/index.php`) hoặc xác minh tại `pages/chung_chi/xac_minh.php`.
   - Đổi Avatar mặc định hoặc cắt ảnh 1:1 hình tròn, quản lý thiết bị đăng nhập, đổi Dark/Light Mode tại `pages/cai_dat/index.php`.

---

## 2. Dành cho Quản trị viên (Admin)

Truy cập **Trang quản trị Admin (`admin/index.php`)**:
- **Quản lý Tài khoản (`admin/nguoi_dung.php`):** Tìm kiếm, lọc, thêm tài khoản, kích hoạt, khóa/mở khóa, phân quyền Admin/Học viên, xóa tài khoản.
- **Ngân hàng câu hỏi (`admin/cau_hoi.php`):** Thêm/sửa/xóa câu hỏi 6 dạng, thêm đáp án, import hàng loạt từ tệp CSV.
- **Quản lý Đề thi (`admin/de_thi.php`):** Công khai/ẩn đề thi, xem lượt thi và phê duyệt đề thi do Gemini AI tạo.
- **Quản lý Bài tập Coding (`admin/bai_tap.php`):** Thêm/xóa bài tập và quản lý từng Test Case mẫu/chấm điểm.
- **Quản lý Nội dung (`admin/chuong_hoc.php`, `admin/bai_hoc.php`):** Biên soạn chương, bài học, hình ảnh, video và tài liệu tham khảo.
- **Hệ thống (`admin/cai_dat.php`):** Cập nhật cấu hình website, kiểm tra trạng thái API/SMTP, thu hồi/khôi phục chứng chỉ, phát thông báo toàn hệ thống và xem nhật ký bảo mật/lỗi.
