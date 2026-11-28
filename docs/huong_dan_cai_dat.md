# HƯỚNG DẪN CÀI ĐẶT VÀ TRIỂN KHAI ALGOQUEST

## 1. Yêu cầu môi trường
- **PHP:** Phiên bản 8.2 trở lên (bật `pdo_mysql`, `curl`, `mbstring`, `openssl`, `fileinfo`).
- **Cơ sở dữ liệu:** MySQL 8.0+ hoặc MariaDB 10.4+.
- **Local Server:** XAMPP hoặc Laragon (Apache + MySQL), hoặc PHP Built-in Server (`php -S localhost:8000`).

---

## 2. Cài đặt trên Localhost (XAMPP)

### Bước 1: Đưa mã nguồn vào thư mục web
Sao chép toàn bộ thư mục `ctdlgt-ai` vào `D:\Xampp\htdocs\ctdlgt-ai` (hoặc `C:\xampp\htdocs\ctdlgt-ai`).

### Bước 2: Khởi động Apache và MySQL
Mở **XAMPP Control Panel** và bấm **Start** cho cả **Apache** và **MySQL**.

### Bước 3: Import Cơ sở dữ liệu `ctdlgt_ai`
1. Truy cập `http://localhost/phpmyadmin`.
2. Nhấn **Import** (Nhập) -> chọn tập tin `database/ctdlgt_ai.sql` -> nhấn **Import**.
3. Kiểm tra cơ sở dữ liệu `ctdlgt_ai` đã được tạo với đầy đủ 29 bảng và dữ liệu mẫu.

### Bước 4: Cấu hình thông tin bí mật & API
Sao chép tập tin `config/env.example.php` thành `config/env.local.php` và điền các giá trị thực tế:

```php
return [
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_NAME' => 'ctdlgt_ai',
    'DB_USERNAME' => 'root',
    'DB_PASSWORD' => '',

    'APP_BASE_URL' => '', // Để trống để hệ thống tự nhận diện theo thư mục chạy
    'APP_SECRET' => 'CHUOI_BI_MAT_NGUOI_QUAN_TRI_TU_DAT',

    'GEMINI_API_KEY' => 'YOUR_GEMINI_API_KEY',
    'GEMINI_MODEL' => 'gemini-2.5-flash',

    'GOOGLE_CLIENT_ID' => 'YOUR_GOOGLE_CLIENT_ID',
    'GOOGLE_CLIENT_SECRET' => 'YOUR_GOOGLE_CLIENT_SECRET',
    'GOOGLE_REDIRECT_URI' => '',

    'SMTP_HOST' => 'smtp.gmail.com',
    'SMTP_PORT' => 587,
    'SMTP_ENCRYPTION' => 'tls',
    'SMTP_USERNAME' => 'your_email@gmail.com',
    'SMTP_PASSWORD' => 'your_gmail_app_password',
    'SMTP_FROM_EMAIL' => 'your_email@gmail.com',
    'SMTP_FROM_NAME' => 'AlgoQuest',

    // Sandbox Runner (VD: Piston API https://emkc.org/api/v2/piston/execute hoặc Judge0)
    'RUNNER_PROVIDER' => 'piston',
    'RUNNER_API_URL' => '',
    'RUNNER_API_KEY' => '',
];
```

### Bước 5: Hướng dẫn lấy khóa API
1. **Google Gemini API Key:** Truy cập Google AI Studio (`https://aistudio.google.com/app/apikey`), đăng nhập Google, bấm *Create API key* và dán vào `GEMINI_API_KEY`.
2. **SMTP Gmail:** Bật xác minh 2 bước trong tài khoản Google -> vào *App Passwords* tạo mật khẩu ứng dụng 16 ký tự dán vào `SMTP_PASSWORD`.
3. **Google OAuth 2.0:** Tạo OAuth Client ID tại Google Cloud Console (`Web application`), thêm Authorized redirect URI: `http://localhost/ctdlgt-ai/login.php?google_callback=1`.
4. **Sandbox Runner (Coding Arena):** Điền `RUNNER_API_URL` trỏ tới Piston (`https://emkc.org/api/v2/piston/execute`) hoặc server Judge0 Docker tự dựng (`http://localhost:2358`).

---

## 3. Tài khoản mặc định sau khi Import Database

| Vai trò | Tên tài khoản | Mật khẩu mặc định | Ghi chú |
| :--- | :--- | :--- | :--- |
| **Quản trị viên (Admin)** | `admin` | `Admin@123456` | **Bắt buộc đổi mật khẩu ngay** trong Cài đặt sau khi đăng nhập! |
| Học viên mẫu 1 | `minhanh` | `HocVien@123` | Đã mở khóa tới Chương 3 |
| Học viên mẫu 2 | `hoangnam` | `HocVien@123` | Đã mở khóa tới Chương 2 |
| Học viên mẫu 3 | `thaovy` | `HocVien@123` | Đang học Chương 1 |

---

## 4. Triển khai lên Hosting PHP & MySQL
1. Upload mã nguồn lên thư mục `public_html` của hosting (không đưa `config/env.local.php` lên Git công khai).
2. Tạo Database MySQL trên cPanel/DirectAdmin và Import `database/ctdlgt_ai.sql`.
3. Tạo `config/env.local.php` trên hosting với thông số DB, Domain, Gemini Key và SMTP của hosting.
4. Đảm bảo thư mục `uploads/avatars/` có quyền ghi (`755`).
