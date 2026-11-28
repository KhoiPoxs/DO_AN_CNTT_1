# THIẾT KẾ CƠ SỞ DỮ LIỆU VÀ DỮ LIỆU MẪU (`ctdlgt_ai`)

Tài liệu này mô tả chi tiết thiết kế Cơ sở dữ liệu quan hệ của nền tảng **AlgoQuest**, bao gồm: kiến trúc phân nhóm 29 bảng, sơ đồ ERD chi tiết thuộc tính khóa, từ điển dữ liệu (Data Dictionary) đầy đủ 29 bảng, phân tích chuẩn hóa 3NF, chiến lược đánh chỉ mục/toàn vẹn dữ liệu và thống kê bộ dữ liệu mẫu đi kèm trong [database/ctdlgt_ai.sql](../database/ctdlgt_ai.sql).

---

## 1. Tổng quan thiết kế Cơ sở dữ liệu

- **Tên CSDL:** `ctdlgt_ai`
- **Hệ quản trị:** MySQL 8.0+ / MariaDB 10.4+
- **Động cơ lưu trữ (Storage Engine):** `InnoDB` (hỗ trợ khóa ngoại Foreign Key và giao dịch ACID Transaction)
- **Bộ mã ký tự (Charset / Collation):** `utf8mb4` / `utf8mb4_unicode_ci` (hỗ trợ đầy đủ tiếng Việt có dấu, ký hiệu toán học `O(n²)`, `Θ`, `Ω` và emoji)
- **Quy ước đặt tên:** Tiếng Việt không dấu `snake_case`; mọi bảng nghiệp vụ đều có `created_at` và `updated_at` phục vụ kiểm toán dữ liệu.
- **Phân nhóm 29 bảng theo 7 cụm nghiệp vụ:**
  1. **Tài khoản & Phiên (3 bảng):** `vai_tro`, `nguoi_dung`, `phien_dang_nhap`
  2. **Học liệu & Tiến độ (5 bảng):** `chuong_hoc`, `bai_hoc`, `tai_lieu_tham_khao`, `tien_do_hoc`, `mo_khoa_chuong`
  3. **Ngân hàng câu hỏi & Thi cử (5 bảng):** `cau_hoi`, `dap_an`, `de_thi`, `de_thi_cau_hoi`, `ket_qua_thi`
  4. **Phòng thi đấu nhiều người (2 bảng):** `phong_thi`, `thanh_vien_phong`
  5. **Thực hành Coding Arena (3 bảng):** `bai_tap`, `test_case`, `bai_nop`
  6. **Trợ lý AI & Gamification – Chứng chỉ (7 bảng):** `lich_su_ai`, `thanh_tich`, `nguoi_dung_thanh_tich`, `nhiem_vu`, `tien_do_nhiem_vu`, `lich_su_xp`, `chung_chi`
  7. **Cộng đồng, Thông báo & Quản trị (4 bảng):** `ket_ban`, `thong_bao`, `nhat_ky_hoat_dong`, `cau_hinh_he_thong`

---

## 2. Sơ đồ ERD chi tiết các thực thể cốt lõi

```mermaid
erDiagram
    vai_tro {
        int id PK
        varchar ma_vai_tro UK
        varchar ten_vai_tro
    }

    nguoi_dung {
        int id PK
        int vai_tro_id FK
        varchar ten_tai_khoan UK
        varchar email UK
        varchar google_id UK
        int tong_xp
        int cap_do
        int chuoi_ngay_hoc
        enum trang_thai
    }

    chuong_hoc {
        int id PK
        int thu_tu
        varchar ma_chuong UK
        varchar ten_chuong
        decimal diem_dat_toi_thieu
    }

    bai_hoc {
        int id PK
        int chuong_id FK
        varchar ma_bai UK
        varchar tieu_de
        int xp_thuong
    }

    tien_do_hoc {
        bigint id PK
        int nguoi_dung_id FK
        int chuong_id FK
        int bai_hoc_id FK
        tinyint da_hoan_thanh
        tinyint yeu_thich
    }

    mo_khoa_chuong {
        bigint id PK
        int nguoi_dung_id FK
        int chuong_id FK
        tinyint da_mo_khoa
        decimal diem_cao_nhat
        tinyint da_vuot_qua
    }

    cau_hoi {
        int id PK
        int chuong_id FK
        int nguoi_tao_id FK
        enum loai_cau_hoi
        enum muc_do
        enum nguon_tao
        enum trang_thai_duyet
    }

    dap_an {
        int id PK
        int cau_hoi_id FK
        text noi_dung
        tinyint la_dap_an_dung
    }

    de_thi {
        int id PK
        varchar ma_de UK
        int chuong_id FK
        int nguoi_tao_id FK
        enum loai_de
        tinyint do_ai_tao
        enum trang_thai_duyet
    }

    de_thi_cau_hoi {
        bigint id PK
        int de_thi_id FK
        int cau_hoi_id FK
        int thu_tu
        decimal diem_cau
    }

    ket_qua_thi {
        bigint id PK
        int nguoi_dung_id FK
        int de_thi_id FK
        int chuong_id FK
        decimal thang_diem_10
        tinyint da_dat
    }

    phong_thi {
        int id PK
        varchar ma_phong UK
        int chu_phong_id FK
        int de_thi_id FK
        enum trang_thai
    }

    thanh_vien_phong {
        bigint id PK
        int phong_thi_id FK
        int nguoi_dung_id FK
        decimal diem_so
        int thu_hang
        tinyint da_nop_bai
    }

    bai_tap {
        int id PK
        varchar ma_bai_tap UK
        int chuong_id FK
        enum nhom_kien_thuc
        enum muc_do
        int diem_toi_da
    }

    test_case {
        int id PK
        int bai_tap_id FK
        text dau_vao
        text dau_ra_mong_doi
        tinyint la_test_mau
    }

    bai_nop {
        bigint id PK
        int nguoi_dung_id FK
        int bai_tap_id FK
        enum ngon_ngu
        enum trang_thai
        decimal diem_so
    }

    lich_su_xp {
        bigint id PK
        int nguoi_dung_id FK
        varchar ma_chong_trung UK
        int so_xp
    }

    chung_chi {
        int id PK
        int nguoi_dung_id FK
        varchar ma_chung_chi UK
        enum trang_thai
        varchar chu_ky_so
    }

    vai_tro ||--o{ nguoi_dung : "1-n"
    chuong_hoc ||--o{ bai_hoc : "1-n"
    nguoi_dung ||--o{ tien_do_hoc : "1-n"
    bai_hoc ||--o{ tien_do_hoc : "1-n"
    nguoi_dung ||--o{ mo_khoa_chuong : "1-n"
    chuong_hoc ||--o{ mo_khoa_chuong : "1-n"
    chuong_hoc ||--o{ cau_hoi : "1-n"
    cau_hoi ||--o{ dap_an : "1-n"
    de_thi ||--o{ de_thi_cau_hoi : "1-n"
    cau_hoi ||--o{ de_thi_cau_hoi : "1-n"
    nguoi_dung ||--o{ ket_qua_thi : "1-n"
    de_thi ||--o{ ket_qua_thi : "1-n"
    de_thi ||--o{ phong_thi : "1-n"
    phong_thi ||--o{ thanh_vien_phong : "1-n"
    nguoi_dung ||--o{ thanh_vien_phong : "1-n"
    chuong_hoc ||--o{ bai_tap : "1-n"
    bai_tap ||--o{ test_case : "1-n"
    bai_tap ||--o{ bai_nop : "1-n"
    nguoi_dung ||--o{ bai_nop : "1-n"
    nguoi_dung ||--o{ lich_su_xp : "1-n"
    nguoi_dung ||--o| chung_chi : "1-0..1"
```

---

## 3. Từ điển dữ liệu chi tiết (Data Dictionary – 29 bảng)

### Nhóm 1: Tài khoản & Quản lý phiên

#### 1. `vai_tro`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Mã định danh vai trò |
| `ma_vai_tro` | `VARCHAR(50)` | NOT NULL, UNIQUE | Mã vai trò (`quan_tri_vien`, `hoc_vien`) |
| `ten_vai_tro` | `VARCHAR(100)` | NOT NULL | Tên hiển thị tiếng Việt |
| `mo_ta` | `VARCHAR(255)` | NULL | Mô tả phạm vi quyền |
| `created_at`, `updated_at` | `TIMESTAMP` | NOT NULL | Thời điểm tạo và cập nhật |

#### 2. `nguoi_dung`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Mã định danh người dùng |
| `vai_tro_id` | `INT UNSIGNED` | FK → `vai_tro(id)`, DEFAULT 2 | Vai trò người dùng |
| `ten_tai_khoan` | `VARCHAR(50)` | NOT NULL, UNIQUE | Tên đăng nhập duy nhất |
| `ho_ten` | `VARCHAR(120)` | NOT NULL | Họ và tên hiển thị |
| `email` | `VARCHAR(150)` | NOT NULL, UNIQUE | Địa chỉ email đăng nhập & thông báo |
| `mat_khau_hash` | `VARCHAR(255)` | NULL | Mật khẩu đã băm Bcrypt (NULL nếu chỉ dùng Google OAuth) |
| `anh_dai_dien` | `VARCHAR(255)` | NOT NULL | Đường dẫn avatar mặc định hoặc ảnh cắt 1:1 |
| `so_dien_thoai`, `tieu_su` | `VARCHAR(20)` / `VARCHAR(300)` | NULL | Thông tin hồ sơ cá nhân |
| `google_id` | `VARCHAR(120)` | UNIQUE, NULL | Định danh tài khoản Google OAuth 2.0 |
| `da_xac_thuc_email`, `ma_xac_thuc_email`, `han_xac_thuc_email`, `email_cho_xac_thuc` | `TINYINT(1)` / `VARCHAR` / `DATETIME` | DEFAULT 0 / NULL | Quản lý xác thực email & đổi email mới |
| `ma_khoi_phuc_mk`, `han_khoi_phuc_mk` | `VARCHAR(100)` / `DATETIME` | NULL | Token đặt lại mật khẩu có thời hạn |
| `tong_xp`, `cap_do`, `chuoi_ngay_hoc`, `ngay_hoc_gan_nhat` | `INT UNSIGNED` / `DATE` | INDEX `tong_xp DESC` | Chỉ số Gamification (XP, Level, Streak) |
| `trang_thai` | `ENUM('hoat_dong','cho_xac_thuc','bi_khoa')` | INDEX | Trạng thái hoạt động của tài khoản |
| `so_lan_dang_nhap_sai`, `khoa_den_luc` | `TINYINT UNSIGNED` / `DATETIME` | DEFAULT 0 / NULL | Cơ chế chống Brute-force khóa tạm 15 phút |
| `che_do_giao_dien`, `ho_so_cong_khai`, `hien_thanh_tich`, `cai_dat_thong_bao` | `ENUM` / `TINYINT(1)` / `JSON` | NOT NULL / NULL | Tùy chọn giao diện, riêng tư và thông báo |
| `lan_dang_nhap_cuoi` | `DATETIME` | NULL | Thời điểm đăng nhập gần nhất |

#### 3. `phien_dang_nhap`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Mã phiên thiết bị |
| `nguoi_dung_id` | `INT UNSIGNED` | FK → `nguoi_dung(id)` ON DELETE CASCADE | Chủ sở hữu phiên |
| `ma_phien_php` | `VARCHAR(128)` | NOT NULL, INDEX | Session ID hiện hành |
| `token_ghi_nho` | `VARCHAR(128)` | INDEX, NULL | Token cookie Ghi nhớ đăng nhập 30 ngày |
| `ten_thiet_bi`, `dia_chi_ip`, `user_agent` | `VARCHAR` | NULL | Thông tin trình duyệt/thiết bị đăng nhập |
| `dang_hoat_dong`, `het_han_luc`, `hoat_dong_cuoi` | `TINYINT(1)` / `DATETIME` | DEFAULT 1 | Trạng thái phiên & thời điểm hoạt động cuối |

---

### Nhóm 2: Học liệu & Tiến độ học tập

#### 4. `chuong_hoc`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Mã chương học |
| `thu_tu` | `INT UNSIGNED` | NOT NULL, INDEX | Thứ tự lộ trình (1 → 8) |
| `ma_chuong` | `VARCHAR(30)` | NOT NULL, UNIQUE | Mã chương (`CH01`..`CH08`) |
| `ten_chuong`, `mo_ta` | `VARCHAR(200)` / `TEXT` | NOT NULL / NULL | Tên và mô tả tổng quan chương |
| `bieu_tuong`, `mau_sac` | `VARCHAR(60)` / `VARCHAR(20)` | NOT NULL | Icon Font Awesome và màu chủ đạo Journey Map |
| `diem_dat_toi_thieu` | `DECIMAL(4,2)` | DEFAULT `8.00` | Ngưỡng điểm thang 10 để mở khóa chương kế tiếp |
| `is_active` | `TINYINT(1)` | DEFAULT 1 | Cờ kích hoạt hiển thị chương |

#### 5. `bai_hoc`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Mã bài học |
| `chuong_id` | `INT UNSIGNED` | FK → `chuong_hoc(id)` CASCADE | Chương chứa bài học |
| `thu_tu`, `ma_bai`, `tieu_de`, `tom_tat` | `INT` / `VARCHAR` | UNIQUE `ma_bai` | Thứ tự, mã bài (`CH01-B01`), tiêu đề, tóm tắt |
| `noi_dung_ly_thuyet`, `vi_du_minh_hoa`, `uu_nhuoc_diem` | `LONGTEXT` / `MEDIUMTEXT` / `TEXT` | NOT NULL / NULL | Nội dung học thuật chuẩn HTML |
| `do_phuc_tap_thoi_gian`, `do_phuc_tap_bo_nho` | `VARCHAR(120)` | NULL | Độ phức tạp Big-O thời gian và bộ nhớ |
| `ma_nguon_mau`, `ngon_ngu_mau` | `MEDIUMTEXT` / `VARCHAR(30)` | DEFAULT `'cpp'` | Mã nguồn cài đặt mẫu minh họa |
| `cau_hoi_on_tap_json` | `JSON` | NULL | Câu hỏi tự kiểm tra nhanh cuối bài |
| `hinh_anh_url`, `video_url` | `VARCHAR(255)` | NULL | Đường dẫn hình ảnh/video bổ trợ |
| `xp_thuong`, `thoi_gian_doc_phut`, `is_active` | `INT` / `SMALLINT` / `TINYINT` | DEFAULT 25 / 10 / 1 | XP thưởng khi hoàn thành và thời lượng đọc |

#### 6. `tai_lieu_tham_khao`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Mã tài liệu |
| `chuong_id`, `bai_hoc_id` | `INT UNSIGNED` | FK → `chuong_hoc` (CASCADE), `bai_hoc` (SET NULL) | Liên kết chương/bài học |
| `tieu_de`, `mo_ta`, `url_nguon`, `ten_nguon` | `VARCHAR` / `TEXT` | NOT NULL / NULL | Thông tin & URL chính thức (GeeksforGeeks, VisuAlgo, MIT OCW...) |
| `loai_tai_lieu` | `ENUM('bai_viet','truc_quan','giao_trinh','video')` | DEFAULT `'bai_viet'` | Phân loại tài liệu mở rộng |

#### 7. `tien_do_hoc`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Mã bản ghi tiến độ |
| `nguoi_dung_id`, `chuong_id`, `bai_hoc_id` | `INT UNSIGNED` | FK CASCADE, UNIQUE `(nguoi_dung_id, bai_hoc_id)` | Mỗi học viên có 1 dòng tiến độ cho mỗi bài |
| `da_hoan_thanh`, `yeu_thich` | `TINYINT(1)` | DEFAULT 0 | Trạng thái hoàn thành & đánh dấu yêu thích |
| `ghi_chu_ca_nhan` | `TEXT` | NULL | Ghi chú riêng của học viên |
| `lan_cuoi_truy_cap`, `hoan_thanh_luc` | `DATETIME` | NOT NULL / NULL | Phục vụ nút "Tiếp tục học" trên Dashboard |

#### 8. `mo_khoa_chuong`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Mã bản ghi mở khóa |
| `nguoi_dung_id`, `chuong_id` | `INT UNSIGNED` | FK CASCADE, UNIQUE `(nguoi_dung_id, chuong_id)` | Quan hệ mở khóa giữa học viên và chương |
| `da_mo_khoa`, `diem_cao_nhat`, `da_vuot_qua`, `mo_khoa_luc` | `TINYINT(1)` / `DECIMAL(4,2)` / `DATETIME` | DEFAULT 0 / `0.00` | Lưu điểm cao nhất, cờ vượt ngưỡng 8/10 và thời điểm mở |

---

### Nhóm 3: Ngân hàng câu hỏi & Kiểm tra trắc nghiệm

#### 9. `cau_hoi`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Mã câu hỏi |
| `chuong_id`, `nguoi_tao_id` | `INT UNSIGNED` | FK → `chuong_hoc` (CASCADE), `nguoi_dung` (SET NULL) | Chương kiến thức & người tạo |
| `chu_de`, `noi_dung`, `doan_ma_nguon`, `giai_thich` | `VARCHAR(120)` / `TEXT` | NOT NULL (trừ mã nguồn) | Nội dung câu hỏi, code đính kèm & lời giải chi tiết |
| `loai_cau_hoi` | `ENUM('mot_dap_an','nhieu_dap_an','dung_sai','do_phuc_tap','doc_hieu_ma','du_doan_ket_qua')` | INDEX ghép | 6 dạng câu hỏi học thuật |
| `muc_do` | `ENUM('de','trung_binh','kho')` | INDEX ghép | Phân bậc độ khó |
| `nguon_tao`, `trang_thai_duyet` | `ENUM('thu_cong','csv','ai_gemini')` / `ENUM('da_duyet','cho_duyet','tu_choi')` | INDEX ghép | Quản lý quy trình duyệt câu hỏi do AI sinh |

#### 10. `dap_an`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Mã lựa chọn đáp án |
| `cau_hoi_id` | `INT UNSIGNED` | FK → `cau_hoi(id)` CASCADE | Câu hỏi cha |
| `noi_dung`, `la_dap_an_dung`, `thu_tu` | `TEXT` / `TINYINT(1)` / `TINYINT UNSIGNED` | NOT NULL | Nội dung đáp án, cờ đúng/sai và thứ tự hiển thị |

#### 11. `de_thi`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Mã đề thi |
| `ma_de` | `VARCHAR(40)` | NOT NULL, UNIQUE | Mã đề duy nhất (`FINAL-CH01`, `MOCK-ALL-20`...) |
| `ten_de_thi`, `mo_ta`, `chu_de` | `VARCHAR` / `TEXT` | NOT NULL / NULL | Tên và mô tả đề thi |
| `chuong_id`, `nguoi_tao_id` | `INT UNSIGNED` | FK SET NULL | Chương liên quan (NULL nếu tổng hợp) & người tạo |
| `muc_do`, `so_cau_hoi`, `thoi_gian_phut`, `loai_de` | `ENUM` / `INT UNSIGNED` | INDEX ghép | Cấu hình đề (`cuoi_chuong`, `tu_luyen`, `thi_thu`, `nguoi_dung_tao`, `phong_thi`) |
| `che_do_cong_khai`, `do_ai_tao`, `trang_thai_duyet`, `is_active` | `TINYINT(1)` / `ENUM` | DEFAULT 1 / 0 / `'da_duyet'` | Kiểm soát công khai & phê duyệt đề AI |

#### 12. `de_thi_cau_hoi`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Mã liên kết |
| `de_thi_id`, `cau_hoi_id` | `INT UNSIGNED` | FK CASCADE, UNIQUE `(de_thi_id, cau_hoi_id)` | Bảng trung gian N–N giữa đề thi và câu hỏi |
| `thu_tu`, `diem_cau` | `INT UNSIGNED` / `DECIMAL(5,2)` | DEFAULT 1 / `1.00` | Thứ tự câu và trọng số điểm |

#### 13. `ket_qua_thi`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Mã lượt thi |
| `nguoi_dung_id`, `de_thi_id`, `chuong_id` | `INT UNSIGNED` | FK (`nguoi_dung` CASCADE; `de_thi`/`chuong` SET NULL) | Học viên, đề thi và chương thi |
| `che_do_thi` | `ENUM('luyen_tap','thi_thu','cuoi_chuong','tu_tao')` | NOT NULL | Hình thức làm bài |
| `tong_cau`, `so_cau_dung`, `so_cau_sai`, `diem_so`, `thang_diem_10` | `INT` / `DECIMAL` | NOT NULL | Kết quả chấm điểm phía server |
| `thoi_gian_lam_giay`, `xp_nhan_duoc`, `da_dat` | `INT` / `TINYINT(1)` | NOT NULL | Thời lượng thực tế, XP thưởng và cờ đạt chuẩn |
| `chi_tiet_tra_loi_json`, `bat_dau_luc`, `nop_bai_luc` | `LONGTEXT` / `DATETIME` | NULL / NOT NULL | Lưu chi tiết bài làm để xem lại & AI phân tích |

---

### Nhóm 4: Phòng thi đấu nhiều người

#### 14. `phong_thi`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Mã phòng thi |
| `ma_phong` | `VARCHAR(12)` | NOT NULL, UNIQUE | Mã tham gia phòng (`AQ2026`, `AQDEMO`...) |
| `ten_phong` | `VARCHAR(160)` | NOT NULL | Tên hiển thị của phòng thi đấu |
| `chu_phong_id`, `de_thi_id`, `chuong_id` | `INT UNSIGNED` | FK (`chu_phong`/`de_thi` CASCADE; `chuong` SET NULL) | Chủ phòng, đề thi dùng chung và chương |
| `muc_do`, `so_cau_hoi`, `thoi_gian_phut`, `so_nguoi_toi_da` | `ENUM` / `INT` / `TINYINT` | DEFAULT `'hon_hop'` / 10 / 10 / 20 | Thông số trận đấu |
| `trang_thai`, `bat_dau_luc`, `ket_thuc_luc` | `ENUM('cho','dang_thi','ket_thuc')` / `DATETIME` | INDEX `trang_thai` | Đồng bộ vòng đời và đồng hồ đếm ngược theo server |

#### 15. `thanh_vien_phong`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Mã thành viên phòng |
| `phong_thi_id`, `nguoi_dung_id` | `INT UNSIGNED` | FK CASCADE, UNIQUE `(phong_thi_id, nguoi_dung_id)` | Mỗi người chỉ tham gia 1 lần trong 1 phòng |
| `trang_thai_nguoi_choi` | `ENUM('san_sang','dang_lam','da_nop')` | DEFAULT `'san_sang'` | Trạng thái thời gian thực của người chơi |
| `diem_so`, `so_cau_dung`, `so_cau_sai`, `thoi_gian_hoan_thanh_giay`, `thu_hang` | `DECIMAL` / `INT` | INDEX `idx_tv_rank` | Điểm số, thời gian hoàn thành và thứ hạng cuối |
| `chi_tiet_tra_loi_json`, `da_nop_bai`, `tham_gia_luc`, `nop_bai_luc` | `LONGTEXT` / `TINYINT(1)` / `DATETIME` | DEFAULT 0 | Khóa chống nộp 2 lần và lưu lịch sử bài đấu |

---

### Nhóm 5: Thực hành Coding Arena

#### 16. `bai_tap`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Mã bài tập Coding |
| `ma_bai_tap` | `VARCHAR(30)` | NOT NULL, UNIQUE | Mã bài (`ARENA-ARR-01`..`ARENA-HSH-01`) |
| `nhom_kien_thuc` | `ENUM('Mảng','Linked List','Stack','Queue','Sorting','Searching','Recursion','Tree','Graph','Hash Table')` | INDEX ghép | 10 nhóm kiến thức Coding Arena |
| `chuong_id` | `INT UNSIGNED` | FK → `chuong_hoc(id)` SET NULL | Chương lý thuyết liên quan |
| `ten_bai_tap`, `mo_ta`, `dau_vao`, `dau_ra`, `vi_du_json`, `rang_buoc` | `VARCHAR` / `TEXT` / `JSON` | NOT NULL | Đề bài chuẩn phong cách lập trình thi đấu |
| `muc_do`, `code_khung_cpp`, `code_khung_python`, `code_khung_java` | `ENUM` / `TEXT` | DEFAULT `'de'` / NULL | Độ khó và khung mã nguồn khởi tạo |
| `diem_toi_da`, `xp_thuong`, `gioi_han_thoi_gian_ms`, `gioi_han_bo_nho_kb`, `is_active` | `INT UNSIGNED` / `TINYINT(1)` | DEFAULT 100 / 60 / 2000 / 262144 / 1 | Giới hạn tài nguyên và phần thưởng |

#### 17. `test_case`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Mã test case |
| `bai_tap_id` | `INT UNSIGNED` | FK → `bai_tap(id)` CASCADE | Bài tập sở hữu test case |
| `dau_vao`, `dau_ra_mong_doi` | `TEXT` | NOT NULL | Dữ liệu chuẩn `stdin` và `stdout` kỳ vọng |
| `la_test_mau`, `thu_tu` | `TINYINT(1)` / `SMALLINT UNSIGNED` | INDEX `(bai_tap_id, thu_tu)` | Phân biệt test công khai và test ẩn chấm điểm |

#### 18. `bai_nop`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Mã bài nộp |
| `nguoi_dung_id`, `bai_tap_id` | `INT UNSIGNED` | FK CASCADE, INDEX ghép | Người nộp và bài tập |
| `ngon_ngu`, `ma_nguon` | `ENUM('cpp','python','java')` / `MEDIUMTEXT` | NOT NULL | Ngôn ngữ và mã nguồn nộp |
| `trang_thai` | `ENUM('dat','khong_dat','loi_bien_dich','loi_thoi_gian','chua_cau_hinh_runner')` | NOT NULL | Trạng thái kết quả từ Sandbox Runner |
| `diem_so`, `so_test_dat`, `tong_test`, `thoi_gian_chay_ms` | `DECIMAL(6,2)` / `INT` | INDEX `diem_so DESC` | Thống kê kết quả chạy test |
| `chi_tiet_test_json`, `nhan_xet_ai`, `xp_nhan_duoc` | `LONGTEXT` / `MEDIUMTEXT` / `INT` | NULL / DEFAULT 0 | Chi tiết từng test case và phân tích từ Gemini AI |

---

### Nhóm 6: Trợ lý AI, Gamification & Chứng chỉ

#### 19. `lich_su_ai`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Mã tin nhắn hội thoại |
| `nguoi_dung_id` | `INT UNSIGNED` | FK → `nguoi_dung(id)` CASCADE | Học viên trao đổi với AI |
| `phien_chat`, `ngu_canh_trang`, `chuong_id`, `bai_hoc_id`, `cau_hoi_id`, `bai_tap_id` | `VARCHAR` / `INT UNSIGNED` | INDEX `(nguoi_dung_id, phien_chat, created_at)` | Định danh phiên chat và ngữ cảnh trang học |
| `vai_tro_tin_nhan`, `noi_dung`, `model_su_dung` | `ENUM('user','assistant')` / `MEDIUMTEXT` / `VARCHAR(80)` | NOT NULL / NULL | Nội dung hội thoại và model Gemini sử dụng |

#### 20. `thanh_tich`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Mã huy hiệu thành tích |
| `ma_thanh_tich`, `ten_thanh_tich`, `mo_ta`, `bieu_tuong`, `mau_sac` | `VARCHAR` | UNIQUE `ma_thanh_tich` | Thông tin hiển thị huy hiệu |
| `dieu_kien_loai`, `dieu_kien_gia_tri`, `xp_thuong` | `ENUM('bai_hoc','chuong','diem_thi','phong_thi','coding','streak','xp')` / `INT` | NOT NULL | Quy tắc mở khóa tự động trong `xp_engine.php` |

#### 21. `nguoi_dung_thanh_tich`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Mã bản ghi đạt huy hiệu |
| `nguoi_dung_id`, `thanh_tich_id` | `INT UNSIGNED` | FK CASCADE, UNIQUE `(nguoi_dung_id, thanh_tich_id)` | Mỗi huy hiệu chỉ mở khóa 1 lần mỗi học viên |
| `dat_duoc_luc` | `DATETIME` | DEFAULT CURRENT_TIMESTAMP | Thời điểm mở khóa |

#### 22. `nhiem_vu`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Mã nhiệm vụ |
| `ma_nhiem_vu`, `ten_nhiem_vu`, `mo_ta` | `VARCHAR` | UNIQUE `ma_nhiem_vu` | Tên và mô tả nhiệm vụ |
| `chu_ky`, `loai_muc_tieu`, `gia_tri_muc_tieu`, `xp_thuong`, `is_active` | `ENUM` / `INT` / `TINYINT` | NOT NULL | Chu kỳ (`hang_ngay`, `hang_tuan`), mục tiêu và XP thưởng |

#### 23. `tien_do_nhiem_vu`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Mã tiến độ nhiệm vụ |
| `nguoi_dung_id`, `nhiem_vu_id`, `ky_ap_dung` | `INT` / `VARCHAR(20)` | FK CASCADE, UNIQUE `(nguoi_dung_id, nhiem_vu_id, ky_ap_dung)` | Chu kỳ áp dụng (`YYYY-MM-DD` hoặc `YYYY-Www`) |
| `gia_tri_hien_tai`, `da_hoan_thanh`, `da_nhan_thuong` | `INT` / `TINYINT(1)` | DEFAULT 0 | Tiến độ hiện tại và cờ chống nhận thưởng lặp |

#### 24. `lich_su_xp`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Mã giao dịch XP |
| `nguoi_dung_id` | `INT UNSIGNED` | FK → `nguoi_dung(id)` CASCADE | Học viên nhận XP |
| `nguon_xp`, `tham_chieu_id`, `ma_chong_trung`, `so_xp`, `mo_ta` | `VARCHAR` / `BIGINT` / `INT` | UNIQUE `(nguoi_dung_id, ma_chong_trung)` | Sổ cái XP chống trùng lặp phía server |

#### 25. `chung_chi`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Mã chứng chỉ |
| `nguoi_dung_id` | `INT UNSIGNED` | FK CASCADE, UNIQUE | Mỗi học viên có tối đa 1 chứng chỉ khóa học chính |
| `ma_chung_chi`, `ho_ten_tren_chung_chi`, `ten_khoa_hoc`, `ngay_cap` | `VARCHAR` / `DATE` | UNIQUE `ma_chung_chi` | Mã xác minh (`AQ-CERT-YYYY-XXXXXX`) và thông tin in PDF |
| `trang_thai`, `chu_ky_so` | `ENUM('hop_le','thu_hoi')` / `VARCHAR(128)` | NOT NULL | Hỗ trợ Admin thu hồi/khôi phục và xác thực HMAC SHA-256 |

---

### Nhóm 7: Cộng đồng, Thông báo & Quản trị hệ thống

#### 26. `ket_ban`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Mã quan hệ kết bạn |
| `nguoi_gui_id`, `nguoi_nhan_id` | `INT UNSIGNED` | FK CASCADE, UNIQUE `(nguoi_gui_id, nguoi_nhan_id)` | Cặp người gửi – người nhận lời mời |
| `trang_thai`, `phan_hoi_luc` | `ENUM('cho_duyet','da_ket_ban','tu_choi')` / `DATETIME` | INDEX `(nguoi_nhan_id, trang_thai)` | Trạng thái lời mời và thời điểm phản hồi |

#### 27. `thong_bao`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Mã thông báo |
| `nguoi_dung_id` | `INT UNSIGNED` | FK CASCADE, INDEX `(nguoi_dung_id, da_doc, created_at DESC)` | Người nhận thông báo |
| `loai_thong_bao`, `tieu_de`, `noi_dung`, `duong_dan`, `da_doc` | `ENUM` / `VARCHAR` / `TEXT` / `TINYINT(1)` | DEFAULT `'he_thong'` / 0 | Phân loại (`hoc_tap`, `thanh_tich`, `thi_dau`, `he_thong`, `ket_ban`) |

#### 28. `nhat_ky_hoat_dong`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | Mã dòng nhật ký |
| `nguoi_dung_id` | `INT UNSIGNED` | FK → `nguoi_dung(id)` SET NULL | Người thực hiện (NULL nếu sự kiện hệ thống/chưa đăng nhập) |
| `hanh_dong`, `doi_tuong`, `doi_tuong_id`, `mo_ta` | `VARCHAR` / `BIGINT` / `TEXT` | NOT NULL / NULL | Chi tiết sự kiện nghiệp vụ hoặc bảo mật |
| `dia_chi_ip`, `user_agent`, `muc_do_log` | `VARCHAR` / `ENUM('info','warning','error','security')` | INDEX `(muc_do_log, created_at DESC)` | Truy vết nguồn gốc và phân loại mức cảnh báo |

#### 29. `cau_hinh_he_thong`
| Cột | Kiểu dữ liệu | Ràng buộc | Mô tả |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Mã cấu hình |
| `khoa_cau_hinh`, `gia_tri`, `nhom_cau_hinh`, `mo_ta` | `VARCHAR` / `TEXT` | UNIQUE `khoa_cau_hinh` | Thiết lập động (tên web, ngưỡng mở khóa, quota AI/ngày...) |

---

## 4. Chuẩn hóa, Chỉ mục và Toàn vẹn dữ liệu

1. **Đạt chuẩn hóa 3NF (Third Normal Form):**
   - **1NF:** Không chứa nhóm thuộc tính lặp đa trị trên cùng một cột quan hệ; đáp án tách riêng bảng `dap_an`, test case tách riêng `test_case`, tài liệu tham khảo tách riêng `tai_lieu_tham_khao`.
   - **2NF:** Các quan hệ nhiều–nhiều (`de_thi_cau_hoi`, `tien_do_hoc`, `mo_khoa_chuong`, `thanh_vien_phong`, `nguoi_dung_thanh_tich`, `tien_do_nhiem_vu`) có khóa thay thế (`id`) kết hợp `UNIQUE KEY` tổ hợp, không tồn tại phụ thuộc hàm bộ phận.
   - **3NF:** Tách `vai_tro` khỏi `nguoi_dung`, tách `chuong_hoc` khỏi `bai_hoc`, tách `thanh_tich`/`nhiem_vu` khỏi bảng tiến độ để loại bỏ phụ thuộc bắc cầu và dư thừa cập nhật.
2. **Chiến lược chỉ mục (Indexing):**
   - Đánh chỉ mục giảm dần trên `nguoi_dung(tong_xp DESC)`, `bai_nop(diem_so DESC)` và chỉ mục ghép `thanh_vien_phong(phong_thi_id, diem_so DESC, thoi_gian_hoan_thanh_giay ASC)` để tăng tốc Bảng xếp hạng.
   - Đánh chỉ mục lọc ghép `cau_hoi(chuong_id, muc_do, loai_cau_hoi, trang_thai_duyet)` tối ưu truy vấn sinh đề thi và phòng thi.
3. **Toàn vẹn tham chiếu & Giao dịch:**
   - Sử dụng `ON DELETE CASCADE` cho các bản ghi phụ thuộc trực tiếp (`dap_an`, `test_case`, `tien_do_hoc`, `thanh_vien_phong`) và `ON DELETE SET NULL` cho các bản ghi lịch sử cần bảo tồn (`ket_qua_thi.de_thi_id`, `nhat_ky_hoat_dong.nguoi_dung_id`).
   - Toàn bộ tác vụ liên quan đa bảng (cộng XP, nộp bài thi + mở khóa chương, duyệt đề AI, import CSV) được bọc trong `BEGIN TRANSACTION ... COMMIT / ROLLBACK`.

---

## 5. Bộ dữ liệu mẫu trong `database/ctdlgt_ai.sql`

Tệp [database/ctdlgt_ai.sql](../database/ctdlgt_ai.sql) đã khởi tạo sẵn bộ dữ liệu mẫu đồng bộ cho **28/29 bảng** (riêng `phien_dang_nhap` được sinh động khi người dùng đăng nhập thực tế):

| Nhóm bảng | Số lượng bản ghi mẫu | Nội dung tiêu biểu |
| :--- | :---: | :--- |
| `vai_tro` / `nguoi_dung` | 2 vai trò / 4 tài khoản | `admin` (`Admin@123456`), `minhanh`, `hoangnam`, `thaovy` (`HocVien@123`) |
| `chuong_hoc` / `bai_hoc` | 8 chương / 24 bài học | Phủ trọn 8 chương CTDL&GT kèm code mẫu, độ phức tạp, câu ôn tập |
| `tai_lieu_tham_khao` | 16 tài liệu | Link chính thức GeeksforGeeks, Programiz, W3Schools, VisuAlgo, CP-Algorithms, MIT OCW |
| `tien_do_hoc` / `mo_khoa_chuong` | 19 tiến độ / 14 mở khóa | `admin` mở 8/8; `minhanh` mở 1–3; `hoangnam` mở 1–2; `thaovy` mở 1 |
| `cau_hoi` / `dap_an` | 80 câu hỏi / 312 đáp án | Đủ 6 dạng câu hỏi, trải đều 10 câu/chương cho 8 chương |
| `de_thi` / `de_thi_cau_hoi` | 9 đề thi / 100 liên kết | 8 đề kiểm tra cuối chương (`FINAL-CH01`..`CH08`) + 1 đề thi thử tổng hợp 20 câu (`MOCK-ALL-20`) |
| `ket_qua_thi` | 8 lượt thi | Gồm các trường hợp đạt ≥ 8/10 mở chương và chưa đạt < 8/10 thi lại |
| `phong_thi` / `thanh_vien_phong` | 2 phòng / 5 lượt tham gia | Phòng `AQ2026` đã kết thúc có BXH; phòng `AQDEMO` đang chờ để test tham gia ngay |
| `bai_tap` / `test_case` / `bai_nop` | 10 bài / 30 test / 3 bài nộp | Phủ 10 nhóm kiến thức Coding Arena kèm bài nộp đạt 100 điểm và nhận xét AI |
| `lich_su_ai` | 4 tin nhắn | Hội thoại mẫu của `minhanh` hỏi về Linked List và Big-O/Big-Theta |
| `thanh_tich` / `nguoi_dung_thanh_tich` | 12 huy hiệu / 21 lượt đạt | Phân bổ hợp lý theo tiến độ thực tế của 4 tài khoản mẫu |
| `nhiem_vu` / `tien_do_nhiem_vu` | 5 nhiệm vụ / 8 tiến độ | Nhiệm vụ ngày (`CURDATE()`) và tuần hiện tại |
| `lich_su_xp` / `chung_chi` | 17 giao dịch XP / 1 chứng chỉ | Chứng chỉ hợp lệ mã `AQ-CERT-2026-DEMO01` để test `pages/chung_chi/xac_minh.php` |
| `ket_ban` / `thong_bao` / `nhat_ky_hoat_dong` / `cau_hinh_he_thong` | 2 / 2 / 6 / 6 bản ghi | Sẵn sàng kiểm thử đầy đủ bảng bạn bè, thông báo, log bảo mật và cấu hình Admin |

### Hướng dẫn import nhanh
1. Mở phpMyAdmin (`http://localhost/phpmyadmin`) → chọn **Import** → chọn tệp `database/ctdlgt_ai.sql` → nhấn **Import**.
2. Hoặc chạy dòng lệnh MySQL trên XAMPP:
   ```bash
   mysql -u root < D:\Xampp\htdocs\ctdlgt-ai\database\ctdlgt_ai.sql
   ```
3. Kiểm tra nhanh bằng mã chứng chỉ mẫu tại: `http://localhost/ctdlgt-ai/pages/chung_chi/xac_minh.php?ma=AQ-CERT-2026-DEMO01` hoặc đăng nhập `minhanh` / `HocVien@123` để xem đầy đủ Dashboard, lịch sử thi, bài nộp Coding, lịch sử AI và phòng thi `AQDEMO`.
