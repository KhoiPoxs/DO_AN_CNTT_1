# AlgoQuest – Chinh phục Cấu trúc dữ liệu và Giải thuật

Nền tảng web hỗ trợ học lý thuyết Cấu trúc dữ liệu và Giải thuật (CTDL&GT) theo phong cách Gamified Learning, tích hợp Trực quan hóa thuật toán, Thi đấu nhiều người, Coding Arena và Trợ lý AI Google Gemini.

## Công nghệ sử dụng

- **Frontend:** HTML5, CSS3, JavaScript (ES6+), Chart.js, CodeMirror, Font Awesome 6, Google Fonts
- **Backend:** PHP 8.2+ (PDO Prepared Statements, Session, CSRF Protection)
- **Database:** MySQL / MariaDB (`ctdlgt_ai` - UTF8MB4)
- **AI & Tích hợp ngoài:** Google Gemini API, Google OAuth 2.0, SMTP Mail, Sandbox Runner API (Judge0/Piston)

## Cấu trúc thư mục chính

- `config/`: Tách biệt cấu hình DB, App, Gemini AI, Google OAuth, SMTP và Sandbox Runner
- `core/`: Xử lý phiên, phân quyền, bảo mật CSRF, XP/Gamification, AI client, SMTP, Code Runner
- `includes/`: Thành phần giao diện chung (Header, Sidebar, Navbar, Right Rail, Footer, AI Bubble)
- `pages/`: Các phân hệ học tập, trực quan hóa, thi trắc nghiệm, tạo đề, phòng thi, Coding Arena, BXH, thành tích, chứng chỉ, cài đặt
- `admin/`: Trang quản trị toàn hệ thống dành riêng cho `quan_tri_vien`
- `api/`: Các endpoint JSON phục vụ AJAX/Fetch API
- `database/ctdlgt_ai.sql`: Tập tin khởi tạo CSDL và dữ liệu mẫu
- `docs/`: Bộ tài liệu mô tả bài toán, phân tích hệ thống, thiết kế hệ thống, thiết kế CSDL & dữ liệu mẫu (`co_so_du_lieu.md`), cài đặt, sử dụng và kiểm thử đồ án

## Cài đặt nhanh trên XAMPP

1. Đưa thư mục `ctdlgt-ai` vào `htdocs` của XAMPP (hoặc chạy bằng `php -S localhost:8000` tại thư mục gốc dự án).
2. Mở phpMyAdmin, import tập tin `database/ctdlgt_ai.sql`.
3. Sao chép `config/env.example.php` thành `config/env.local.php` và điền thông tin kết nối DB, `GEMINI_API_KEY`, `GEMINI_MODEL`, `SMTP_*`, `GOOGLE_CLIENT_*`.
4. Xem hướng dẫn chi tiết tại [docs/huong_dan_cai_dat.md](docs/huong_dan_cai_dat.md).
