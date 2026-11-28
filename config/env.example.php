<?php
/**
 * Tập tin cấu hình mẫu cho hệ thống AlgoQuest.
 * Hướng dẫn: Sao chép file này thành `config/env.local.php` và điền thông tin thực tế của bạn.
 * Tuyệt đối không đưa `config/env.local.php` lên Git hoặc kho mã nguồn công khai.
 */

return [
    // 1. Cấu hình cơ sở dữ liệu MySQL / MariaDB
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_NAME' => 'ctdlgt_ai',
    'DB_USERNAME' => 'root',
    'DB_PASSWORD' => '',

    // 2. Đường dẫn gốc (để trống '' để hệ thống tự nhận diện theo thư mục chạy web)
    'APP_BASE_URL' => '',
    'APP_SECRET' => 'THAY_DOI_CHUOI_BI_MAT_NGAY_KHI_TRIEN_KHAI_2026',

    // 3. Cấu hình Google Gemini API (Trợ lý AI & Hỗ trợ tạo đề / Nhận xét code)
    // Lấy API Key tại: https://aistudio.google.com/app/apikey
    'GEMINI_API_KEY' => '',
    'GEMINI_MODEL' => 'gemini-2.5-flash',

    // 4. Cấu hình Google OAuth 2.0 (Đăng nhập bằng Google)
    'GOOGLE_CLIENT_ID' => '',
    'GOOGLE_CLIENT_SECRET' => '',
    'GOOGLE_REDIRECT_URI' => '',

    // 5. Cấu hình SMTP gửi email xác thực & khôi phục mật khẩu
    'SMTP_HOST' => '',
    'SMTP_PORT' => 587,
    'SMTP_ENCRYPTION' => 'tls', // 'tls' | 'ssl' | 'none'
    'SMTP_USERNAME' => '',
    'SMTP_PASSWORD' => '',
    'SMTP_FROM_EMAIL' => '',
    'SMTP_FROM_NAME' => 'AlgoQuest',

    // 6. Cấu hình Sandbox Runner thực thi mã nguồn Coding Arena (tách biệt máy chủ PHP)
    // Hỗ trợ chuẩn 'piston' (VD: https://emkc.org/api/v2/piston/execute hoặc Piston self-host)
    // hoặc 'judge0' (VD: http://localhost:2358 hoặc Judge0 RapidAPI)
    'RUNNER_PROVIDER' => 'piston',
    'RUNNER_API_URL' => '',
    'RUNNER_API_KEY' => '',
];
