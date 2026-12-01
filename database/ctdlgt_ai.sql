-- ============================================================================
-- CƠ SỞ DỮ LIỆU HỆ THỐNG ALGOQUEST
-- Đề tài: Website hỗ trợ học lý thuyết Cấu trúc dữ liệu & Giải thuật có tích hợp AI
-- Mã hóa: UTF8MB4 | Động cơ lưu trữ: InnoDB
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `ctdlgt_ai`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `ctdlgt_ai`;

-- ----------------------------------------------------------------------------
-- 1. Bảng vai_tro
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `vai_tro`;
CREATE TABLE `vai_tro` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_vai_tro` VARCHAR(50) NOT NULL,
  `ten_vai_tro` VARCHAR(100) NOT NULL,
  `mo_ta` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vai_tro_ma` (`ma_vai_tro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Bảng nguoi_dung
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `nguoi_dung`;
CREATE TABLE `nguoi_dung` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vai_tro_id` INT UNSIGNED NOT NULL DEFAULT 2,
  `ten_tai_khoan` VARCHAR(50) NOT NULL,
  `ho_ten` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `mat_khau_hash` VARCHAR(255) DEFAULT NULL,
  `anh_dai_dien` VARCHAR(255) NOT NULL DEFAULT 'assets/images/avatars/avatar-1.svg',
  `so_dien_thoai` VARCHAR(20) DEFAULT NULL,
  `tieu_su` VARCHAR(300) DEFAULT NULL,
  `google_id` VARCHAR(120) DEFAULT NULL,
  `da_xac_thuc_email` TINYINT(1) NOT NULL DEFAULT 0,
  `ma_xac_thuc_email` VARCHAR(100) DEFAULT NULL,
  `han_xac_thuc_email` DATETIME DEFAULT NULL,
  `email_cho_xac_thuc` VARCHAR(150) DEFAULT NULL,
  `ma_khoi_phuc_mk` VARCHAR(100) DEFAULT NULL,
  `han_khoi_phuc_mk` DATETIME DEFAULT NULL,
  `tong_xp` INT UNSIGNED NOT NULL DEFAULT 0,
  `cap_do` INT UNSIGNED NOT NULL DEFAULT 1,
  `chuoi_ngay_hoc` INT UNSIGNED NOT NULL DEFAULT 0,
  `ngay_hoc_gan_nhat` DATE DEFAULT NULL,
  `trang_thai` ENUM('hoat_dong','cho_xac_thuc','bi_khoa') NOT NULL DEFAULT 'cho_xac_thuc',
  `so_lan_dang_nhap_sai` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `khoa_den_luc` DATETIME DEFAULT NULL,
  `che_do_giao_dien` ENUM('dark','light','auto') NOT NULL DEFAULT 'dark',
  `ho_so_cong_khai` TINYINT(1) NOT NULL DEFAULT 1,
  `hien_thanh_tich` TINYINT(1) NOT NULL DEFAULT 1,
  `cai_dat_thong_bao` JSON DEFAULT NULL,
  `lan_dang_nhap_cuoi` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nguoi_dung_tai_khoan` (`ten_tai_khoan`),
  UNIQUE KEY `uq_nguoi_dung_email` (`email`),
  UNIQUE KEY `uq_nguoi_dung_google` (`google_id`),
  KEY `idx_nguoi_dung_vai_tro` (`vai_tro_id`),
  KEY `idx_nguoi_dung_xp` (`tong_xp` DESC),
  KEY `idx_nguoi_dung_trang_thai` (`trang_thai`),
  CONSTRAINT `fk_nguoi_dung_vai_tro` FOREIGN KEY (`vai_tro_id`) REFERENCES `vai_tro` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Bảng phien_dang_nhap (quản lý thiết bị & ghi nhớ đăng nhập)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `phien_dang_nhap`;
CREATE TABLE `phien_dang_nhap` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nguoi_dung_id` INT UNSIGNED NOT NULL,
  `ma_phien_php` VARCHAR(128) NOT NULL,
  `token_ghi_nho` VARCHAR(128) DEFAULT NULL,
  `ten_thiet_bi` VARCHAR(150) DEFAULT NULL,
  `dia_chi_ip` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `dang_hoat_dong` TINYINT(1) NOT NULL DEFAULT 1,
  `het_han_luc` DATETIME DEFAULT NULL,
  `hoat_dong_cuoi` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_phien_user` (`nguoi_dung_id`, `dang_hoat_dong`),
  KEY `idx_phien_token` (`token_ghi_nho`),
  KEY `idx_phien_php` (`ma_phien_php`),
  CONSTRAINT `fk_phien_nguoi_dung` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Bảng chuong_hoc
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `chuong_hoc`;
CREATE TABLE `chuong_hoc` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `thu_tu` INT UNSIGNED NOT NULL,
  `ma_chuong` VARCHAR(30) NOT NULL,
  `ten_chuong` VARCHAR(200) NOT NULL,
  `mo_ta` TEXT,
  `bieu_tuong` VARCHAR(60) NOT NULL DEFAULT 'fa-layer-group',
  `mau_sac` VARCHAR(20) NOT NULL DEFAULT '#0ea5e9',
  `diem_dat_toi_thieu` DECIMAL(4,2) NOT NULL DEFAULT 8.00,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_chuong_ma` (`ma_chuong`),
  KEY `idx_chuong_thu_tu` (`thu_tu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Bảng bai_hoc
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `bai_hoc`;
CREATE TABLE `bai_hoc` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chuong_id` INT UNSIGNED NOT NULL,
  `thu_tu` INT UNSIGNED NOT NULL,
  `ma_bai` VARCHAR(50) NOT NULL,
  `tieu_de` VARCHAR(220) NOT NULL,
  `tom_tat` VARCHAR(500) DEFAULT NULL,
  `noi_dung_ly_thuyet` LONGTEXT NOT NULL,
  `vi_du_minh_hoa` MEDIUMTEXT DEFAULT NULL,
  `uu_nhuoc_diem` TEXT DEFAULT NULL,
  `do_phuc_tap_thoi_gian` VARCHAR(120) DEFAULT NULL,
  `do_phuc_tap_bo_nho` VARCHAR(120) DEFAULT NULL,
  `ma_nguon_mau` MEDIUMTEXT DEFAULT NULL,
  `ngon_ngu_mau` VARCHAR(30) NOT NULL DEFAULT 'cpp',
  `cau_hoi_on_tap_json` JSON DEFAULT NULL,
  `hinh_anh_url` VARCHAR(255) DEFAULT NULL,
  `video_url` VARCHAR(255) DEFAULT NULL,
  `xp_thuong` INT UNSIGNED NOT NULL DEFAULT 25,
  `thoi_gian_doc_phut` SMALLINT UNSIGNED NOT NULL DEFAULT 10,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bai_hoc_ma` (`ma_bai`),
  KEY `idx_bai_hoc_chuong` (`chuong_id`, `thu_tu`),
  CONSTRAINT `fk_bai_hoc_chuong` FOREIGN KEY (`chuong_id`) REFERENCES `chuong_hoc` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Bảng tai_lieu_tham_khao
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `tai_lieu_tham_khao`;
CREATE TABLE `tai_lieu_tham_khao` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chuong_id` INT UNSIGNED NOT NULL,
  `bai_hoc_id` INT UNSIGNED DEFAULT NULL,
  `tieu_de` VARCHAR(220) NOT NULL,
  `mo_ta` TEXT DEFAULT NULL,
  `url_nguon` VARCHAR(500) NOT NULL,
  `ten_nguon` VARCHAR(100) NOT NULL,
  `loai_tai_lieu` ENUM('bai_viet','truc_quan','giao_trinh','video') NOT NULL DEFAULT 'bai_viet',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tai_lieu_chuong` (`chuong_id`),
  KEY `idx_tai_lieu_bai` (`bai_hoc_id`),
  CONSTRAINT `fk_tai_lieu_chuong` FOREIGN KEY (`chuong_id`) REFERENCES `chuong_hoc` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tai_lieu_bai` FOREIGN KEY (`bai_hoc_id`) REFERENCES `bai_hoc` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Bảng tien_do_hoc
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `tien_do_hoc`;
CREATE TABLE `tien_do_hoc` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nguoi_dung_id` INT UNSIGNED NOT NULL,
  `chuong_id` INT UNSIGNED NOT NULL,
  `bai_hoc_id` INT UNSIGNED NOT NULL,
  `da_hoan_thanh` TINYINT(1) NOT NULL DEFAULT 0,
  `yeu_thich` TINYINT(1) NOT NULL DEFAULT 0,
  `ghi_chu_ca_nhan` TEXT DEFAULT NULL,
  `lan_cuoi_truy_cap` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `hoan_thanh_luc` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tien_do_user_bai` (`nguoi_dung_id`, `bai_hoc_id`),
  KEY `idx_tien_do_chuong` (`nguoi_dung_id`, `chuong_id`),
  CONSTRAINT `fk_tien_do_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tien_do_chuong` FOREIGN KEY (`chuong_id`) REFERENCES `chuong_hoc` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tien_do_bai` FOREIGN KEY (`bai_hoc_id`) REFERENCES `bai_hoc` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Bảng mo_khoa_chuong
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `mo_khoa_chuong`;
CREATE TABLE `mo_khoa_chuong` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nguoi_dung_id` INT UNSIGNED NOT NULL,
  `chuong_id` INT UNSIGNED NOT NULL,
  `da_mo_khoa` TINYINT(1) NOT NULL DEFAULT 0,
  `diem_cao_nhat` DECIMAL(4,2) NOT NULL DEFAULT 0.00,
  `da_vuot_qua` TINYINT(1) NOT NULL DEFAULT 0,
  `mo_khoa_luc` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_mo_khoa_user_chuong` (`nguoi_dung_id`, `chuong_id`),
  CONSTRAINT `fk_mo_khoa_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mo_khoa_chuong` FOREIGN KEY (`chuong_id`) REFERENCES `chuong_hoc` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Bảng cau_hoi
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `cau_hoi`;
CREATE TABLE `cau_hoi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chuong_id` INT UNSIGNED NOT NULL,
  `chu_de` VARCHAR(120) NOT NULL,
  `loai_cau_hoi` ENUM('mot_dap_an','nhieu_dap_an','dung_sai','do_phuc_tap','doc_hieu_ma','du_doan_ket_qua') NOT NULL DEFAULT 'mot_dap_an',
  `muc_do` ENUM('de','trung_binh','kho') NOT NULL DEFAULT 'de',
  `noi_dung` TEXT NOT NULL,
  `doan_ma_nguon` TEXT DEFAULT NULL,
  `giai_thich` TEXT NOT NULL,
  `nguon_tao` ENUM('thu_cong','csv','ai_gemini') NOT NULL DEFAULT 'thu_cong',
  `trang_thai_duyet` ENUM('da_duyet','cho_duyet','tu_choi') NOT NULL DEFAULT 'da_duyet',
  `nguoi_tao_id` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cau_hoi_filter` (`chuong_id`, `muc_do`, `loai_cau_hoi`, `trang_thai_duyet`),
  CONSTRAINT `fk_cau_hoi_chuong` FOREIGN KEY (`chuong_id`) REFERENCES `chuong_hoc` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cau_hoi_nguoi_tao` FOREIGN KEY (`nguoi_tao_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Bảng dap_an
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `dap_an`;
CREATE TABLE `dap_an` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cau_hoi_id` INT UNSIGNED NOT NULL,
  `noi_dung` TEXT NOT NULL,
  `la_dap_an_dung` TINYINT(1) NOT NULL DEFAULT 0,
  `thu_tu` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_dap_an_cau_hoi` (`cau_hoi_id`),
  CONSTRAINT `fk_dap_an_cau_hoi` FOREIGN KEY (`cau_hoi_id`) REFERENCES `cau_hoi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. Bảng de_thi
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `de_thi`;
CREATE TABLE `de_thi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_de` VARCHAR(40) NOT NULL,
  `ten_de_thi` VARCHAR(220) NOT NULL,
  `mo_ta` TEXT DEFAULT NULL,
  `chuong_id` INT UNSIGNED DEFAULT NULL,
  `chu_de` VARCHAR(120) DEFAULT NULL,
  `muc_do` ENUM('de','trung_binh','kho','hon_hop') NOT NULL DEFAULT 'hon_hop',
  `so_cau_hoi` INT UNSIGNED NOT NULL DEFAULT 10,
  `thoi_gian_phut` INT UNSIGNED NOT NULL DEFAULT 15,
  `loai_de` ENUM('cuoi_chuong','tu_luyen','thi_thu','nguoi_dung_tao','phong_thi') NOT NULL DEFAULT 'tu_luyen',
  `che_do_cong_khai` TINYINT(1) NOT NULL DEFAULT 1,
  `do_ai_tao` TINYINT(1) NOT NULL DEFAULT 0,
  `trang_thai_duyet` ENUM('da_duyet','cho_duyet','tu_choi') NOT NULL DEFAULT 'da_duyet',
  `nguoi_tao_id` INT UNSIGNED DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_de_thi_ma` (`ma_de`),
  KEY `idx_de_thi_chuong` (`chuong_id`, `loai_de`, `trang_thai_duyet`),
  CONSTRAINT `fk_de_thi_chuong` FOREIGN KEY (`chuong_id`) REFERENCES `chuong_hoc` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_de_thi_nguoi_tao` FOREIGN KEY (`nguoi_tao_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. Bảng de_thi_cau_hoi
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `de_thi_cau_hoi`;
CREATE TABLE `de_thi_cau_hoi` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `de_thi_id` INT UNSIGNED NOT NULL,
  `cau_hoi_id` INT UNSIGNED NOT NULL,
  `thu_tu` INT UNSIGNED NOT NULL DEFAULT 1,
  `diem_cau` DECIMAL(5,2) NOT NULL DEFAULT 1.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_de_cau_hoi` (`de_thi_id`, `cau_hoi_id`),
  KEY `idx_dtch_cau_hoi` (`cau_hoi_id`),
  CONSTRAINT `fk_dtch_de_thi` FOREIGN KEY (`de_thi_id`) REFERENCES `de_thi` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dtch_cau_hoi` FOREIGN KEY (`cau_hoi_id`) REFERENCES `cau_hoi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. Bảng ket_qua_thi
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `ket_qua_thi`;
CREATE TABLE `ket_qua_thi` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nguoi_dung_id` INT UNSIGNED NOT NULL,
  `de_thi_id` INT UNSIGNED DEFAULT NULL,
  `chuong_id` INT UNSIGNED DEFAULT NULL,
  `che_do_thi` ENUM('luyen_tap','thi_thu','cuoi_chuong','tu_tao') NOT NULL DEFAULT 'luyen_tap',
  `tong_cau` INT UNSIGNED NOT NULL,
  `so_cau_dung` INT UNSIGNED NOT NULL DEFAULT 0,
  `so_cau_sai` INT UNSIGNED NOT NULL DEFAULT 0,
  `diem_so` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `thang_diem_10` DECIMAL(4,2) NOT NULL DEFAULT 0.00,
  `thoi_gian_lam_giay` INT UNSIGNED NOT NULL DEFAULT 0,
  `xp_nhan_duoc` INT UNSIGNED NOT NULL DEFAULT 0,
  `da_dat` TINYINT(1) NOT NULL DEFAULT 0,
  `chi_tiet_tra_loi_json` LONGTEXT DEFAULT NULL,
  `bat_dau_luc` DATETIME NOT NULL,
  `nop_bai_luc` DATETIME NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_kqt_user` (`nguoi_dung_id`, `created_at` DESC),
  KEY `idx_kqt_chuong` (`chuong_id`),
  KEY `idx_kqt_de_thi` (`de_thi_id`),
  CONSTRAINT `fk_kqt_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_kqt_de_thi` FOREIGN KEY (`de_thi_id`) REFERENCES `de_thi` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_kqt_chuong` FOREIGN KEY (`chuong_id`) REFERENCES `chuong_hoc` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13b. Bảng bai_lam_nhap (lưu tự động các lựa chọn đang làm đa thiết bị)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `bai_lam_nhap`;
CREATE TABLE `bai_lam_nhap` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nguoi_dung_id` INT UNSIGNED NOT NULL,
  `khoa_bai_lam` VARCHAR(120) NOT NULL,
  `de_thi_id` INT UNSIGNED DEFAULT NULL,
  `chuong_id` INT UNSIGNED DEFAULT NULL,
  `che_do_thi` VARCHAR(30) NOT NULL DEFAULT 'luyen_tap',
  `tieu_de` VARCHAR(220) NOT NULL,
  `question_ids_json` LONGTEXT NOT NULL,
  `dap_an_chon_json` LONGTEXT NOT NULL,
  `thoi_gian_phut` INT UNSIGNED NOT NULL DEFAULT 15,
  `bat_dau_luc` DATETIME NOT NULL,
  `het_han_luc` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nhap_user_key` (`nguoi_dung_id`, `khoa_bai_lam`),
  KEY `idx_nhap_updated` (`nguoi_dung_id`, `updated_at` DESC),
  CONSTRAINT `fk_nhap_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13c. Bảng otp_rate_limits (giới hạn gửi OTP 60s & chặn spam 24h nếu quá 5 lần chưa dùng mã)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `otp_rate_limits`;
CREATE TABLE `otp_rate_limits` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pham_vi` VARCHAR(30) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `so_lan_gui_chua_dung` INT UNSIGNED NOT NULL DEFAULT 0,
  `lan_gui_cuoi` DATETIME DEFAULT NULL,
  `chan_den_luc` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_otp_limit_scope_email` (`pham_vi`, `email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. Bảng phong_thi
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `phong_thi`;
CREATE TABLE `phong_thi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_phong` VARCHAR(12) NOT NULL,
  `ten_phong` VARCHAR(160) NOT NULL,
  `chu_phong_id` INT UNSIGNED NOT NULL,
  `de_thi_id` INT UNSIGNED NOT NULL,
  `chuong_id` INT UNSIGNED DEFAULT NULL,
  `muc_do` ENUM('de','trung_binh','kho','hon_hop') NOT NULL DEFAULT 'hon_hop',
  `so_cau_hoi` INT UNSIGNED NOT NULL DEFAULT 10,
  `thoi_gian_phut` INT UNSIGNED NOT NULL DEFAULT 10,
  `so_nguoi_toi_da` TINYINT UNSIGNED NOT NULL DEFAULT 20,
  `trang_thai` ENUM('cho','dang_thi','ket_thuc','da_dong') NOT NULL DEFAULT 'cho',
  `bat_dau_luc` DATETIME DEFAULT NULL,
  `ket_thuc_luc` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_phong_thi_ma` (`ma_phong`),
  KEY `idx_phong_trang_thai` (`trang_thai`),
  CONSTRAINT `fk_phong_chu` FOREIGN KEY (`chu_phong_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_phong_de` FOREIGN KEY (`de_thi_id`) REFERENCES `de_thi` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_phong_chuong` FOREIGN KEY (`chuong_id`) REFERENCES `chuong_hoc` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 15. Bảng thanh_vien_phong
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `thanh_vien_phong`;
CREATE TABLE `thanh_vien_phong` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `phong_thi_id` INT UNSIGNED NOT NULL,
  `nguoi_dung_id` INT UNSIGNED NOT NULL,
  `trang_thai_nguoi_choi` ENUM('san_sang','dang_lam','da_nop') NOT NULL DEFAULT 'san_sang',
  `diem_so` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `so_cau_dung` INT UNSIGNED NOT NULL DEFAULT 0,
  `so_cau_sai` INT UNSIGNED NOT NULL DEFAULT 0,
  `thoi_gian_hoan_thanh_giay` INT UNSIGNED NOT NULL DEFAULT 0,
  `thu_hang` INT UNSIGNED DEFAULT NULL,
  `chi_tiet_tra_loi_json` LONGTEXT DEFAULT NULL,
  `da_nop_bai` TINYINT(1) NOT NULL DEFAULT 0,
  `tham_gia_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `nop_bai_luc` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tv_phong` (`phong_thi_id`, `nguoi_dung_id`),
  KEY `idx_tv_rank` (`phong_thi_id`, `diem_so` DESC, `thoi_gian_hoan_thanh_giay` ASC),
  CONSTRAINT `fk_tv_phong` FOREIGN KEY (`phong_thi_id`) REFERENCES `phong_thi` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tv_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 16. Bảng bai_tap (Coding Arena)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `bai_tap`;
CREATE TABLE `bai_tap` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_bai_tap` VARCHAR(30) NOT NULL,
  `nhom_kien_thuc` ENUM('Mảng','Linked List','Stack','Queue','Sorting','Searching','Recursion','Tree','Graph','Hash Table') NOT NULL,
  `chuong_id` INT UNSIGNED DEFAULT NULL,
  `ten_bai_tap` VARCHAR(220) NOT NULL,
  `mo_ta` TEXT NOT NULL,
  `dau_vao` TEXT NOT NULL,
  `dau_ra` TEXT NOT NULL,
  `vi_du_json` JSON NOT NULL,
  `rang_buoc` TEXT NOT NULL,
  `muc_do` ENUM('de','trung_binh','kho') NOT NULL DEFAULT 'de',
  `code_khung_cpp` TEXT DEFAULT NULL,
  `code_khung_python` TEXT DEFAULT NULL,
  `code_khung_java` TEXT DEFAULT NULL,
  `diem_toi_da` INT UNSIGNED NOT NULL DEFAULT 100,
  `xp_thuong` INT UNSIGNED NOT NULL DEFAULT 60,
  `gioi_han_thoi_gian_ms` INT UNSIGNED NOT NULL DEFAULT 2000,
  `gioi_han_bo_nho_kb` INT UNSIGNED NOT NULL DEFAULT 262144,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bai_tap_ma` (`ma_bai_tap`),
  KEY `idx_bai_tap_nhom` (`nhom_kien_thuc`, `muc_do`),
  CONSTRAINT `fk_bai_tap_chuong` FOREIGN KEY (`chuong_id`) REFERENCES `chuong_hoc` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 17. Bảng test_case
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `test_case`;
CREATE TABLE `test_case` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `bai_tap_id` INT UNSIGNED NOT NULL,
  `dau_vao` TEXT NOT NULL,
  `dau_ra_mong_doi` TEXT NOT NULL,
  `la_test_mau` TINYINT(1) NOT NULL DEFAULT 0,
  `thu_tu` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_test_case_bai` (`bai_tap_id`, `thu_tu`),
  CONSTRAINT `fk_test_case_bai` FOREIGN KEY (`bai_tap_id`) REFERENCES `bai_tap` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 18. Bảng bai_nop
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `bai_nop`;
CREATE TABLE `bai_nop` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nguoi_dung_id` INT UNSIGNED NOT NULL,
  `bai_tap_id` INT UNSIGNED NOT NULL,
  `ngon_ngu` ENUM('cpp','python','java') NOT NULL DEFAULT 'cpp',
  `ma_nguon` MEDIUMTEXT NOT NULL,
  `trang_thai` ENUM('dat','khong_dat','loi_bien_dich','loi_thoi_gian','chua_cau_hinh_runner') NOT NULL DEFAULT 'khong_dat',
  `diem_so` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `so_test_dat` INT UNSIGNED NOT NULL DEFAULT 0,
  `tong_test` INT UNSIGNED NOT NULL DEFAULT 0,
  `thoi_gian_chay_ms` INT UNSIGNED NOT NULL DEFAULT 0,
  `chi_tiet_test_json` LONGTEXT DEFAULT NULL,
  `nhan_xet_ai` MEDIUMTEXT DEFAULT NULL,
  `xp_nhan_duoc` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bai_nop_user` (`nguoi_dung_id`, `bai_tap_id`),
  KEY `idx_bai_nop_diem` (`diem_so` DESC),
  CONSTRAINT `fk_bai_nop_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bai_nop_bai` FOREIGN KEY (`bai_tap_id`) REFERENCES `bai_tap` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 19. Bảng lich_su_ai
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `lich_su_ai`;
CREATE TABLE `lich_su_ai` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nguoi_dung_id` INT UNSIGNED NOT NULL,
  `phien_chat` VARCHAR(64) NOT NULL,
  `ngu_canh_trang` VARCHAR(120) DEFAULT NULL,
  `chuong_id` INT UNSIGNED DEFAULT NULL,
  `bai_hoc_id` INT UNSIGNED DEFAULT NULL,
  `cau_hoi_id` INT UNSIGNED DEFAULT NULL,
  `bai_tap_id` INT UNSIGNED DEFAULT NULL,
  `vai_tro_tin_nhan` ENUM('user','assistant') NOT NULL,
  `noi_dung` MEDIUMTEXT NOT NULL,
  `model_su_dung` VARCHAR(80) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lich_su_ai_user` (`nguoi_dung_id`, `phien_chat`, `created_at`),
  CONSTRAINT `fk_ai_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 20. Bảng thanh_tich
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `thanh_tich`;
CREATE TABLE `thanh_tich` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_thanh_tich` VARCHAR(50) NOT NULL,
  `ten_thanh_tich` VARCHAR(140) NOT NULL,
  `mo_ta` VARCHAR(255) NOT NULL,
  `bieu_tuong` VARCHAR(60) NOT NULL DEFAULT 'fa-trophy',
  `mau_sac` VARCHAR(20) NOT NULL DEFAULT '#f59e0b',
  `dieu_kien_loai` ENUM('bai_hoc','chuong','diem_thi','phong_thi','coding','streak','xp') NOT NULL,
  `dieu_kien_gia_tri` INT UNSIGNED NOT NULL DEFAULT 1,
  `xp_thuong` INT UNSIGNED NOT NULL DEFAULT 50,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_thanh_tich_ma` (`ma_thanh_tich`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 21. Bảng nguoi_dung_thanh_tich
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `nguoi_dung_thanh_tich`;
CREATE TABLE `nguoi_dung_thanh_tich` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nguoi_dung_id` INT UNSIGNED NOT NULL,
  `thanh_tich_id` INT UNSIGNED NOT NULL,
  `dat_duoc_luc` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_thanh_tich` (`nguoi_dung_id`, `thanh_tich_id`),
  CONSTRAINT `fk_ndtt_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ndtt_tt` FOREIGN KEY (`thanh_tich_id`) REFERENCES `thanh_tich` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 22. Bảng nhiem_vu
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `nhiem_vu`;
CREATE TABLE `nhiem_vu` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_nhiem_vu` VARCHAR(50) NOT NULL,
  `ten_nhiem_vu` VARCHAR(160) NOT NULL,
  `mo_ta` VARCHAR(255) NOT NULL,
  `chu_ky` ENUM('hang_ngay','hang_tuan') NOT NULL DEFAULT 'hang_ngay',
  `loai_muc_tieu` ENUM('hoc_bai','lam_quiz','nhan_xp','coding','thi_dau') NOT NULL,
  `gia_tri_muc_tieu` INT UNSIGNED NOT NULL DEFAULT 1,
  `xp_thuong` INT UNSIGNED NOT NULL DEFAULT 30,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nhiem_vu_ma` (`ma_nhiem_vu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 23. Bảng tien_do_nhiem_vu
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `tien_do_nhiem_vu`;
CREATE TABLE `tien_do_nhiem_vu` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nguoi_dung_id` INT UNSIGNED NOT NULL,
  `nhiem_vu_id` INT UNSIGNED NOT NULL,
  `ky_ap_dung` VARCHAR(20) NOT NULL,
  `gia_tri_hien_tai` INT UNSIGNED NOT NULL DEFAULT 0,
  `da_hoan_thanh` TINYINT(1) NOT NULL DEFAULT 0,
  `da_nhan_thuong` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tdnv` (`nguoi_dung_id`, `nhiem_vu_id`, `ky_ap_dung`),
  CONSTRAINT `fk_tdnv_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tdnv_nv` FOREIGN KEY (`nhiem_vu_id`) REFERENCES `nhiem_vu` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 24. Bảng lich_su_xp (chống cộng điểm trùng lặp)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `lich_su_xp`;
CREATE TABLE `lich_su_xp` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nguoi_dung_id` INT UNSIGNED NOT NULL,
  `nguon_xp` VARCHAR(50) NOT NULL,
  `tham_chieu_id` BIGINT UNSIGNED DEFAULT NULL,
  `ma_chong_trung` VARCHAR(100) NOT NULL,
  `so_xp` INT UNSIGNED NOT NULL,
  `mo_ta` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_xp_chong_trung` (`nguoi_dung_id`, `ma_chong_trung`),
  KEY `idx_xp_user_date` (`nguoi_dung_id`, `created_at`),
  CONSTRAINT `fk_xp_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 25. Bảng chung_chi
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `chung_chi`;
CREATE TABLE `chung_chi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nguoi_dung_id` INT UNSIGNED NOT NULL,
  `ma_chung_chi` VARCHAR(40) NOT NULL,
  `ho_ten_tren_chung_chi` VARCHAR(150) NOT NULL,
  `ten_khoa_hoc` VARCHAR(220) NOT NULL,
  `ngay_cap` DATE NOT NULL,
  `trang_thai` ENUM('hop_le','thu_hoi') NOT NULL DEFAULT 'hop_le',
  `chu_ky_so` VARCHAR(128) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_chung_chi_ma` (`ma_chung_chi`),
  UNIQUE KEY `uq_chung_chi_user` (`nguoi_dung_id`),
  CONSTRAINT `fk_chung_chi_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 26. Bảng ket_ban
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `ket_ban`;
CREATE TABLE `ket_ban` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nguoi_gui_id` INT UNSIGNED NOT NULL,
  `nguoi_nhan_id` INT UNSIGNED NOT NULL,
  `trang_thai` ENUM('cho_duyet','da_ket_ban','tu_choi') NOT NULL DEFAULT 'cho_duyet',
  `phan_hoi_luc` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ket_ban_cap` (`nguoi_gui_id`, `nguoi_nhan_id`),
  KEY `idx_ket_ban_nhan` (`nguoi_nhan_id`, `trang_thai`),
  CONSTRAINT `fk_kb_gui` FOREIGN KEY (`nguoi_gui_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_kb_nhan` FOREIGN KEY (`nguoi_nhan_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 27. Bảng thong_bao
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `thong_bao`;
CREATE TABLE `thong_bao` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nguoi_dung_id` INT UNSIGNED NOT NULL,
  `loai_thong_bao` ENUM('hoc_tap','thanh_tich','thi_dau','he_thong','ket_ban') NOT NULL DEFAULT 'he_thong',
  `tieu_de` VARCHAR(180) NOT NULL,
  `noi_dung` TEXT NOT NULL,
  `duong_dan` VARCHAR(255) DEFAULT NULL,
  `da_doc` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tb_user_read` (`nguoi_dung_id`, `da_doc`, `created_at` DESC),
  CONSTRAINT `fk_tb_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 28. Bảng nhat_ky_hoat_dong
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `nhat_ky_hoat_dong`;
CREATE TABLE `nhat_ky_hoat_dong` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nguoi_dung_id` INT UNSIGNED DEFAULT NULL,
  `hanh_dong` VARCHAR(100) NOT NULL,
  `doi_tuong` VARCHAR(80) DEFAULT NULL,
  `doi_tuong_id` BIGINT UNSIGNED DEFAULT NULL,
  `mo_ta` TEXT DEFAULT NULL,
  `dia_chi_ip` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `muc_do_log` ENUM('info','warning','error','security') NOT NULL DEFAULT 'info',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_user` (`nguoi_dung_id`, `created_at` DESC),
  KEY `idx_log_level` (`muc_do_log`, `created_at` DESC),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 29. Bảng cau_hinh_he_thong
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `cau_hinh_he_thong`;
CREATE TABLE `cau_hinh_he_thong` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `khoa_cau_hinh` VARCHAR(100) NOT NULL,
  `gia_tri` TEXT DEFAULT NULL,
  `nhom_cau_hinh` VARCHAR(50) NOT NULL DEFAULT 'chung',
  `mo_ta` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cau_hinh_khoa` (`khoa_cau_hinh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DỮ LIỆU MẪU KHỞI TẠO HỆ THỐNG
-- ============================================================================

INSERT INTO `vai_tro` (`id`, `ma_vai_tro`, `ten_vai_tro`, `mo_ta`) VALUES
(1, 'quan_tri_vien', 'Quản trị viên (Admin)', 'Toàn quyền quản lý nội dung, người dùng, ngân hàng đề và cấu hình hệ thống'),
(2, 'hoc_vien', 'Học viên', 'Học lý thuyết, trực quan hóa, thi trắc nghiệm, thi đấu và thực hành lập trình');

-- Mật khẩu mẫu:
-- admin: Admin@123456 (Cần đổi ngay sau khi cài đặt)
-- minhanh, hoangnam, thaovy: HocVien@123
INSERT INTO `nguoi_dung`
(`id`, `vai_tro_id`, `ten_tai_khoan`, `ho_ten`, `email`, `mat_khau_hash`, `anh_dai_dien`, `tieu_su`, `da_xac_thuc_email`, `tong_xp`, `cap_do`, `chuoi_ngay_hoc`, `ngay_hoc_gan_nhat`, `trang_thai`, `che_do_giao_dien`, `cai_dat_thong_bao`) VALUES
(1, 1, 'admin', 'Quản Trị Viên AlgoQuest', 'admin@algoquest.local', '$2y$10$C4qHigM9z69sOK7b8foofur3n7wuMDctSMtUi8YZlBZChqIzLnSye', 'assets/images/avatars/avatar-admin.svg', 'Quản trị hệ thống học tập CTDL&GT AlgoQuest', 1, 1250, 6, 7, CURDATE(), 'hoat_dong', 'dark', '{"hoc_tap":true,"nhac_nho":true,"thanh_tich":true,"thi_dau":true,"he_thong":true}'),
(2, 2, 'minhanh', 'Nguyễn Minh Anh', 'minhanh.demo@gmail.com', '$2y$10$nsoTxSSGvKSGnSToDSIJsO.J/SySc6KNh7nN.s0UN9ZpoxjjItrxK', 'assets/images/avatars/avatar-2.svg', 'Sinh viên CNTT năm 2 - Yêu thích thuật toán Đồ thị & Quy hoạch động', 1, 680, 4, 5, CURDATE(), 'hoat_dong', 'dark', '{"hoc_tap":true,"nhac_nho":true,"thanh_tich":true,"thi_dau":true,"he_thong":true}'),
(3, 2, 'hoangnam', 'Trần Hoàng Nam', 'hoangnam.demo@gmail.com', '$2y$10$nsoTxSSGvKSGnSToDSIJsO.J/SySc6KNh7nN.s0UN9ZpoxjjItrxK', 'assets/images/avatars/avatar-3.svg', 'Luyện phỏng vấn thuật toán mỗi ngày', 1, 420, 3, 3, CURDATE(), 'hoat_dong', 'dark', '{"hoc_tap":true,"nhac_nho":true,"thanh_tich":true,"thi_dau":true,"he_thong":true}'),
(4, 2, 'thaovy', 'Lê Thảo Vy', 'thaovy.demo@gmail.com', '$2y$10$nsoTxSSGvKSGnSToDSIJsO.J/SySc6KNh7nN.s0UN9ZpoxjjItrxK', 'assets/images/avatars/avatar-4.svg', 'Mục tiêu đạt chứng chỉ AlgoQuest trong tháng này', 1, 180, 2, 2, CURDATE(), 'hoat_dong', 'dark', '{"hoc_tap":true,"nhac_nho":true,"thanh_tich":true,"thi_dau":true,"he_thong":true}');

INSERT INTO `chuong_hoc` (`id`, `thu_tu`, `ma_chuong`, `ten_chuong`, `mo_ta`, `bieu_tuong`, `mau_sac`, `diem_dat_toi_thieu`, `is_active`) VALUES
(1, 1, 'CH01', 'Tổng quan về Cấu trúc dữ liệu và Giải thuật', 'Nền tảng về cấu trúc dữ liệu, giải thuật, phân loại và đánh giá độ phức tạp Big-O, Big-Omega, Big-Theta.', 'fa-compass', '#0ea5e9', 8.00, 1),
(2, 2, 'CH02', 'Mảng và Danh sách liên kết', 'Mảng một chiều, mảng hai chiều, danh sách liên kết đơn, đôi và vòng cùng phân tích thao tác bộ nhớ.', 'fa-link', '#6366f1', 8.00, 1),
(3, 3, 'CH03', 'Ngăn xếp và Hàng đợi', 'Cơ chế LIFO/FIFO với Stack, Queue, Circular Queue, Deque và các ứng dụng thực tế.', 'fa-layer-group', '#10b981', 8.00, 1),
(4, 4, 'CH04', 'Đệ quy', 'Tư duy đệ quy, điều kiện dừng, đệ quy tuyến tính, đệ quy nhị phân và khử đệ quy.', 'fa-infinity', '#f59e0b', 8.00, 1),
(5, 5, 'CH05', 'Tìm kiếm và Sắp xếp', 'Linear Search, Binary Search cùng các thuật toán sắp xếp cơ bản đến chia để trị (Merge Sort, Quick Sort).', 'fa-arrow-up-wide-short', '#ec4899', 8.00, 1),
(6, 6, 'CH06', 'Cây (Tree)', 'Cây tổng quát, Binary Tree, Binary Search Tree, cây cân bằng AVL, Heap và các phép duyệt DFS/BFS.', 'fa-diagram-project', '#14b8a6', 8.00, 1),
(7, 7, 'CH07', 'Đồ thị (Graph)', 'Biểu diễn đồ thị bằng ma trận kề, danh sách kề, thuật toán duyệt DFS/BFS và đường đi ngắn nhất Dijkstra.', 'fa-circle-nodes', '#8b5cf6', 8.00, 1),
(8, 8, 'CH08', 'Bảng băm và Cấu trúc dữ liệu nâng cao', 'Hash Table, hàm băm, xử lý va chạm (Chaining, Open Addressing) và các ứng dụng hiệu năng cao.', 'fa-hashtag', '#f97316', 8.00, 1);

-- Mở khóa mặc định Chương 1 cho tất cả tài khoản mẫu; riêng Admin mở toàn bộ
INSERT INTO `mo_khoa_chuong` (`nguoi_dung_id`, `chuong_id`, `da_mo_khoa`, `diem_cao_nhat`, `da_vuot_qua`, `mo_khoa_luc`) VALUES
(1, 1, 1, 10.00, 1, NOW()), (1, 2, 1, 10.00, 1, NOW()), (1, 3, 1, 10.00, 1, NOW()), (1, 4, 1, 10.00, 1, NOW()),
(1, 5, 1, 9.50, 1, NOW()), (1, 6, 1, 9.00, 1, NOW()), (1, 7, 1, 9.00, 1, NOW()), (1, 8, 1, 9.00, 1, NOW()),
(2, 1, 1, 9.00, 1, NOW()), (2, 2, 1, 8.50, 1, NOW()), (2, 3, 1, 0.00, 0, NOW()),
(3, 1, 1, 8.00, 1, NOW()), (3, 2, 1, 0.00, 0, NOW()),
(4, 1, 1, 0.00, 0, NOW());

INSERT INTO `tai_lieu_tham_khao` (`chuong_id`, `tieu_de`, `mo_ta`, `url_nguon`, `ten_nguon`, `loai_tai_lieu`) VALUES
(1, 'DSA Tutorial - Learn Data Structures and Algorithms', 'Tổng hợp bài giảng chuẩn về CTDL&GT và độ phức tạp thuật toán.', 'https://www.geeksforgeeks.org/dsa/dsa-tutorial-learn-data-structures-and-algorithms/', 'GeeksforGeeks', 'bai_viet'),
(1, 'Asymptotic Analysis: Big-O, Omega and Theta', 'Giải thích trực quan ký pháp tiệm cận Big-O, Big-Omega và Big-Theta.', 'https://www.programiz.com/dsa/asymptotic-notations', 'Programiz', 'bai_viet'),
(2, 'DSA Arrays & Linked Lists', 'Hướng dẫn mảng và danh sách liên kết dễ hiểu kèm ví dụ minh họa.', 'https://www.w3schools.com/dsa/index.php', 'W3Schools', 'bai_viet'),
(2, 'Linked List Visualization', 'Công cụ trực quan hóa thao tác trên danh sách liên kết đơn và đôi.', 'https://visualgo.net/en/list', 'VisuAlgo', 'truc_quan'),
(3, 'Stack Data Structure', 'Nguyên lý LIFO, cài đặt Stack bằng mảng và ứng dụng thực tế.', 'https://www.programiz.com/dsa/stack', 'Programiz', 'bai_viet'),
(3, 'Queue & Circular Queue Data Structure', 'Nguyên lý FIFO, hàng đợi vòng và hàng đợi hai đầu Deque.', 'https://www.programiz.com/dsa/queue', 'Programiz', 'bai_viet'),
(4, 'Introduction to Recursion', 'Phân tích điều kiện dừng, call stack và các dạng đệ quy phổ biến.', 'https://www.geeksforgeeks.org/dsa/introduction-to-recursion-2/', 'GeeksforGeeks', 'bai_viet'),
(4, 'Recursion in Data Structures', 'Ví dụ cài đặt đệ quy tuyến tính, nhị phân và Tháp Hà Nội.', 'https://www.programiz.com/dsa/recursion', 'Programiz', 'bai_viet'),
(5, 'Sorting Algorithms Visualization', 'Mô phỏng động Bubble, Selection, Insertion, Merge và Quick Sort.', 'https://visualgo.net/en/sorting', 'VisuAlgo', 'truc_quan'),
(5, 'DSA Binary Search', 'Tìm kiếm nhị phân và phân tích độ phức tạp O(log n).', 'https://www.w3schools.com/dsa/dsa_algo_binarysearch.php', 'W3Schools', 'bai_viet'),
(6, 'Binary Search Tree & AVL Tree Visualization', 'Trực quan hóa chèn, xóa, duyệt cây và xoay cân bằng AVL.', 'https://visualgo.net/en/bst', 'VisuAlgo', 'truc_quan'),
(6, 'Binary Tree Data Structure', 'Kiến thức cây nhị phân, Heap và các phép duyệt Pre/In/Post-order.', 'https://www.geeksforgeeks.org/dsa/binary-tree-data-structure/', 'GeeksforGeeks', 'bai_viet'),
(7, 'Graph Traversal & Shortest Path', 'Trực quan hóa DFS, BFS và thuật toán tìm đường đi ngắn nhất Dijkstra.', 'https://visualgo.net/en/dfsbfs', 'VisuAlgo', 'truc_quan'),
(7, 'Algorithms for Competitive Programming - Graphs', 'Tài liệu chuyên sâu về thuật toán đồ thị cho sinh viên CNTT.', 'https://cp-algorithms.com/', 'CP-Algorithms', 'giao_trinh'),
(8, 'Hash Table Data Structure', 'Hàm băm, hệ số tải và kỹ thuật xử lý đụng độ trong Hash Table.', 'https://www.programiz.com/dsa/hash-table', 'Programiz', 'bai_viet'),
(8, 'MIT OCW 6.006 Introduction to Algorithms', 'Giáo trình chính thức môn Nhập môn Thuật toán của Viện Công nghệ Massachusetts.', 'https://ocw.mit.edu/courses/6-006-introduction-to-algorithms-spring-2020/', 'MIT OpenCourseWare', 'giao_trinh');

INSERT INTO `thanh_tich` (`ma_thanh_tich`, `ten_thanh_tich`, `mo_ta`, `bieu_tuong`, `mau_sac`, `dieu_kien_loai`, `dieu_kien_gia_tri`, `xp_thuong`) VALUES
('FIRST_LESSON', 'Bước chân đầu tiên', 'Hoàn thành bài học lý thuyết đầu tiên trên AlgoQuest', 'fa-shoe-prints', '#0ea5e9', 'bai_hoc', 1, 30),
('BOOKWORM_5', 'Mọt sách thuật toán', 'Hoàn thành 5 bài học lý thuyết bất kỳ', 'fa-book-open-reader', '#6366f1', 'bai_hoc', 5, 60),
('SCHOLAR_15', 'Học giả CTDL&GT', 'Hoàn thành 15 bài học lý thuyết', 'fa-graduation-cap', '#10b981', 'bai_hoc', 15, 120),
('CH_MASTER_1', 'Mở khóa Chương 2', 'Đạt tối thiểu 8/10 ở bài kiểm tra cuối Chương 1', 'fa-unlock-keyhole', '#f59e0b', 'chuong', 2, 80),
('CH_MASTER_4', 'Nửa chặng đường', 'Mở khóa đến Chương 4 trở lên', 'fa-flag-checkered', '#ec4899', 'chuong', 4, 150),
('CH_ALL_8', 'Bậc thầy 8 Chương', 'Hoàn thành và vượt qua tất cả 8 chương học chính', 'fa-crown', '#eab308', 'chuong', 8, 300),
('STREAK_3', 'Ngọn lửa kiên trì', 'Duy trì chuỗi học liên tiếp 3 ngày', 'fa-fire', '#f97316', 'streak', 3, 50),
('STREAK_7', 'Tuần lễ thép', 'Duy trì chuỗi học liên tiếp 7 ngày', 'fa-fire-flame-curved', '#ef4444', 'streak', 7, 150),
('CODER_1', 'Chiến binh Coding Arena', 'Giải thành công ít nhất 1 bài tập lập trình', 'fa-code', '#14b8a6', 'coding', 1, 70),
('CODER_5', 'Thợ rèn mã nguồn', 'Giải thành công 5 bài tập lập trình', 'fa-laptop-code', '#8b5cf6', 'coding', 5, 200),
('ARENA_WIN', 'Đấu sĩ phòng thi', 'Tham gia hoàn thành 1 trận thi đấu nhiều người', 'fa-swords', '#06b6d4', 'phong_thi', 1, 60),
('XP_1000', 'Ngàn điểm kinh nghiệm', 'Tích lũy tổng cộng từ 1.000 XP trở lên', 'fa-bolt', '#f59e0b', 'xp', 1000, 100);

INSERT INTO `nhiem_vu` (`ma_nhiem_vu`, `ten_nhiem_vu`, `mo_ta`, `chu_ky`, `loai_muc_tieu`, `gia_tri_muc_tieu`, `xp_thuong`) VALUES
('DAILY_LEARN_1', 'Hoàn thành 1 bài học hôm nay', 'Đọc và đánh dấu hoàn thành ít nhất 1 bài học lý thuyết trong ngày', 'hang_ngay', 'hoc_bai', 1, 25),
('DAILY_QUIZ_1', 'Thử sức với 1 bài trắc nghiệm', 'Hoàn thành 1 bài ôn tập hoặc kiểm tra trắc nghiệm hôm nay', 'hang_ngay', 'lam_quiz', 1, 30),
('DAILY_XP_50', 'Tích lũy 50 XP trong ngày', 'Nhận thêm ít nhất 50 XP từ mọi hoạt động học tập hôm nay', 'hang_ngay', 'nhan_xp', 50, 35),
('WEEKLY_CODE_2', 'Giải 2 bài Coding Arena trong tuần', 'Nộp và vượt qua test case của 2 bài tập lập trình tuần này', 'hang_tuan', 'coding', 2, 100),
('WEEKLY_ROOM_1', 'Tham gia 1 phòng thi đấu trong tuần', 'Cùng bạn bè hoàn thành 1 phòng thi đấu nhiều người', 'hang_tuan', 'thi_dau', 1, 80);

INSERT INTO `cau_hinh_he_thong` (`khoa_cau_hinh`, `gia_tri`, `nhom_cau_hinh`, `mo_ta`) VALUES
('ten_website', 'AlgoQuest – Chinh phục Cấu trúc dữ liệu và Giải thuật', 'chung', 'Tên hiển thị chính thức của nền tảng'),
('mo_ta_website', 'Nền tảng học lý thuyết CTDL&GT theo phong cách Gamified tích hợp Trực quan hóa và AI Gemini', 'chung', 'Mô tả ngắn cho SEO và trang giới thiệu'),
('diem_mo_khoa_chuong', '8', 'hoc_tap', 'Điểm tối thiểu thang 10 để mở khóa chương tiếp theo'),
('cho_phep_dang_ky', '1', 'bao_mat', 'Bật/tắt chức năng đăng ký tài khoản mới'),
('yeu_cau_xac_thuc_email', '1', 'bao_mat', 'Yêu cầu xác thực email khi đăng ký tài khoản mới'),
('gioi_han_ai_ngay', '50', 'ai', 'Số lượt hỏi AI Gemini tối đa mỗi ngày cho 1 học viên');

INSERT INTO `ket_ban` (`nguoi_gui_id`, `nguoi_nhan_id`, `trang_thai`, `phan_hoi_luc`) VALUES
(2, 3, 'da_ket_ban', NOW()),
(2, 4, 'cho_duyet', NULL);

INSERT INTO `thong_bao` (`nguoi_dung_id`, `loai_thong_bao`, `tieu_de`, `noi_dung`, `duong_dan`) VALUES
(2, 'he_thong', 'Chào mừng đến với AlgoQuest!', 'Bạn đã mở khóa Chương 1 & Chương 2. Hãy tiếp tục chinh phục Chương 3 nhé.', 'pages/ly_thuyet/index.php'),
(2, 'ket_ban', 'Lời mời kết bạn mới', 'Trần Hoàng Nam đã trở thành bạn học cùng bạn.', 'pages/thanh_tich/index.php');

-- ============================================================================
-- DỮ LIỆU MẪU BÀI HỌC CHI TIẾT (8 CHƯƠNG x 3 BÀI = 24 BÀI HỌC)
-- ============================================================================

INSERT INTO `bai_hoc`
(`id`, `chuong_id`, `thu_tu`, `ma_bai`, `tieu_de`, `tom_tat`, `noi_dung_ly_thuyet`, `vi_du_minh_hoa`, `uu_nhuoc_diem`, `do_phuc_tap_thoi_gian`, `do_phuc_tap_bo_nho`, `ma_nguon_mau`, `ngon_ngu_mau`, `cau_hoi_on_tap_json`, `xp_thuong`, `thoi_gian_doc_phut`) VALUES
(1, 1, 1, 'CH01-B01', 'Khái niệm Cấu trúc dữ liệu & Giải thuật',
'Hiểu bản chất của dữ liệu, cách tổ chức bộ nhớ hiệu quả và mối quan hệ mật thiết giữa Cấu trúc dữ liệu và Giải thuật.',
'<h3>1. Cấu trúc dữ liệu (Data Structure) là gì?</h3>
<p><strong>Cấu trúc dữ liệu</strong> là cách tổ chức, quản lý và lưu trữ dữ liệu trong bộ nhớ máy tính sao cho có thể truy cập và thao tác một cách hiệu quả nhất.</p>
<p>Niklaus Wirth từng đúc kết công thức kinh điển: <code>Chương trình = Cấu trúc dữ liệu + Giải thuật</code>.</p>
<h3>2. Giải thuật (Algorithm) là gì?</h3>
<p><strong>Giải thuật</strong> là một dãy hữu hạn các bước thao tác rõ ràng, xác định nhằm biến đổi dữ liệu đầu vào (Input) thành kết quả đầu ra (Output) mong muốn.</p>
<ul>
<li><strong>Tính xác định (Definiteness):</strong> Mỗi bước phải rõ ràng, không mơ hồ.</li>
<li><strong>Tính hữu hạn (Finiteness):</strong> Phải dừng sau một số bước hữu hạn.</li>
<li><strong>Tính hiệu quả (Effectiveness):</strong> Thực thi được trong thời gian và bộ nhớ hợp lý.</li>
<li><strong>Đầu vào &amp; Đầu ra:</strong> Có 0 hoặc nhiều đầu vào, tối thiểu 1 đầu ra.</li>
</ul>
<h3>3. Phân loại cấu trúc dữ liệu</h3>
<ul>
<li><strong>Tuyến tính (Linear):</strong> Mảng, Danh sách liên kết, Ngăn xếp (Stack), Hàng đợi (Queue).</li>
<li><strong>Phi tuyến (Non-linear):</strong> Cây (Tree), Đồ thị (Graph).</li>
<li><strong>Cấu trúc ánh xạ / băm:</strong> Bảng băm (Hash Table), Tập hợp (Set).</li>
</ul>',
'<p>Ví dụ thực tế: Danh bạ điện thoại lưu theo thứ tự bảng chữ cái giúp tìm tên bằng Tìm kiếm nhị phân nhanh gấp hàng trăm lần so với lưu ngẫu nhiên.</p>',
'<ul><li><strong>Ưu điểm chọn đúng CTDL:</strong> Giảm thời gian chạy từ hàng giờ xuống vài mili-giây, tiết kiệm RAM.</li><li><strong>Nhược điểm nếu chọn sai:</strong> Tốn bộ nhớ dư thừa hoặc thao tác thêm/xóa cực chậm.</li></ul>',
'Phụ thuộc thao tác (O(1) đến O(n log n))', 'O(n) cho n phần tử',
'#include <iostream>
#include <vector>
using namespace std;

int tinhTong(const vector<int>& a) {
    int tong = 0;
    for (int x : a) tong += x;
    return tong;
}
int main() {
    vector<int> mang = {2, 5, 8, 11};
    cout << "Tong = " << tinhTong(mang) << endl;
    return 0;
}', 'cpp',
'[{"q":"Hai thành phần cốt lõi tạo nên một chương trình theo Niklaus Wirth là gì?","a":"Cấu trúc dữ liệu và Giải thuật"},{"q":"Kể tên 3 cấu trúc dữ liệu tuyến tính phổ biến.","a":"Mảng, Danh sách liên kết, Ngăn xếp (Stack), Hàng đợi (Queue)"}]', 25, 8),

(2, 1, 2, 'CH01-B02', 'Phân tích Độ phức tạp Thuật toán',
'Cách đo lường hiệu năng thuật toán độc lập với phần cứng thông qua phép đếm thao tác cơ bản.',
'<h3>1. Vì sao không chỉ đo bằng giây (ms)?</h3>
<p>Thời gian chạy thực tế phụ thuộc vào CPU, RAM, trình biên dịch và ngôn ngữ lập trình. Do đó, khoa học máy tính đánh giá độ phức tạp theo kích thước đầu vào <code>n</code>.</p>
<h3>2. Hai đại lượng chính</h3>
<ul>
<li><strong>Độ phức tạp thời gian (Time Complexity):</strong> Số phép toán cơ bản thực hiện theo hàm của <code>n</code>.</li>
<li><strong>Độ phức tạp không gian (Space Complexity):</strong> Lượng bộ nhớ phụ trợ cần thêm khi thuật toán chạy (không tính hoặc tách riêng bộ nhớ input).</li>
</ul>
<h3>3. Ba trường hợp đánh giá</h3>
<ul>
<li><strong>Best Case:</strong> Đầu vào thuận lợi nhất (ví dụ phần tử cần tìm ở ngay đầu mảng).</li>
<li><strong>Average Case:</strong> Kỳ vọng trung bình trên mọi đầu vào ngẫu nhiên.</li>
<li><strong>Worst Case:</strong> Đầu vào tệ nhất — thường dùng để đảm bảo hệ thống không vượt ngưỡng thời gian.</li>
</ul>',
'<pre>for (int i = 0; i < n; i++) {
    for (int j = 0; j < n; j++) {
        dem++; // Thực hiện n * n lần -> O(n^2)
    }
}</pre>',
'<ul><li><strong>Ưu điểm phân tích tiệm cận:</strong> Đánh giá khách quan trước khi viết code.</li><li><strong>Lưu ý:</strong> Với <code>n</code> rất nhỏ, hằng số ẩn vẫn có thể ảnh hưởng.</li></ul>',
'O(1) < O(log n) < O(n) < O(n log n) < O(n^2) < O(2^n)', 'O(1) đến O(n)',
'#include <iostream>
using namespace std;

int main() {
    int n = 100;
    // Công thức Gauss: O(1) thay vì vòng lặp O(n)
    long long tong = 1LL * n * (n + 1) / 2;
    cout << tong << endl;
    return 0;
}', 'cpp',
'[{"q":"Trường hợp nào thường được ưu tiên khi đảm bảo thời gian tối đa của hệ thống?","a":"Worst Case (Trường hợp xấu nhất)"}]', 25, 10),

(3, 1, 3, 'CH01-B03', 'Ký pháp Big-O, Big-Omega và Big-Theta',
'Hiểu rõ cận trên, cận dưới và cận chặt trong đánh giá độ phức tạp tiệm cận.',
'<h3>1. Big-O (O) — Cận trên tiệm cận</h3>
<p><code>T(n) = O(f(n))</code> nếu tồn tại hằng số <code>c &gt; 0</code> và <code>n₀ ≥ 1</code> sao cho <code>T(n) ≤ c · f(n)</code> với mọi <code>n ≥ n₀</code>. Diễn tả tốc độ tăng <strong>tệ nhất</strong>.</p>
<h3>2. Big-Omega (Ω) — Cận dưới tiệm cận</h3>
<p><code>T(n) = Ω(g(n))</code> nếu <code>T(n) ≥ c · g(n)</code> với mọi <code>n ≥ n₀</code>. Diễn tả chi phí tối thiểu thuật toán phải tốn.</p>
<h3>3. Big-Theta (Θ) — Cận chặt</h3>
<p><code>T(n) = Θ(h(n))</code> khi và chỉ khi <code>T(n) = O(h(n))</code> đồng thời <code>T(n) = Ω(h(n))</code>.</p>',
'<p>Ví dụ: <code>T(n) = 3n² + 5n + 10</code> thì <code>T(n) = Θ(n²)</code>, cũng đúng khi viết <code>T(n) = O(n²)</code> và <code>T(n) = Ω(n²)</code>.</p>',
'<ul><li><strong>Quy tắc bỏ hằng số:</strong> <code>O(5n + 100) = O(n)</code>.</li><li><strong>Quy tắc giữ số hạng lớn nhất:</strong> <code>O(n² + n log n) = O(n²)</code>.</li></ul>',
'O(f(n)), Ω(g(n)), Θ(h(n))', 'O(1)',
'// Vòng lặp chia đôi -> O(log n)
int demChiaDoi(int n) {
    int buoc = 0;
    while (n > 1) {
        n /= 2;
        buoc++;
    }
    return buoc;
}', 'cpp',
'[{"q":"Nếu T(n) = 7n log n + 4n + 20, Big-O chặt nhất là gì?","a":"O(n log n)"}]', 30, 12),

(4, 2, 1, 'CH02-B01', 'Mảng một chiều và Mảng hai chiều',
'Cách lưu trữ liên tiếp trong RAM, truy cập ngẫu nhiên O(1) và thao tác chèn/xóa trên mảng.',
'<h3>1. Mảng một chiều (1D Array)</h3>
<p>Mảng là tập hợp các phần tử cùng kiểu dữ liệu nằm <strong>liên tiếp nhau trong bộ nhớ</strong>. Nhờ vậy, địa chỉ phần tử thứ <code>i</code> được tính trực tiếp: <code>Addr(A[i]) = Base + i * sizeof(T)</code>.</p>
<h3>2. Mảng hai chiều (2D Array / Matrix)</h3>
<p>Biểu diễn bảng dữ liệu gồm hàng và cột (<code>A[hang][cot]</code>), trong bộ nhớ C/C++ được lưu theo thứ tự ưu tiên hàng (Row-major order).</p>',
'<p>Truy cập <code>A[5]</code> mất O(1). Nhưng chèn vào vị trí <code>0</code> của mảng 1000 phần tử phải dịch 1000 phần tử sang phải -> O(n).</p>',
'<ul><li><strong>Ưu điểm:</strong> Truy cập ngẫu nhiên cực nhanh O(1), tận dụng tốt CPU Cache.</li><li><strong>Nhược điểm:</strong> Kích thước cố định (với mảng tĩnh), chèn/xóa ở đầu hoặc giữa tốn O(n).</li></ul>',
'Truy cập O(1), Chèn/Xóa O(n), Tìm kiếm chưa sắp xếp O(n)', 'O(n) hoặc O(R * C)',
'#include <iostream>
using namespace std;

int main() {
    int a[5] = {10, 20, 30, 40, 50};
    int maTran[2][3] = {{1, 2, 3}, {4, 5, 6}};
    cout << "a[2]=" << a[2] << ", maTran[1][2]=" << maTran[1][2] << endl;
    return 0;
}', 'cpp',
'[{"q":"Độ phức tạp truy cập phần tử A[i] bất kỳ trong mảng là bao nhiêu?","a":"O(1)"}]', 25, 10),

(5, 2, 2, 'CH02-B02', 'Danh sách liên kết đơn (Singly Linked List)',
'Tổ chức dữ liệu động bằng Node và con trỏ Next, chèn xóa đầu danh sách O(1).',
'<h3>1. Cấu trúc một Node</h3>
<p>Mỗi Node gồm 2 phần: <code>data</code> (giá trị) và con trỏ <code>next</code> trỏ tới Node kế tiếp. Node cuối cùng trỏ về <code>NULL</code> (hoặc <code>nullptr</code>).</p>
<h3>2. Các thao tác cơ bản</h3>
<ul>
<li><strong>Chèn đầu (Insert Head):</strong> Tạo node mới, cho <code>newNode->next = head</code> rồi cập nhật <code>head = newNode</code> -> <strong>O(1)</strong>.</li>
<li><strong>Xóa đầu (Delete Head):</strong> Lưu <code>temp = head</code>, dời <code>head = head->next</code>, giải phóng <code>temp</code> -> <strong>O(1)</strong>.</li>
<li><strong>Tìm kiếm phần tử:</strong> Duyệt tuần tự từ <code>head</code> -> <strong>O(n)</strong>.</li>
</ul>',
'<pre>[10 | *] -> [25 | *] -> [40 | NULL]</pre>',
'<ul><li><strong>Ưu điểm:</strong> Cấp phát bộ nhớ động linh hoạt, chèn/xóa đầu O(1) không cần dịch chuyển phần tử.</li><li><strong>Nhược điểm:</strong> Không truy cập ngẫu nhiên O(1), tốn thêm bộ nhớ cho con trỏ.</li></ul>',
'Chèn/Xóa đầu O(1), Truy cập/Tìm kiếm O(n)', 'O(n)',
'struct Node {
    int data;
    Node* next;
    Node(int val) : data(val), next(nullptr) {}
};
void pushFront(Node*& head, int val) {
    Node* moi = new Node(val);
    moi->next = head;
    head = moi;
}', 'cpp',
'[{"q":"Chèn một phần tử vào đầu Danh sách liên kết đơn tốn độ phức tạp bao nhiêu?","a":"O(1)"}]', 30, 12),

(6, 2, 3, 'CH02-B03', 'Danh sách liên kết đôi và Danh sách liên kết vòng',
'Duyệt hai chiều với prev/next và cấu trúc khép kín của Circular Linked List.',
'<h3>1. Danh sách liên kết đôi (Doubly Linked List)</h3>
<p>Mỗi Node có 2 con trỏ: <code>prev</code> (trỏ node trước) và <code>next</code> (trỏ node sau). Cho phép duyệt xuôi lẫn duyệt ngược và xóa một node cho trước trong O(1).</p>
<h3>2. Danh sách liên kết vòng (Circular Linked List)</h3>
<p>Con trỏ <code>next</code> của Node cuối cùng không trỏ tới <code>NULL</code> mà quay về <code>head</code>, tạo thành vòng khép kín. Rất hữu ích cho lập lịch CPU Round-Robin hoặc danh sách phát lặp lại.</p>',
'<pre>NULL <- [10] <-> [20] <-> [30] -> NULL  (Doubly)</pre>',
'<ul><li><strong>Ưu điểm:</strong> Duyệt 2 chiều linh hoạt, xóa node khi đã có con trỏ chỉ mất O(1).</li><li><strong>Nhược điểm:</strong> Tốn gấp đôi bộ nhớ con trỏ và thao tác cập nhật liên kết dễ sai sót hơn.</li></ul>',
'Chèn/Xóa khi biết Node O(1), Tìm kiếm O(n)', 'O(n)',
'struct DNode {
    int data;
    DNode *prev, *next;
    DNode(int v) : data(v), prev(nullptr), next(nullptr) {}
};', 'cpp',
'[{"q":"Ứng dụng điển hình của Danh sách liên kết vòng là gì?","a":"Lập lịch CPU Round-Robin, hàng đợi vòng, trình phát nhạc lặp"}]', 30, 10),

(7, 3, 1, 'CH03-B01', 'Ngăn xếp (Stack) và nguyên lý LIFO',
'Cấu trúc dữ liệu Vào sau Ra trước (Last-In First-Out) cùng các thao tác Push, Pop, Peek.',
'<h3>1. Nguyên lý LIFO</h3>
<p>Phần tử được đưa vào sau cùng sẽ là phần tử được lấy ra đầu tiên, giống như chồng đĩa hoặc nút Back trên trình duyệt.</p>
<h3>2. Các thao tác chuẩn</h3>
<ul>
<li><code>push(x)</code>: Đẩy phần tử x lên đỉnh Stack — <strong>O(1)</strong>.</li>
<li><code>pop()</code>: Lấy và xóa phần tử ở đỉnh Stack — <strong>O(1)</strong>.</li>
<li><code>peek() / top()</code>: Xem giá trị ở đỉnh mà không xóa — <strong>O(1)</strong>.</li>
<li><code>isEmpty()</code>: Kiểm tra Stack rỗng — <strong>O(1)</strong>.</li>
</ul>',
'<p>Kiểm tra ngoặc hợp lệ <code>({[]})</code>, đảo ngược chuỗi, đánh giá biểu thức hậu tố (Postfix) và quản lý Call Stack của hàm.</p>',
'<ul><li><strong>Ưu điểm:</strong> Thao tác cực nhanh O(1), cài đặt gọn bằng mảng hoặc danh sách liên kết.</li><li><strong>Nhược điểm:</strong> Chỉ truy cập được phần tử trên đỉnh.</li></ul>',
'Push / Pop / Peek: O(1)', 'O(n)',
'#include <iostream>
#include <stack>
using namespace std;
int main() {
    stack<int> st;
    st.push(10); st.push(20);
    cout << "Top: " << st.top() << endl; // 20
    st.pop();
    cout << "Top sau pop: " << st.top() << endl; // 10
    return 0;
}', 'cpp',
'[{"q":"Stack hoạt động theo nguyên tắc nào?","a":"LIFO (Last-In, First-Out)"}]', 25, 10),

(8, 3, 2, 'CH03-B02', 'Hàng đợi (Queue) và nguyên lý FIFO',
'Cấu trúc dữ liệu Vào trước Ra trước (First-In First-Out) với Enqueue và Dequeue.',
'<h3>1. Nguyên lý FIFO</h3>
<p>Phần tử nào vào trước sẽ được xử lý trước, tương tự hàng xếp hàng tại quầy vé hoặc hàng đợi in ấn.</p>
<h3>2. Các thao tác cơ bản</h3>
<ul>
<li><code>enqueue(x)</code>: Thêm vào cuối hàng đợi (Rear) — <strong>O(1)</strong>.</li>
<li><code>dequeue()</code>: Lấy và xóa phần tử ở đầu hàng đợi (Front) — <strong>O(1)</strong>.</li>
<li><code>front()</code>: Xem phần tử đầu hàng đợi — <strong>O(1)</strong>.</li>
</ul>',
'<p>Duyệt đồ thị theo chiều rộng (BFS), quản lý tiến trình chờ CPU, bộ đệm dữ liệu mạng.</p>',
'<ul><li><strong>Ưu điểm:</strong> Đảm bảo tính công bằng theo thứ tự đến trước phục vụ trước.</li><li><strong>Nhược điểm:</strong> Cài đặt bằng mảng tuyến tính thường gây lãng phí ô nhớ đầu mảng sau nhiều lần dequeue.</li></ul>',
'Enqueue / Dequeue / Front: O(1)', 'O(n)',
'#include <iostream>
#include <queue>
using namespace std;
int main() {
    queue<string> q;
    q.push("Khach 1"); q.push("Khach 2");
    cout << "Phuc vu: " << q.front() << endl;
    q.pop();
    return 0;
}', 'cpp',
'[{"q":"Thuật toán duyệt đồ thị nào sử dụng Hàng đợi (Queue)?","a":"BFS (Breadth-First Search)"}]', 25, 10),

(9, 3, 3, 'CH03-B03', 'Hàng đợi vòng (Circular Queue) và Deque',
'Tối ưu bộ nhớ mảng bằng phép chia lấy dư và mở rộng thao tác hai đầu với Deque.',
'<h3>1. Circular Queue (Hàng đợi vòng)</h3>
<p>Khắc phục nhược điểm lãng phí bộ nhớ của Queue mảng thường bằng cách nối chỉ số cuối vòng về đầu mảng nhờ phép chia lấy dư: <code>rear = (rear + 1) % capacity</code>.</p>
<h3>2. Deque (Double-Ended Queue)</h3>
<p>Cho phép thêm và xóa phần tử ở <strong>cả hai đầu</strong> (Front và Rear) trong O(1). Ứng dụng mạnh mẽ trong bài toán tìm Max/Min trên cửa sổ trượt (Sliding Window).</p>',
'<pre>Trong Circular Queue kích thước 5: nếu rear đang ở 4 và vị trí 0 trống, rear mới = (4 + 1) % 5 = 0.</pre>',
'<ul><li><strong>Ưu điểm:</strong> Tái sử dụng 100% vùng nhớ cấp phát sẵn, tốc độ O(1).</li><li><strong>Nhược điểm:</strong> Cần quản lý cẩn thận điều kiện đầy và rỗng (thường dùng biến <code>size</code> hoặc chừa 1 ô trống).</li></ul>',
'Mọi thao tác thêm/xóa đầu cuối: O(1)', 'O(n)',
'#include <deque>
#include <iostream>
using namespace std;
int main() {
    deque<int> dq;
    dq.push_back(10); dq.push_front(5);
    cout << dq.front() << " " << dq.back() << endl; // 5 10
    return 0;
}', 'cpp',
'[{"q":"Công thức cập nhật chỉ số rear khi enqueue vào Circular Queue dung lượng M là gì?","a":"(rear + 1) % M"}]', 30, 12),

(10, 4, 1, 'CH04-B01', 'Khái niệm Đệ quy và Điều kiện dừng',
'Hiểu bản chất hàm tự gọi lại chính nó, Base Case và ngăn xếp lời gọi hàm (Call Stack).',
'<h3>1. Đệ quy là gì?</h3>
<p><strong>Đệ quy (Recursion)</strong> là kỹ thuật một hàm tự gọi lại chính nó để giải quyết bài toán lớn thông qua các bài toán con có cấu trúc tương tự nhưng kích thước nhỏ hơn.</p>
<h3>2. Hai thành phần bắt buộc</h3>
<ul>
<li><strong>Điều kiện dừng (Base Case):</strong> Trường hợp nhỏ nhất trả về kết quả trực tiếp, giúp hàm dừng lại. Thiếu Base Case sẽ gây lỗi tràn ngăn xếp (<code>Stack Overflow</code>).</li>
<li><strong>Bước đệ quy (Recursive Case):</strong> Gọi lại hàm với tham số tiến dần về điều kiện dừng.</li>
</ul>',
'<p>Tính giai thừa: <code>n! = n * (n - 1)!</code> với <code>0! = 1</code>.</p>',
'<ul><li><strong>Ưu điểm:</strong> Mã nguồn ngắn gọn, tự nhiên cho các cấu trúc cây, đồ thị, chia để trị.</li><li><strong>Nhược điểm:</strong> Tốn bộ nhớ Call Stack, chậm nếu gọi lặp lại bài toán con trùng nhau.</li></ul>',
'O(n) cho giai thừa', 'O(n) bộ nhớ Call Stack',
'long long giaiThua(int n) {
    if (n <= 1) return 1; // Base case
    return 1LL * n * giaiThua(n - 1);
}', 'cpp',
'[{"q":"Điều gì xảy ra nếu hàm đệ quy thiếu điều kiện dừng?","a":"Gọi vô hạn dẫn tới lỗi tràn ngăn xếp (Stack Overflow)"}]', 25, 10),

(11, 4, 2, 'CH04-B02', 'Đệ quy tuyến tính và Đệ quy nhị phân',
'Phân biệt hai dạng đệ quy phổ biến nhất và phân tích cây đệ quy.',
'<h3>1. Đệ quy tuyến tính (Linear Recursion)</h3>
<p>Trong thân hàm chỉ thực hiện <strong>tối đa 1 lời gọi đệ quy</strong> tại mỗi lần gọi (ví dụ: tính giai thừa, tìm ước chung lớn nhất Euclid, tổng mảng).</p>
<h3>2. Đệ quy nhị phân (Binary / Tree Recursion)</h3>
<p>Mỗi lời gọi hàm sinh ra <strong>2 lời gọi đệ quy</strong> tiếp theo (ví dụ: Fibonacci ngây thơ <code>F(n) = F(n-1) + F(n-2)</code>, duyệt cây nhị phân, Tháp Hà Nội).</p>',
'<p>Fibonacci đệ quy nhị phân ngây thơ tốn tới <code>O(2^n)</code> do tính lại nhiều giá trị; kết hợp Ghi nhớ (Memoization) giảm xuống <code>O(n)</code>.</p>',
'<ul><li><strong>Ưu điểm:</strong> Rất trực quan với bài toán chia đôi hoặc cây.</li><li><strong>Nhược điểm:</strong> Đệ quy nhị phân ngây thơ dễ bùng nổ số hàm gọi theo hàm mũ.</li></ul>',
'Tuyến tính: O(n), Nhị phân ngây thơ: O(2^n)', 'O(n) chiều sâu ngăn xếp',
'int fib(int n) {
    if (n <= 1) return n;
    return fib(n - 1) + fib(n - 2);
}', 'cpp',
'[{"q":"Độ phức tạp của hàm Fibonacci đệ quy nhị phân không dùng nhớ là bao nhiêu?","a":"O(2^n)"}]', 25, 10),

(12, 4, 3, 'CH04-B03', 'Ứng dụng Đệ quy và Kỹ thuật Khử đệ quy',
'Giải bài toán Tháp Hà Nội, Quay lui và cách chuyển đệ quy sang vòng lặp + Stack.',
'<h3>1. Các ứng dụng kinh điển</h3>
<ul>
<li><strong>Tháp Hà Nội (Tower of Hanoi):</strong> Di chuyển n đĩa giữa 3 cọc cần tối thiểu <code>2^n - 1</code> bước.</li>
<li><strong>Quay lui (Backtracking):</strong> Sinh hoán vị, tổ hợp, bài toán N-Hậu, giải mê cung.</li>
<li><strong>Chia để trị:</strong> Merge Sort, Quick Sort, Binary Search.</li>
</ul>
<h3>2. Khử đệ quy</h3>
<p>Với đệ quy đuôi (Tail Recursion), có thể chuyển trực tiếp sang vòng lặp <code>while/for</code> để đưa không gian phụ từ <code>O(n)</code> về <code>O(1)</code>. Với đệ quy phức tạp hơn, ta dùng <code>Stack</code> tường minh.</p>',
'<p>Tính giai thừa bằng vòng lặp chỉ tốn <code>O(1)</code> bộ nhớ thay vì <code>O(n)</code> frame trên Call Stack.</p>',
'<ul><li><strong>Ưu điểm khử đệ quy:</strong> Tránh Stack Overflow khi <code>n</code> lên tới hàng trăm nghìn.</li><li><strong>Nhược điểm:</strong> Code có thể dài hơn bản đệ quy.</li></ul>',
'Tháp Hà Nội: O(2^n)', 'Khử đệ quy đuôi: O(1)',
'void thapHaNoi(int n, char A, char B, char C) {
    if (n == 1) {
        cout << A << " -> " << C << "\n";
        return;
    }
    thapHaNoi(n - 1, A, C, B);
    cout << A << " -> " << C << "\n";
    thapHaNoi(n - 1, B, A, C);
}', 'cpp',
'[{"q":"Cần tối thiểu bao nhiêu bước để chuyển 4 đĩa trong bài toán Tháp Hà Nội?","a":"2^4 - 1 = 15 bước"}]', 30, 12),

(13, 5, 1, 'CH05-B01', 'Thuật toán Tìm kiếm: Linear Search & Binary Search',
'So sánh tìm kiếm tuần tự trên mọi mảng và tìm kiếm nhị phân trên mảng đã sắp xếp.',
'<h3>1. Linear Search (Tìm kiếm tuyến tính)</h3>
<p>Duyệt lần lượt từ đầu đến cuối mảng để so sánh từng phần tử với khóa <code>x</code>. Không yêu cầu mảng phải sắp xếp trước.</p>
<h3>2. Binary Search (Tìm kiếm nhị phân)</h3>
<p>Yêu cầu mảng <strong>đã được sắp xếp</strong>. Ở mỗi bước so sánh <code>x</code> với phần tử ở giữa <code>mid = left + (right - left) / 2</code> để loại bỏ một nửa không gian tìm kiếm.</p>',
'<p>Tìm 1 tên trong danh bạ 1 triệu người: Linear Search tối đa 1.000.000 bước; Binary Search tối đa chỉ 20 bước!</p>',
'<ul><li><strong>Linear Search:</strong> Đơn giản, chạy được trên Linked List và mảng lộn xộn nhưng chậm O(n).</li><li><strong>Binary Search:</strong> Cực nhanh O(log n) nhưng đòi hỏi dữ liệu đã sắp xếp và truy cập ngẫu nhiên.</li></ul>',
'Linear: O(n) | Binary: O(log n)', 'O(1) (cài đặt lặp)',
'int binarySearch(const vector<int>& a, int x) {
    int l = 0, r = (int)a.size() - 1;
    while (l <= r) {
        int mid = l + (r - l) / 2;
        if (a[mid] == x) return mid;
        if (a[mid] < x) l = mid + 1;
        else r = mid - 1;
    }
    return -1;
}', 'cpp',
'[{"q":"Điều kiện tiên quyết để áp dụng Binary Search là gì?","a":"Dữ liệu phải được sắp xếp theo thứ tự tăng hoặc giảm"}]', 25, 10),

(14, 5, 2, 'CH05-B02', 'Các thuật toán Sắp xếp cơ bản O(n²)',
'Bubble Sort, Selection Sort và Insertion Sort — cơ chế hoạt động, tính ổn định và khi nào nên dùng.',
'<h3>1. Bubble Sort (Sắp xếp nổi bọt)</h3>
<p>Liên tục so sánh và hoán đổi 2 phần tử kề nhau nếu sai thứ tự để đẩy phần tử lớn nhất về cuối mỗi lượt.</p>
<h3>2. Selection Sort (Sắp xếp chọn)</h3>
<p>Mỗi lượt tìm phần tử nhỏ nhất trong đoạn chưa sắp xếp và đổi chỗ với phần tử đầu đoạn đó. Số lần hoán đổi ít nhất (tối đa n-1 lần).</p>
<h3>3. Insertion Sort (Sắp xếp chèn)</h3>
<p>Lấy từng phần tử chèn vào đúng vị trí trong đoạn đã sắp xếp phía trước (giống xếp bài). Đạt <code>O(n)</code> khi mảng gần như đã sắp xếp!</p>',
'<p>Với mảng nhỏ (n &lt; 20) hoặc gần như đã có thứ tự, Insertion Sort chạy rất nhanh nhờ hằng số nhỏ.</p>',
'<ul><li><strong>Tính ổn định (Stable):</strong> Bubble Sort và Insertion Sort ổn định; Selection Sort bản chuẩn không ổn định.</li><li><strong>Nhược điểm chung:</strong> Đều chậm O(n²) khi n lớn.</li></ul>',
'Trung bình & Tệ nhất: O(n²); Tốt nhất (Insertion/Bubble tối ưu): O(n)', 'O(1) In-place',
'void insertionSort(vector<int>& a) {
    for (int i = 1; i < (int)a.size(); i++) {
        int key = a[i], j = i - 1;
        while (j >= 0 && a[j] > key) {
            a[j + 1] = a[j];
            j--;
        }
        a[j + 1] = key;
    }
}', 'cpp',
'[{"q":"Thuật toán O(n²) nào đạt hiệu năng O(n) khi mảng đã gần như sắp xếp?","a":"Insertion Sort"}]', 30, 12),

(15, 5, 3, 'CH05-B03', 'Sắp xếp hiệu quả: Merge Sort và Quick Sort',
'Chiến lược Chia để trị (Divide and Conquer) đạt hiệu năng O(n log n).',
'<h3>1. Merge Sort (Sắp xếp trộn)</h3>
<p>Chia đôi mảng thành hai nửa, đệ quy sắp xếp từng nửa rồi trộn (merge) hai mảng đã sắp xếp. Luôn đảm bảo <strong>O(n log n)</strong> ở mọi trường hợp và có tính ổn định (Stable).</p>
<h3>2. Quick Sort (Sắp xếp nhanh)</h3>
<p>Chọn một phần tử chốt (Pivot), phân hoạch mảng sao cho phần tử nhỏ hơn pivot sang trái, lớn hơn sang phải, rồi đệ quy 2 bên. Rất nhanh trên thực tế và sắp xếp tại chỗ.</p>',
'<p>C++ <code>std::sort</code> dùng Introsort (kết hợp Quick Sort, Heap Sort và Insertion Sort) để vừa nhanh vừa tránh trường hợp xấu nhất O(n²).</p>',
'<ul><li><strong>Merge Sort:</strong> Ổn định, luôn O(n log n) nhưng tốn O(n) bộ nhớ phụ.</li><li><strong>Quick Sort:</strong> Không tốn mảng phụ O(n), cache-friendly nhưng worst-case O(n²) nếu chọn pivot kém.</li></ul>',
'Merge Sort: O(n log n) | Quick Sort: TB O(n log n), Tệ nhất O(n²)', 'Merge: O(n) | Quick: O(log n)',
'int partition(vector<int>& a, int low, int high) {
    int pivot = a[high], i = low - 1;
    for (int j = low; j < high; j++) {
        if (a[j] <= pivot) swap(a[++i], a[j]);
    }
    swap(a[i + 1], a[high]);
    return i + 1;
}', 'cpp',
'[{"q":"Trong hai thuật toán Merge Sort và Quick Sort, thuật toán nào luôn giữ O(n log n) trong trường hợp xấu nhất?","a":"Merge Sort"}]', 35, 15),

(16, 6, 1, 'CH06-B01', 'Cây tổng quát, Cây nhị phân và Các phép duyệt DFS/BFS',
'Khái niệm gốc, lá, độ sâu, cây nhị phân và 4 phép duyệt cơ bản.',
'<h3>1. Thuật ngữ cơ bản</h3>
<p><strong>Cây</strong> là đồ thị liên thông không chu trình có một nút gốc (Root). Nút không có con gọi là nút lá (Leaf). Chiều cao cây là đường đi dài nhất từ gốc tới lá.</p>
<h3>2. Cây nhị phân (Binary Tree)</h3>
<p>Mỗi nút có tối đa 2 con: con trái (<code>left</code>) và con phải (<code>right</code>).</p>
<h3>3. Bốn phép duyệt cây</h3>
<ul>
<li><strong>Preorder (NLR):</strong> Thăm gốc -> Trái -> Phải.</li>
<li><strong>Inorder (LNR):</strong> Trái -> Thăm gốc -> Phải (cho dãy tăng dần trên BST).</li>
<li><strong>Postorder (LRN):</strong> Trái -> Phải -> Thăm gốc (dùng để xóa cây hoặc tính biểu thức).</li>
<li><strong>Level-order (BFS):</strong> Duyệt từng tầng bằng Queue.</li>
</ul>',
'<pre>      10\n     /  \\\n    5    15\nInorder: 5, 10, 15 | Preorder: 10, 5, 15</pre>',
'<ul><li><strong>Ưu điểm:</strong> Biểu diễn dữ liệu phân cấp (thư mục, DOM HTML, cây cú pháp).</li><li><strong>Nhược điểm:</strong> Cây mất cân bằng suy biến thành danh sách liên kết.</li></ul>',
'Duyệt cây: O(n)', 'O(h) với h là chiều cao cây',
'void inorder(TreeNode* root) {
    if (!root) return;
    inorder(root->left);
    cout << root->val << " ";
    inorder(root->right);
}', 'cpp',
'[{"q":"Phép duyệt nào trên BST luôn cho kết quả theo thứ tự tăng dần?","a":"Inorder (LNR)"}]', 30, 12),

(17, 6, 2, 'CH06-B02', 'Cây tìm kiếm nhị phân (BST) và Cây cân bằng AVL',
'Tính chất tìm kiếm nhanh O(log n) trên BST và phép xoay cân bằng trên cây AVL.',
'<h3>1. Binary Search Tree (BST)</h3>
<p>Tại mọi nút <code>x</code>: mọi giá trị ở cây con trái đều <strong>nhỏ hơn</strong> <code>x.val</code>, và mọi giá trị ở cây con phải đều <strong>lớn hơn</strong> <code>x.val</code>.</p>
<h3>2. Vấn đề lệch cây &amp; Cây AVL</h3>
<p>Nếu chèn dãy <code>1, 2, 3, 4, 5</code> vào BST, cây bị lệch phải với chiều cao <code>n</code> -> tìm kiếm tụt về <code>O(n)</code>. <strong>Cây AVL</strong> khắc phục bằng điều kiện hệ số cân bằng <code>|height(left) - height(right)| ≤ 1</code> thông qua 4 phép xoay: LL, RR, LR, RL.</p>',
'<p>Tìm, thêm, xóa trên cây AVL luôn được bảo chứng ở mức <strong>O(log n)</strong> ngay cả khi dữ liệu đầu vào đã sắp xếp.</p>',
'<ul><li><strong>BST thường:</strong> Cài đặt dễ nhưng có thể suy biến thành O(n).</li><li><strong>AVL Tree:</strong> Luôn cân bằng O(log n) nhưng cài đặt phức tạp hơn do các phép xoay.</li></ul>',
'BST TB: O(log n), Tệ nhất: O(n) | AVL: Luôn O(log n)', 'O(n)',
'TreeNode* insertBST(TreeNode* root, int val) {
    if (!root) return new TreeNode(val);
    if (val < root->val) root->left = insertBST(root->left, val);
    else if (val > root->val) root->right = insertBST(root->right, val);
    return root;
}', 'cpp',
'[{"q":"Hệ số cân bằng hợp lệ của mỗi nút trong cây AVL nằm trong khoảng nào?","a":"-1, 0 hoặc +1"}]', 35, 14),

(18, 6, 3, 'CH06-B03', 'Cấu trúc dữ liệu Heap và Hàng đợi ưu tiên',
'Cây nhị phân hoàn chỉnh thỏa tính chất Max-Heap / Min-Heap và ứng dụng Heap Sort.',
'<h3>1. Heap là gì?</h3>
<p><strong>Heap</strong> là một cây nhị phân hoàn chỉnh (Complete Binary Tree), thường lưu trữ gọn nhẹ trong một mảng 1 chiều: nút cha ở <code>i</code> có con trái <code>2i + 1</code> và con phải <code>2i + 2</code>.</p>
<ul>
<li><strong>Max-Heap:</strong> Giá trị nút cha ≥ giá trị hai nút con (gốc là phần tử lớn nhất).</li>
<li><strong>Min-Heap:</strong> Giá trị nút cha ≤ giá trị hai nút con (gốc là phần tử nhỏ nhất).</li>
</ul>',
'<p>Dùng Min-Heap làm Hàng đợi ưu tiên (Priority Queue) trong thuật toán Dijkstra hoặc bài toán lấy K phần tử lớn nhất.</p>',
'<ul><li><strong>Ưu điểm:</strong> Lấy Max/Min O(1), thêm/xóa gốc O(log n), xây dựng Heap từ mảng chỉ tốn O(n).</li><li><strong>Nhược điểm:</strong> Không hỗ trợ tìm kiếm phần tử bất kỳ nhanh như BST.</li></ul>',
'Peek O(1), Push/Pop O(log n), Build Heap O(n)', 'O(n)',
'#include <queue>
#include <iostream>
using namespace std;
int main() {
    priority_queue<int> maxHeap;
    maxHeap.push(15); maxHeap.push(40); maxHeap.push(8);
    cout << "Max = " << maxHeap.top() << endl; // 40
    return 0;
}', 'cpp',
'[{"q":"Trong mảng 0-indexed biểu diễn Heap, nút ở vị trí i có 2 con nằm ở các vị trí nào?","a":"2i + 1 và 2i + 2"}]', 30, 12),

(19, 7, 1, 'CH07-B01', 'Khái niệm Đồ thị và Các cách biểu diễn',
'Đỉnh, cạnh, đồ thị có hướng/vô hướng, trọng số, Ma trận kề và Danh sách kề.',
'<h3>1. Đồ thị (Graph)</h3>
<p>Đồ thị <code>G = (V, E)</code> gồm tập đỉnh <code>V</code> và tập cạnh <code>E</code> nối các đỉnh. Phân loại: vô hướng / có hướng, có trọng số / không trọng số.</p>
<h3>2. Hai cách biểu diễn chính</h3>
<ul>
<li><strong>Ma trận kề (Adjacency Matrix):</strong> Mảng 2 chiều <code>V x V</code>. Kiểm tra cạnh (u, v) mất O(1) nhưng tốn <strong>O(V²)</strong> bộ nhớ.</li>
<li><strong>Danh sách kề (Adjacency List):</strong> Mỗi đỉnh lưu danh sách các đỉnh kề. Tiết kiệm bộ nhớ <strong>O(V + E)</strong>, phù hợp đồ thị thưa.</li>
</ul>',
'<p>Mạng xã hội (người dùng = đỉnh, kết bạn = cạnh), bản đồ giao thông (ngã tư = đỉnh, đường đi = cạnh có trọng số độ dài).</p>',
'<ul><li><strong>Ma trận kề:</strong> Tốt cho đồ thị dày đặc, kiểm tra kề O(1).</li><li><strong>Danh sách kề:</strong> Chuẩn mực cho đồ thị thực tế lớn (hàng triệu đỉnh).</li></ul>',
'Kiểm tra cạnh: Matrix O(1) vs List O(deg(u))', 'Matrix O(V²) vs List O(V + E)',
'vector<vector<int>> adj(n + 1);
adj[1].push_back(2);
adj[2].push_back(1); // Đồ thị vô hướng', 'cpp',
'[{"q":"Với đồ thị thưa có 100.000 đỉnh và 200.000 cạnh, nên chọn cách biểu diễn nào?","a":"Danh sách kề (Adjacency List)"}]', 25, 10),

(20, 7, 2, 'CH07-B02', 'Thuật toán duyệt Đồ thị: DFS và BFS',
'Tìm kiếm theo chiều sâu bằng Đệ quy/Stack và theo chiều rộng bằng Queue.',
'<h3>1. DFS (Depth-First Search)</h3>
<p>Đi sâu nhất có thể theo một nhánh trước khi quay lui, sử dụng <strong>Đệ quy</strong> hoặc <strong>Stack</strong>. Ứng dụng: kiểm tra liên thông, tìm chu trình, sắp xếp Topo.</p>
<h3>2. BFS (Breadth-First Search)</h3>
<p>Loang theo từng lớp khoảng cách từ đỉnh nguồn bằng <strong>Queue</strong>. Đảm bảo tìm được đường đi ít cạnh nhất trên đồ thị không trọng số.</p>',
'<p>BFS từ đỉnh S luôn ghé thăm mọi đỉnh cách S đúng 1 bước, rồi 2 bước, rồi 3 bước...</p>',
'<ul><li><strong>Ưu điểm chung:</strong> Cùng đạt độ phức tạp tối ưu O(V + E) với danh sách kề.</li><li><strong>Lưu ý:</strong> Bắt buộc có mảng <code>visited[]</code> để tránh lặp vô tận nếu đồ thị có chu trình.</li></ul>',
'O(V + E) với Danh sách kề', 'O(V)',
'void bfs(int start, const vector<vector<int>>& adj, vector<bool>& vis) {
    queue<int> q;
    q.push(start); vis[start] = true;
    while (!q.empty()) {
        int u = q.front(); q.pop();
        for (int v : adj[u]) {
            if (!vis[v]) { vis[v] = true; q.push(v); }
        }
    }
}', 'cpp',
'[{"q":"Thuật toán nào tìm đường đi ngắn nhất trên đồ thị không trọng số?","a":"BFS (Breadth-First Search)"}]', 30, 12),

(21, 7, 3, 'CH07-B03', 'Thuật toán Dijkstra tìm đường đi ngắn nhất',
'Tìm đường đi ngắn nhất từ một đỉnh nguồn tới mọi đỉnh trên đồ thị có trọng số không âm.',
'<h3>1. Tư tưởng Tham lam (Greedy)</h3>
<p>Khởi tạo khoảng cách <code>dist[s] = 0</code>, các đỉnh khác bằng <code>+∞</code>. Ở mỗi bước, chọn đỉnh <code>u</code> chưa chốt có <code>dist[u]</code> nhỏ nhất (dùng Min-Heap / <code>priority_queue</code>) để nới lỏng (relax) các cạnh kề <code>(u, v, w)</code>:</p>
<p><code>if (dist[u] + w &lt; dist[v]) dist[v] = dist[u] + w;</code></p>
<h3>2. Điều kiện áp dụng</h3>
<p><strong>Trọng số các cạnh phải không âm (w ≥ 0)</strong>. Nếu có cạnh âm phải dùng Bellman-Ford.</p>',
'<p>Hệ thống dẫn đường GPS tìm tuyến đường ngắn nhất/nhanh nhất giữa hai địa điểm.</p>',
'<ul><li><strong>Ưu điểm:</strong> Hiệu năng rất tốt O((V + E) log V) khi dùng Min-Heap.</li><li><strong>Nhược điểm:</strong> Không chạy đúng khi đồ thị có trọng số âm.</li></ul>',
'O((V + E) log V) với Priority Queue', 'O(V + E)',
'priority_queue<pair<int,int>, vector<pair<int,int>>, greater<>> pq;
dist[s] = 0; pq.push({0, s});
while (!pq.empty()) {
    auto [d, u] = pq.top(); pq.pop();
    if (d > dist[u]) continue;
    for (auto [v, w] : adj[u]) {
        if (dist[u] + w < dist[v]) {
            dist[v] = dist[u] + w;
            pq.push({dist[v], v});
        }
    }
}', 'cpp',
'[{"q":"Điều kiện bắt buộc về trọng số cạnh để Dijkstra hoạt động chính xác là gì?","a":"Trọng số mọi cạnh phải không âm (≥ 0)"}]', 35, 15),

(22, 8, 1, 'CH08-B01', 'Bảng băm (Hash Table) và Hàm băm (Hash Function)',
'Cơ chế ánh xạ khóa thành chỉ số mảng đạt tìm kiếm O(1) trung bình.',
'<h3>1. Ý tưởng cốt lõi</h3>
<p>Thay vì tìm kiếm tuần tự O(n) hay nhị phân O(log n), <strong>Hash Table</strong> dùng một <strong>Hàm băm</strong> <code>h(key)</code> biến đổi khóa (số, chuỗi...) thành chỉ số mảng (bucket) để truy cập trực tiếp trong <strong>O(1)</strong>.</p>
<h3>2. Tiêu chí hàm băm tốt</h3>
<ul>
<li>Tính toán nhanh chóng, tất định (cùng đầu vào luôn ra cùng chỉ số).</li>
<li>Phân phối khóa đồng đều vào các bucket để hạn chế xung đột.</li>
</ul>',
'<p>Hàm băm chia lấy dư đơn giản: <code>h(k) = k % M</code> với <code>M</code> thường chọn là số nguyên tố.</p>',
'<ul><li><strong>Ưu điểm:</strong> Tìm kiếm, thêm, xóa trung bình O(1).</li><li><strong>Nhược điểm:</strong> Không duy trì thứ tự khóa; trường hợp xấu nhất tụt về O(n) nếu băm dồn vào 1 chỗ.</li></ul>',
'Trung bình O(1), Tệ nhất O(n)', 'O(n)',
'#include <unordered_map>
#include <iostream>
using namespace std;
int main() {
    unordered_map<string, int> diem;
    diem["An"] = 9; diem["Binh"] = 10;
    cout << diem["Binh"] << endl;
    return 0;
}', 'cpp',
'[{"q":"Độ phức tạp tìm kiếm trung bình của Hash Table là bao nhiêu?","a":"O(1)"}]', 25, 10),

(23, 8, 2, 'CH08-B02', 'Xử lý va chạm (Collision Resolution)',
'Kỹ thuật Separate Chaining và Open Addressing (Linear Probing, Quadratic, Double Hashing).',
'<h3>1. Va chạm (Collision) là gì?</h3>
<p>Xảy ra khi hai khóa khác nhau cho cùng một chỉ số băm: <code>h(k₁) == h(k₂)</code>.</p>
<h3>2. Hai nhóm giải pháp chính</h3>
<ul>
<li><strong>Separate Chaining (Nối kết riêng):</strong> Mỗi ô của bảng băm là một danh sách liên kết chứa các phần tử trùng chỉ số.</li>
<li><strong>Open Addressing (Địa chỉ mở):</strong> Mọi phần tử lưu trực tiếp trong mảng; nếu ô bị chiếm thì dò tìm ô trống kế tiếp bằng Linear Probing <code>(h(k) + i) % M</code>, Quadratic Probing hoặc Double Hashing.</li>
</ul>',
'<p>Khi hệ số tải (Load Factor = n / M) vượt ngưỡng (ví dụ 0.75), hệ thống thực hiện <strong>Rehashing</strong>: nhân đôi bảng và băm lại toàn bộ khóa.</p>',
'<ul><li><strong>Chaining:</strong> Không bị giới hạn cứng kích thước, dễ xóa phần tử.</li><li><strong>Open Addressing:</strong> Tối ưu bộ nhớ cache nhưng dễ xảy ra hiện tượng gom cụm (clustering).</li></ul>',
'O(1 + α) với α = n/M là hệ số tải', 'O(n + M)',
'// Minh họa Linear Probing đơn giản
int probe(int key, int i, int M) {
    return (key % M + i) % M;
}', 'cpp',
'[{"q":"Thao tác mở rộng bảng băm và tính lại vị trí các khóa khi hệ số tải quá cao gọi là gì?","a":"Rehashing"}]', 30, 12),

(24, 8, 3, 'CH08-B03', 'Ứng dụng thực tế của Bảng băm & Cấu trúc nâng cao',
'Đếm tần suất, phát hiện trùng lặp, Caching (LRU Cache), Trie và Disjoint Set (DSU).',
'<h3>1. Ứng dụng của Hash Table</h3>
<ul>
<li><strong>Bài toán Two Sum:</strong> Giảm độ phức tạp từ O(n²) xuống <strong>O(n)</strong>.</li>
<li><strong>Cơ sở dữ liệu &amp; Cache:</strong> Hash Index, Redis, Memcached, LRU Cache (Hash Map + Doubly Linked List).</li>
<li><strong>Bảo mật &amp; Kiểm tra toàn vẹn:</strong> Băm mật khẩu (kèm salt), kiểm tra file SHA-256.</li>
</ul>
<h3>2. Giới thiệu thêm CTDL nâng cao</h3>
<p><strong>Trie (Cây tiền tố)</strong> cho tìm kiếm từ điển/gợi ý tự động và <strong>DSU (Disjoint Set Union)</strong> cho bài toán kết nối thành phần đồ thị.</p>',
'<p>Tìm 2 số có tổng bằng Target bằng cách lưu các số đã duyệt vào <code>unordered_map</code> để tra <code>Target - a[i]</code> trong O(1).</p>',
'<ul><li><strong>Sức mạnh:</strong> Kết hợp Hash Table với cấu trúc khác (Linked List, Heap) giải quyết hầu hết bài toán hiệu năng cao trong thực tế.</li></ul>',
'Two Sum: O(n), LRU Cache get/put: O(1)', 'O(n)',
'vector<int> twoSum(vector<int>& nums, int target) {
    unordered_map<int, int> pos;
    for (int i = 0; i < (int)nums.size(); i++) {
        int need = target - nums[i];
        if (pos.count(need)) return {pos[need], i};
        pos[nums[i]] = i;
    }
    return {};
}', 'cpp',
'[{"q":"Cấu trúc dữ liệu nào kết hợp cùng Doubly Linked List để cài đặt LRU Cache đạt O(1)?","a":"Hash Table (Hash Map)"}]', 30, 12);

-- ============================================================================
-- DỮ LIỆU MẪU BÀI TẬP THỰC HÀNH CODING ARENA (10 NHÓM KIẾN THỨC) + TEST CASE
-- ============================================================================

INSERT INTO `bai_tap`
(`id`, `ma_bai_tap`, `nhom_kien_thuc`, `chuong_id`, `ten_bai_tap`, `mo_ta`, `dau_vao`, `dau_ra`, `vi_du_json`, `rang_buoc`, `muc_do`, `code_khung_cpp`, `code_khung_python`, `code_khung_java`, `diem_toi_da`, `xp_thuong`) VALUES
(1, 'ARENA-ARR-01', 'Mảng', 2, 'Tổng các phần tử lớn thứ hai trong mảng',
'Cho một mảng số nguyên gồm n phần tử. Hãy tìm giá trị lớn thứ hai phân biệt trong mảng. Nếu không tồn tại, in ra -1.',
'Dòng 1 chứa số nguyên n (2 <= n <= 10^5). Dòng 2 chứa n số nguyên cách nhau bởi dấu cách.',
'Một số nguyên duy nhất là giá trị lớn thứ hai phân biệt, hoặc -1 nếu mọi phần tử bằng nhau.',
'[{"input":"5\\n10 20 20 5 8","output":"10","explain":"Giá trị lớn nhất là 20, lớn thứ hai là 10."},{"input":"3\\n7 7 7","output":"-1","explain":"Không có giá trị lớn thứ hai phân biệt."}]',
'2 <= n <= 100000; -10^9 <= a[i] <= 10^9', 'de',
'#include <iostream>\n#include <climits>\nusing namespace std;\n\nint main() {\n    int n; cin >> n;\n    // Viet loi giai cua ban o day\n    return 0;\n}',
'import sys\n\ndef solve():\n    data = list(map(int, sys.stdin.read().split()))\n    if not data: return\n    n = data[0]\n    arr = data[1:n+1]\n    # Viet loi giai cua ban o day\n\nif __name__ == "__main__":\n    solve()',
'import java.util.*;\n\npublic class Main {\n    public static void main(String[] args) {\n        Scanner sc = new Scanner(System.in);\n        int n = sc.nextInt();\n        // Viet loi giai cua ban o day\n    }\n}', 100, 60),

(2, 'ARENA-LL-01', 'Linked List', 2, 'Đảo ngược dãy số qua Danh sách liên kết',
'Cho n số nguyên biểu diễn các node của một danh sách liên kết đơn theo thứ tự từ đầu đến cuối. Hãy đảo ngược danh sách và in các giá trị từ đầu đến cuối sau khi đảo.',
'Dòng 1: n (1 <= n <= 10^4). Dòng 2: n số nguyên.',
'n số nguyên theo thứ tự đã đảo ngược, cách nhau bởi 1 dấu cách.',
'[{"input":"4\\n1 2 3 4","output":"4 3 2 1","explain":"Danh sách sau khi đảo ngược toàn bộ con trỏ next."}]',
'1 <= n <= 10000', 'de',
'#include <iostream>\nusing namespace std;\nstruct Node { int val; Node* next; Node(int v): val(v), next(nullptr) {} };\nint main() {\n    int n; cin >> n;\n    // Tao danh sach lien ket va dao nguoc\n    return 0;\n}',
'import sys\ndata = sys.stdin.read().split()\nn = int(data[0])\narr = data[1:n+1]\nprint(" ".join(reversed(arr)))',
'import java.util.*;\npublic class Main {\n    public static void main(String[] args) {\n        Scanner sc = new Scanner(System.in);\n        // Viet loi giai\n    }\n}', 100, 70),

(3, 'ARENA-STK-01', 'Stack', 3, 'Kiểm tra dấu ngoặc hợp lệ',
'Cho một chuỗi s chỉ gồm các ký tự (, ), [, ], {, }. Hãy kiểm tra xem chuỗi ngoặc có đóng mở đúng thứ tự và hợp lệ hay không.',
'Một dòng chứa chuỗi s (độ dài 1 <= |s| <= 10^5).',
'In ra YES nếu hợp lệ, ngược lại in NO.',
'[{"input":"({[]})","output":"YES","explain":"Các cặp ngoặc đóng mở lồng nhau hợp lệ."},{"input":"([)]","output":"NO","explain":"Ngoặc tròn đóng trước ngoặc vuông."}]',
'1 <= |s| <= 100000', 'de',
'#include <iostream>\n#include <stack>\n#include <string>\nusing namespace std;\nint main() {\n    string s; cin >> s;\n    // Dung stack kiem tra\n    return 0;\n}',
's = input().strip()\n# Dung list lam stack',
'import java.util.*;\npublic class Main {\n    public static void main(String[] args) {\n        Scanner sc = new Scanner(System.in);\n        String s = sc.next();\n    }\n}', 100, 65),

(4, 'ARENA-QUE-01', 'Queue', 3, 'Mô phỏng hàng đợi tác vụ cơ bản',
'Cho Q thao tác trên hàng đợi rỗng: "PUSH x" thêm x vào cuối, "POP" xóa phần tử đầu (bỏ qua nếu rỗng), "FRONT" in phần tử đầu (hoặc "EMPTY" nếu rỗng).',
'Dòng 1: Q (1 <= Q <= 1000). Q dòng tiếp theo mỗi dòng là một lệnh.',
'Với mỗi lệnh FRONT, in kết quả trên 1 dòng.',
'[{"input":"5\\nPUSH 10\\nPUSH 20\\nFRONT\\nPOP\\nFRONT","output":"10\\n20","explain":"FIFO nên 10 ra trước rồi tới 20."}]',
'1 <= Q <= 1000', 'de',
'#include <iostream>\n#include <queue>\n#include <string>\nusing namespace std;\nint main() {\n    int q; cin >> q;\n    return 0;\n}',
'from collections import deque\nimport sys\n# Xu ly Q lenh',
'import java.util.*;\npublic class Main {\n    public static void main(String[] args) {\n        Scanner sc = new Scanner(System.in);\n    }\n}', 100, 65),

(5, 'ARENA-SRT-01', 'Sorting', 5, 'Đếm số cặp nghịch thế khi sắp xếp',
'Cho mảng gồm n số nguyên. Hãy sắp xếp mảng tăng dần và in ra mảng sau khi sắp xếp (hoặc xử lý dữ liệu lớn O(n log n)).',
'Dòng 1: n (1 <= n <= 10^5). Dòng 2: n số nguyên.',
'n số nguyên theo thứ tự không giảm, cách nhau bởi dấu cách.',
'[{"input":"5\\n5 1 4 2 8","output":"1 2 4 5 8","explain":"Sắp xếp tăng dần."}]',
'1 <= n <= 100000', 'de',
'#include <iostream>\n#include <vector>\n#include <algorithm>\nusing namespace std;\nint main() {\n    int n; cin >> n;\n    return 0;\n}',
'import sys\ndata = list(map(int, sys.stdin.read().split()))\nn = data[0]\narr = sorted(data[1:n+1])\nprint(*arr)',
'import java.util.*;\npublic class Main {\n    public static void main(String[] args) {\n        Scanner sc = new Scanner(System.in);\n    }\n}', 100, 70),

(6, 'ARENA-SRC-01', 'Searching', 5, 'Tìm vị trí đầu tiên bằng Binary Search',
'Cho mảng tăng dần gồm n phần tử và giá trị x. Hãy tìm chỉ số (0-indexed) xuất hiện đầu tiên của x trong mảng. Nếu không có, in -1.',
'Dòng 1: n và x. Dòng 2: n số nguyên đã sắp xếp không giảm.',
'Chỉ số đầu tiên (0-indexed) hoặc -1.',
'[{"input":"6 4\\n1 2 4 4 4 9","output":"2","explain":"Số 4 xuất hiện đầu tiên tại chỉ số 2."}]',
'1 <= n <= 100000', 'trung_binh',
'#include <iostream>\n#include <vector>\nusing namespace std;\nint main() {\n    int n, x; cin >> n >> x;\n    return 0;\n}',
'import sys\ndata = list(map(int, sys.stdin.read().split()))\n# Binary Search tim vi tri dau tien',
'import java.util.*;\npublic class Main {\n    public static void main(String[] args) {\n        Scanner sc = new Scanner(System.in);\n    }\n}', 100, 80),

(7, 'ARENA-REC-01', 'Recursion', 4, 'Tính số Fibonacci thứ N',
'Cho số nguyên không âm n (0 <= n <= 45). Hãy tính số Fibonacci thứ n biết F(0)=0, F(1)=1, F(n)=F(n-1)+F(n-2).',
'Một số nguyên n.',
'Giá trị F(n).',
'[{"input":"7","output":"13","explain":"Dãy: 0, 1, 1, 2, 3, 5, 8, 13."}]',
'0 <= n <= 45', 'de',
'#include <iostream>\nusing namespace std;\nint main() {\n    int n; cin >> n;\n    return 0;\n}',
'n = int(input())\n# Tinh F(n) toi uu',
'import java.util.*;\npublic class Main {\n    public static void main(String[] args) {\n        Scanner sc = new Scanner(System.in);\n    }\n}', 100, 60),

(8, 'ARENA-TRE-01', 'Tree', 6, 'Chèn BST và duyệt Inorder',
'Cho n số nguyên lần lượt được chèn vào một cây Tìm kiếm nhị phân (BST) rỗng (bỏ qua nếu trùng). Hãy in ra thứ tự duyệt Inorder (LNR) của cây.',
'Dòng 1: n (1 <= n <= 1000). Dòng 2: n số nguyên.',
'Các giá trị theo thứ tự Inorder, cách nhau bởi dấu cách.',
'[{"input":"5\\n50 30 70 20 40","output":"20 30 40 50 70","explain":"Duyệt LNR trên BST cho dãy tăng dần."}]',
'1 <= n <= 1000', 'trung_binh',
'#include <iostream>\nusing namespace std;\nstruct Node { int val; Node *l, *r; Node(int v): val(v), l(nullptr), r(nullptr) {} };\nint main() {\n    int n; cin >> n;\n    return 0;\n}',
'import sys\n# Xay dung BST va duyet Inorder',
'import java.util.*;\npublic class Main {\n    public static void main(String[] args) {\n        Scanner sc = new Scanner(System.in);\n    }\n}', 100, 85),

(9, 'ARENA-GRP-01', 'Graph', 7, 'Đường đi ngắn nhất trên đồ thị không trọng số (BFS)',
'Cho đồ thị vô hướng gồm V đỉnh (1..V) và E cạnh. Hãy tìm số cạnh ít nhất để đi từ đỉnh S đến đỉnh T. Nếu không thể đi tới, in -1.',
'Dòng 1: V E S T. E dòng tiếp theo mỗi dòng gồm u v.',
'Số nguyên duy nhất là số cạnh ngắn nhất hoặc -1.',
'[{"input":"5 5 1 5\\n1 2\\n1 3\\n2 4\\n3 4\\n4 5","output":"3","explain":"1 -> 2 -> 4 -> 5 có độ dài 3 cạnh."}]',
'1 <= V <= 10000; 0 <= E <= 20000', 'kho',
'#include <iostream>\n#include <vector>\n#include <queue>\nusing namespace std;\nint main() {\n    int V, E, S, T; cin >> V >> E >> S >> T;\n    return 0;\n}',
'from collections import deque\nimport sys\n# BFS tim duong ngan nhat',
'import java.util.*;\npublic class Main {\n    public static void main(String[] args) {\n        Scanner sc = new Scanner(System.in);\n    }\n}', 100, 100),

(10, 'ARENA-HSH-01', 'Hash Table', 8, 'Tìm cặp chỉ số có tổng bằng Target (Two Sum)',
'Cho mảng gồm n số nguyên và số nguyên target. Hãy tìm hai chỉ số i < j sao cho a[i] + a[j] == target (đảm bảo có nghiệm duy nhất).',
'Dòng 1: n và target. Dòng 2: n số nguyên.',
'Hai số nguyên i j (0-indexed) cách nhau bởi dấu cách.',
'[{"input":"4 9\\n2 7 11 15","output":"0 1","explain":"a[0] + a[1] = 2 + 7 = 9."}]',
'2 <= n <= 100000', 'trung_binh',
'#include <iostream>\n#include <unordered_map>\nusing namespace std;\nint main() {\n    int n, target; cin >> n >> target;\n    return 0;\n}',
'import sys\n# Su dung dict (Hash Table) de dat O(n)',
'import java.util.*;\npublic class Main {\n    public static void main(String[] args) {\n        Scanner sc = new Scanner(System.in);\n    }\n}', 100, 80);

INSERT INTO `test_case` (`bai_tap_id`, `dau_vao`, `dau_ra_mong_doi`, `la_test_mau`, `thu_tu`) VALUES
(1, '5\n10 20 20 5 8', '10', 1, 1),
(1, '3\n7 7 7', '-1', 1, 2),
(1, '6\n-5 -2 -9 -1 -2 -1', '-2', 0, 3),
(2, '4\n1 2 3 4', '4 3 2 1', 1, 1),
(2, '1\n99', '99', 0, 2),
(2, '5\n10 5 8 2 1', '1 2 8 5 10', 0, 3),
(3, '({[]})', 'YES', 1, 1),
(3, '([)]', 'NO', 1, 2),
(3, '{[()()]}', 'YES', 0, 3),
(4, '5\nPUSH 10\nPUSH 20\nFRONT\nPOP\nFRONT', '10\n20', 1, 1),
(4, '3\nPOP\nFRONT\nPUSH 7', 'EMPTY', 0, 2),
(5, '5\n5 1 4 2 8', '1 2 4 5 8', 1, 1),
(5, '4\n-3 0 -1 5', '-3 -1 0 5', 0, 2),
(6, '6 4\n1 2 4 4 4 9', '2', 1, 1),
(6, '5 7\n1 3 5 9 11', '-1', 0, 2),
(7, '7', '13', 1, 1),
(7, '0', '0', 0, 2),
(7, '10', '55', 0, 3),
(8, '5\n50 30 70 20 40', '20 30 40 50 70', 1, 1),
(8, '4\n10 5 10 15', '5 10 15', 0, 2),
(9, '5 5 1 5\n1 2\n1 3\n2 4\n3 4\n4 5', '3', 1, 1),
(9, '4 2 1 4\n1 2\n3 4', '-1', 0, 2),
(10, '4 9\n2 7 11 15', '0 1', 1, 1),
(10, '3 6\n3 2 4', '1 2', 0, 2);

-- ============================================================================
-- DỮ LIỆU MẪU NGÂN HÀNG CÂU HỎI (CHƯƠNG 1 - CHƯƠNG 4: 40 CÂU)
-- ============================================================================

INSERT INTO `cau_hoi` (`id`, `chuong_id`, `chu_de`, `loai_cau_hoi`, `muc_do`, `noi_dung`, `doan_ma_nguon`, `giai_thich`) VALUES
-- CHƯƠNG 1 (1..10)
(1, 1, 'Khái niệm cơ bản', 'mot_dap_an', 'de', 'Theo Niklaus Wirth, công thức kinh điển mô tả một chương trình máy tính là gì?', NULL, 'Chương trình = Cấu trúc dữ liệu + Giải thuật.'),
(2, 1, 'Tính chất giải thuật', 'dung_sai', 'de', 'Một giải thuật hợp lệ bắt buộc phải dừng lại sau một số hữu hạn bước thực hiện.', NULL, 'Đúng. Tính hữu hạn (Finiteness) là tính chất bắt buộc của mọi giải thuật.'),
(3, 1, 'Phân loại CTDL', 'nhieu_dap_an', 'de', 'Những cấu trúc dữ liệu nào sau đây thuộc nhóm cấu trúc dữ liệu tuyến tính (Linear)?', NULL, 'Mảng, Danh sách liên kết, Stack và Queue là tuyến tính; Cây và Đồ thị là phi tuyến.'),
(4, 1, 'Ký pháp Big-O', 'do_phuc_tap', 'de', 'Độ phức tạp thời gian của đoạn mã sau theo ký pháp Big-O là gì?', 'for (int i = 0; i < n; i++) {\n    for (int j = 0; j < n; j++) sum++;\n}', 'Hai vòng lặp lồng nhau chạy n lần mỗi vòng nên tổng số phép toán là n², tức O(n²).'),
(5, 1, 'Ký pháp Big-O', 'do_phuc_tap', 'trung_binh', 'Nếu T(n) = 5n log n + 100n + 2026 thì ký pháp Big-O chặt nhất của T(n) là:', NULL, 'Bỏ hằng số và giữ số hạng tăng nhanh nhất là n log n -> O(n log n).'),
(6, 1, 'Ký pháp tiệm cận', 'mot_dap_an', 'trung_binh', 'Ký pháp nào biểu diễn CẬN DƯỚI tiệm cận của thời gian chạy thuật toán?', NULL, 'Big-Omega (Ω) biểu diễn cận dưới, Big-O là cận trên và Big-Theta là cận chặt.'),
(7, 1, 'Độ phức tạp', 'doc_hieu_ma', 'trung_binh', 'Độ phức tạp thời gian của hàm sau là bao nhiêu?', 'int dem(int n) {\n    int k = 0;\n    while (n > 1) { n /= 2; k++; }\n    return k;\n}', 'Mỗi bước n giảm một nửa nên vòng lặp chạy khoảng log₂(n) lần -> O(log n).'),
(8, 1, 'Độ phức tạp', 'du_doan_ket_qua', 'de', 'Hàm dưới đây trả về giá trị bao nhiêu khi gọi f(5)?', 'int f(int n) { return n * (n + 1) / 2; }', '5 * 6 / 2 = 15 (Công thức tổng Gauss độ phức tạp O(1)).'),
(9, 1, 'So sánh độ phức tạp', 'mot_dap_an', 'kho', 'Thứ tự tăng trưởng độ phức tạp từ NHANH NHẤT (tốt nhất) đến CHẬM NHẤT khi n rất lớn là:', NULL, 'O(1) < O(log n) < O(n) < O(n log n) < O(n²) < O(2ⁿ).'),
(10, 1, 'Trường hợp đánh giá', 'mot_dap_an', 'trung_binh', 'Trong kỹ thuật phần mềm, người ta thường dùng trường hợp nào để đảm bảo hiệu năng tối thiểu khi dữ liệu xấu nhất?', NULL, 'Worst Case (trường hợp xấu nhất) giúp đảm bảo giới hạn thời gian tối đa của hệ thống.'),

-- CHƯƠNG 2 (11..20)
(11, 2, 'Mảng 1 chiều', 'do_phuc_tap', 'de', 'Độ phức tạp thời gian để truy cập phần tử A[i] bất kỳ trong mảng 1 chiều là:', NULL, 'Nhờ lưu trữ liên tiếp trong RAM, địa chỉ A[i] tính trực tiếp trong O(1).'),
(12, 2, 'Mảng', 'dung_sai', 'de', 'Chèn một phần tử vào đầu mảng tĩnh đã có n phần tử chỉ mất O(1).', NULL, 'Sai. Phải dịch chuyển toàn bộ n phần tử sang phải 1 ô nên mất O(n).'),
(13, 2, 'Danh sách liên kết đơn', 'do_phuc_tap', 'de', 'Độ phức tạp chèn một node mới vào ĐẦU danh sách liên kết đơn là:', NULL, 'Chỉ cần gán newNode->next = head và head = newNode nên tốn O(1).'),
(14, 2, 'Danh sách liên kết', 'nhieu_dap_an', 'trung_binh', 'Những phát biểu nào ĐÚNG về Danh sách liên kết đơn so với Mảng?', NULL, 'Linked List cấp phát động linh hoạt và chèn đầu O(1), nhưng không truy cập ngẫu nhiên O(1) và tốn thêm bộ nhớ con trỏ.'),
(15, 2, 'Danh sách liên kết đôi', 'mot_dap_an', 'trung_binh', 'Mỗi Node trong Danh sách liên kết đôi (Doubly Linked List) tiêu chuẩn chứa những thành phần nào?', NULL, 'Gồm dữ liệu (data), con trỏ prev trỏ node trước và con trỏ next trỏ node sau.'),
(16, 2, 'Danh sách liên kết vòng', 'mot_dap_an', 'de', 'Trong Danh sách liên kết vòng (Circular Linked List), con trỏ next của node cuối cùng trỏ tới đâu?', NULL, 'Trỏ quay về node đầu tiên (head) tạo thành vòng khép kín.'),
(17, 2, 'Đọc hiểu con trỏ', 'doc_hieu_ma', 'trung_binh', 'Đoạn mã C++ sau thực hiện thao tác gì trên danh sách liên kết đơn?', 'if (head != nullptr) {\n    Node* tmp = head;\n    head = head->next;\n    delete tmp;\n}', 'Lưu lại node đầu, dời head sang node kế tiếp và giải phóng node đầu cũ -> Xóa node đầu.'),
(18, 2, 'Mảng 2 chiều', 'du_doan_ket_qua', 'trung_binh', 'Cho mảng 2 chiều int a[2][3] = {{1,2,3},{4,5,6}}. Giá trị của a[1][0] + a[0][2] là:', NULL, 'a[1][0] = 4 và a[0][2] = 3 -> Tổng = 7.'),
(19, 2, 'Tìm kiếm trên Linked List', 'do_phuc_tap', 'de', 'Tìm kiếm một giá trị x trong danh sách liên kết đơn chưa sắp xếp có n phần tử tốn:', NULL, 'Phải duyệt tuần tự từ head qua tối đa n node -> O(n).'),
(20, 2, 'Tối ưu thao tác', 'mot_dap_an', 'kho', 'Để chèn phần tử vào CUỐI danh sách liên kết đơn đạt O(1), ta cần lưu thêm gì?', NULL, 'Lưu thêm con trỏ tail trỏ trực tiếp tới node cuối cùng.'),

-- CHƯƠNG 3 (21..30)
(21, 3, 'Stack', 'mot_dap_an', 'de', 'Ngăn xếp (Stack) hoạt động theo nguyên tắc nào?', NULL, 'LIFO: Last-In, First-Out (Vào sau ra trước).'),
(22, 3, 'Queue', 'mot_dap_an', 'de', 'Hàng đợi (Queue) hoạt động theo nguyên tắc nào?', NULL, 'FIFO: First-In, First-Out (Vào trước ra trước).'),
(23, 3, 'Stack', 'du_doan_ket_qua', 'de', 'Thực hiện lần lượt: push(5), push(10), pop(), push(15), top(). Giá trị trả về là:', NULL, 'push 5 -> [5]; push 10 -> [5,10]; pop -> [5]; push 15 -> [5,15]; top -> 15.'),
(24, 3, 'Ứng dụng Stack', 'nhieu_dap_an', 'trung_binh', 'Những bài toán nào sau đây là ứng dụng kinh điển của Stack?', NULL, 'Kiểm tra ngoặc hợp lệ, đánh giá biểu thức hậu tố, Undo/Redo đều dùng Stack; BFS dùng Queue.'),
(25, 3, 'Circular Queue', 'mot_dap_an', 'trung_binh', 'Trong Hàng đợi vòng dùng mảng kích thước M, công thức cập nhật chỉ số rear khi thêm phần tử là:', NULL, 'Dùng phép chia lấy dư: rear = (rear + 1) % M.'),
(26, 3, 'Deque', 'dung_sai', 'de', 'Deque (Double-ended Queue) chỉ cho phép thêm phần tử ở cuối và xóa ở đầu.', NULL, 'Sai. Deque cho phép thêm và xóa ở CẢ HAI ĐẦU.'),
(27, 3, 'Độ phức tạp', 'do_phuc_tap', 'de', 'Độ phức tạp của các thao tác push, pop trong Stack cài đặt bằng danh sách liên kết là:', NULL, 'Mọi thao tác diễn ra ở đỉnh (head) nên đều đạt O(1).'),
(28, 3, 'Đọc hiểu mã Stack', 'doc_hieu_ma', 'trung_binh', 'Đoạn code dưới đây in ra kết quả gì?', 'stack<char> s;\nfor(char c : string("ABC")) s.push(c);\nwhile(!s.empty()){ cout << s.top(); s.pop(); }', 'Đẩy A, B, C vào Stack rồi lấy ra lần lượt theo LIFO -> in ra CBA.'),
(29, 3, 'Queue', 'du_doan_ket_qua', 'trung_binh', 'Queue ban đầu rỗng. Sau các lệnh: enqueue(1), enqueue(2), dequeue(), enqueue(3), front() trả về:', NULL, 'enqueue 1,2 -> [1,2]; dequeue bỏ 1 -> [2]; enqueue 3 -> [2,3]; front là 2.'),
(30, 3, 'Biểu thức hậu tố', 'mot_dap_an', 'kho', 'Giá trị của biểu thức hậu tố (Postfix) "3 4 + 2 *" là bao nhiêu?', NULL, '(3 + 4) * 2 = 14.'),

-- CHƯƠNG 4 (31..40)
(31, 4, 'Điều kiện dừng', 'mot_dap_an', 'de', 'Nếu một hàm đệ quy thiếu điều kiện dừng (Base Case), hiện tượng gì sẽ xảy ra?', NULL, 'Hàm gọi vô tận làm đầy Call Stack gây lỗi tràn ngăn xếp (Stack Overflow).'),
(32, 4, 'Đệ quy tuyến tính', 'dung_sai', 'de', 'Hàm tính giai thừa n! tự gọi chính nó 1 lần ở mỗi bước là ví dụ của đệ quy tuyến tính.', NULL, 'Đúng. Mỗi lần gọi chỉ phát sinh tối đa 1 lời gọi đệ quy.'),
(33, 4, 'Độ phức tạp Fibonacci', 'do_phuc_tap', 'trung_binh', 'Độ phức tạp thời gian của hàm Fibonacci đệ quy nhị phân F(n) = F(n-1) + F(n-2) không dùng bộ nhớ đệm là:', NULL, 'Cây đệ quy nhị phân phân nhánh 2 chiều cao n -> O(2ⁿ).'),
(34, 4, 'Dự đoán kết quả', 'du_doan_ket_qua', 'de', 'Hàm sau trả về kết quả gì khi gọi sum(4)?', 'int sum(int n) {\n    if (n <= 0) return 0;\n    return n + sum(n - 1);\n}', '4 + 3 + 2 + 1 + 0 = 10.'),
(35, 4, 'Tháp Hà Nội', 'mot_dap_an', 'trung_binh', 'Số bước di chuyển tối thiểu để giải bài toán Tháp Hà Nội với n = 4 đĩa là:', NULL, 'Công thức 2ⁿ - 1 = 2⁴ - 1 = 15 bước.'),
(36, 4, 'Đệ quy nhị phân', 'mot_dap_an', 'de', 'Đệ quy nhị phân có đặc điểm gì?', NULL, 'Mỗi lần gọi hàm có thể tạo ra tối đa 2 lời gọi đệ quy tiếp theo.'),
(37, 4, 'Đọc hiểu mã', 'doc_hieu_ma', 'trung_binh', 'Hàm sau thực hiện thuật toán gì?', 'int f(int a, int b) {\n    if (b == 0) return a;\n    return f(b, a % b);\n}', 'Thuật toán Euclid tìm Ước chung lớn nhất (GCD) của a và b.'),
(38, 4, 'Không gian Call Stack', 'do_phuc_tap', 'trung_binh', 'Độ phức tạp bộ nhớ (Space Complexity) của hàm đệ quy tính giai thừa n! là:', NULL, 'Có n khung hàm (stack frame) nằm đồng thời trên Call Stack -> O(n).'),
(39, 4, 'Khử đệ quy', 'nhieu_dap_an', 'kho', 'Các cách nào sau đây giúp tối ưu hoặc khử hàm đệ quy để tránh Stack Overflow?', NULL, 'Dùng vòng lặp (với đệ quy đuôi), dùng Stack tường minh hoặc Memoization để giảm số lần gọi.'),
(40, 4, 'Dự đoán đầu ra', 'du_doan_ket_qua', 'kho', 'Hàm void p(int n) { if(n==0) return; p(n-1); cout << n; } khi gọi p(3) sẽ in ra:', NULL, 'Đệ quy trước khi in nên khi quay lui sẽ in 1, rồi 2, rồi 3 -> "123".');

INSERT INTO `dap_an` (`cau_hoi_id`, `noi_dung`, `la_dap_an_dung`, `thu_tu`) VALUES
(1, 'Chương trình = Phần cứng + Hệ điều hành', 0, 1),
(1, 'Chương trình = Cấu trúc dữ liệu + Giải thuật', 1, 2),
(1, 'Chương trình = Giao diện + Cơ sở dữ liệu', 0, 3),
(1, 'Chương trình = Biến + Vòng lặp', 0, 4),
(2, 'Đúng', 1, 1), (2, 'Sai', 0, 2),
(3, 'Mảng (Array)', 1, 1), (3, 'Ngăn xếp (Stack)', 1, 2), (3, 'Cây nhị phân (Binary Tree)', 0, 3), (3, 'Hàng đợi (Queue)', 1, 4),
(4, 'O(n)', 0, 1), (4, 'O(log n)', 0, 2), (4, 'O(n²)', 1, 3), (4, 'O(2ⁿ)', 0, 4),
(5, 'O(n)', 0, 1), (5, 'O(n log n)', 1, 2), (5, 'O(n²)', 0, 3), (5, 'O(log n)', 0, 4),
(6, 'Big-O (O)', 0, 1), (6, 'Big-Omega (Ω)', 1, 2), (6, 'Big-Theta (Θ)', 0, 3), (6, 'Little-o (o)', 0, 4),
(7, 'O(1)', 0, 1), (7, 'O(log n)', 1, 2), (7, 'O(n)', 0, 3), (7, 'O(n log n)', 0, 4),
(8, '10', 0, 1), (8, '15', 1, 2), (8, '20', 0, 3), (8, '25', 0, 4),
(9, 'O(1) < O(log n) < O(n) < O(n log n) < O(n²) < O(2ⁿ)', 1, 1),
(9, 'O(1) < O(n) < O(log n) < O(n²) < O(n log n) < O(2ⁿ)', 0, 2),
(9, 'O(log n) < O(1) < O(n) < O(n²) < O(2ⁿ) < O(n log n)', 0, 3),
(9, 'O(2ⁿ) < O(n²) < O(n log n) < O(n) < O(log n) < O(1)', 0, 4),
(10, 'Best Case', 0, 1), (10, 'Average Case', 0, 2), (10, 'Worst Case', 1, 3), (10, 'Random Case', 0, 4),

(11, 'O(1)', 1, 1), (11, 'O(log n)', 0, 2), (11, 'O(n)', 0, 3), (11, 'O(n²)', 0, 4),
(12, 'Đúng', 0, 1), (12, 'Sai', 1, 2),
(13, 'O(1)', 1, 1), (13, 'O(log n)', 0, 2), (13, 'O(n)', 0, 3), (13, 'O(n²)', 0, 4),
(14, 'Chèn vào đầu danh sách đạt O(1)', 1, 1), (14, 'Truy cập phần tử thứ k đạt O(1)', 0, 2), (14, 'Kích thước mở rộng linh hoạt theo bộ nhớ heap', 1, 3), (14, 'Không tốn bộ nhớ lưu con trỏ', 0, 4),
(15, 'Data và 1 con trỏ next', 0, 1), (15, 'Data, con trỏ prev và con trỏ next', 1, 2), (15, 'Chỉ có 2 biến dữ liệu', 0, 3), (15, 'Chỉ số mảng và độ dài', 0, 4),
(16, 'NULL / nullptr', 0, 1), (16, 'Node đầu tiên (head)', 1, 2), (16, 'Chính node cuối đó', 0, 3), (16, 'Node ở giữa danh sách', 0, 4),
(17, 'Chèn một node vào đầu danh sách', 0, 1), (17, 'Xóa node đầu tiên của danh sách', 1, 2), (17, 'Đảo ngược danh sách', 0, 3), (17, 'Đếm số lượng node', 0, 4),
(18, '5', 0, 1), (18, '6', 0, 2), (18, '7', 1, 3), (18, '8', 0, 4),
(19, 'O(1)', 0, 1), (19, 'O(log n)', 0, 2), (19, 'O(n)', 1, 3), (19, 'O(n log n)', 0, 4),
(20, 'Lưu thêm con trỏ tail trỏ tới node cuối', 1, 1), (20, 'Lưu độ dài danh sách', 0, 2), (20, 'Sắp xếp danh sách', 0, 3), (20, 'Không thể đạt O(1)', 0, 4),

(21, 'FIFO (First-In First-Out)', 0, 1), (21, 'LIFO (Last-In First-Out)', 1, 2), (21, 'Ngẫu nhiên', 0, 3), (21, 'Ưu tiên lớn nhất', 0, 4),
(22, 'FIFO (First-In First-Out)', 1, 1), (22, 'LIFO (Last-In First-Out)', 0, 2), (22, 'Đệ quy', 0, 3), (22, 'Chia để trị', 0, 4),
(23, '5', 0, 1), (23, '10', 0, 2), (23, '15', 1, 3), (23, 'Rỗng', 0, 4),
(24, 'Kiểm tra dấu ngoặc hợp lệ', 1, 1), (24, 'Chức năng Undo/Redo trong trình soạn thảo', 1, 2), (24, 'Duyệt đồ thị theo chiều rộng (BFS)', 0, 3), (24, 'Tính giá trị biểu thức hậu tố', 1, 4),
(25, '(rear + 1) % M', 1, 1), (25, '(rear - 1) % M', 0, 2), (25, 'rear * 2 % M', 0, 3), (25, 'rear + M', 0, 4),
(26, 'Đúng', 0, 1), (26, 'Sai', 1, 2),
(27, 'O(1)', 1, 1), (27, 'O(log n)', 0, 2), (27, 'O(n)', 0, 3), (27, 'O(n²)', 0, 4),
(28, 'ABC', 0, 1), (28, 'CBA', 1, 2), (28, 'ACB', 0, 3), (28, 'BAC', 0, 4),
(29, '1', 0, 1), (29, '2', 1, 2), (29, '3', 0, 3), (29, 'EMPTY', 0, 4),
(30, '10', 0, 1), (30, '11', 0, 2), (30, '14', 1, 3), (30, '24', 0, 4),

(31, 'Chương trình tự tối ưu', 0, 1), (31, 'Tràn ngăn xếp (Stack Overflow)', 1, 2), (31, 'Trả về 0 mặc định', 0, 3), (31, 'Chạy nhanh hơn vòng lặp', 0, 4),
(32, 'Đúng', 1, 1), (32, 'Sai', 0, 2),
(33, 'O(n)', 0, 1), (33, 'O(n log n)', 0, 2), (33, 'O(n²)', 0, 3), (33, 'O(2ⁿ)', 1, 4),
(34, '4', 0, 1), (34, '6', 0, 2), (34, '10', 1, 3), (34, '24', 0, 4),
(35, '7', 0, 1), (35, '8', 0, 2), (35, '15', 1, 3), (35, '16', 0, 4),
(36, 'Không có điều kiện dừng', 0, 1), (36, 'Mỗi bước có thể phát sinh 2 lời gọi đệ quy', 1, 2), (36, 'Chỉ chạy với số chẵn', 0, 3), (36, 'Không sử dụng Call Stack', 0, 4),
(37, 'Tìm Bội chung nhỏ nhất', 0, 1), (37, 'Tìm Ước chung lớn nhất (Euclid)', 1, 2), (37, 'Tính lũy thừa a^b', 0, 3), (37, 'Kiểm tra số nguyên tố', 0, 4),
(38, 'O(1)', 0, 1), (38, 'O(log n)', 0, 2), (38, 'O(n)', 1, 3), (38, 'O(n²)', 0, 4),
(39, 'Chuyển đệ quy đuôi sang vòng lặp', 1, 1), (39, 'Sử dụng Stack tường minh kết hợp vòng lặp', 1, 2), (39, 'Xóa điều kiện dừng', 0, 3), (39, 'Áp dụng Memoization (Ghi nhớ kết quả con)', 1, 4),
(40, '321', 0, 1), (40, '123', 1, 2), (40, '12', 0, 3), (40, '3', 0, 4);

-- ============================================================================
-- DỮ LIỆU MẪU NGÂN HÀNG CÂU HỎI (CHƯƠNG 5 - CHƯƠNG 8: 40 CÂU) + ĐỀ THI MẪU
-- ============================================================================

INSERT INTO `cau_hoi` (`id`, `chuong_id`, `chu_de`, `loai_cau_hoi`, `muc_do`, `noi_dung`, `doan_ma_nguon`, `giai_thich`) VALUES
-- CHƯƠNG 5 (41..50)
(41, 5, 'Binary Search', 'mot_dap_an', 'de', 'Điều kiện bắt buộc để áp dụng Tìm kiếm nhị phân (Binary Search) trên một mảng là gì?', NULL, 'Mảng phải được sắp xếp theo thứ tự tăng dần hoặc giảm dần.'),
(42, 5, 'Binary Search', 'do_phuc_tap', 'de', 'Độ phức tạp thời gian trường hợp xấu nhất của Binary Search trên mảng n phần tử là:', NULL, 'Mỗi bước giảm nửa không gian tìm kiếm -> O(log n).'),
(43, 5, 'Linear Search', 'dung_sai', 'de', 'Linear Search chỉ hoạt động được khi mảng đã được sắp xếp.', NULL, 'Sai. Linear Search duyệt tuần tự nên chạy được trên mọi mảng bất kể thứ tự.'),
(44, 5, 'Bubble Sort', 'do_phuc_tap', 'de', 'Độ phức tạp thời gian trung bình của Bubble Sort là:', NULL, 'Hai vòng lặp lồng nhau so sánh kề nhau -> O(n²).'),
(45, 5, 'Insertion Sort', 'mot_dap_an', 'trung_binh', 'Trong các thuật toán O(n²) sau, thuật toán nào đạt hiệu năng O(n) khi mảng đầu vào đã gần như sắp xếp?', NULL, 'Insertion Sort chỉ kiểm tra 1 lần mỗi phần tử nếu không cần dịch ngược -> O(n).'),
(46, 5, 'Selection Sort', 'mot_dap_an', 'trung_binh', 'Điểm đặc trưng của Selection Sort đối với mảng có n phần tử là gì?', NULL, 'Thực hiện tối đa n - 1 phép hoán đổi (ít ghi vào bộ nhớ nhất trong các thuật toán O(n²)).'),
(47, 5, 'Merge Sort', 'do_phuc_tap', 'trung_binh', 'Độ phức tạp thời gian trường hợp XẤU NHẤT và bộ nhớ phụ của Merge Sort lần lượt là:', NULL, 'Merge Sort luôn chia đôi đều -> O(n log n) thời gian và cần mảng trộn O(n) bộ nhớ phụ.'),
(48, 5, 'Quick Sort', 'mot_dap_an', 'kho', 'Khi nào Quick Sort rơi vào trường hợp xấu nhất O(n²)?', NULL, 'Khi luôn chọn phải Pivot là phần tử nhỏ nhất hoặc lớn nhất (ví dụ mảng đã sắp xếp mà chọn pivot đầu/cuối).'),
(49, 5, 'Tính ổn định', 'nhieu_dap_an', 'trung_binh', 'Những thuật toán sắp xếp nào sau đây có tính ỔN ĐỊNH (Stable Sort) ở cài đặt tiêu chuẩn?', NULL, 'Bubble Sort, Insertion Sort và Merge Sort giữ nguyên thứ tự tương đối các phần tử bằng nhau; Quick Sort và Selection Sort bản chuẩn không ổn định.'),
(50, 5, 'Đọc hiểu mã', 'doc_hieu_ma', 'trung_binh', 'Đoạn mã sau cài đặt thuật toán sắp xếp nào?', 'for (int i = 0; i < n - 1; i++) {\n    int minIdx = i;\n    for (int j = i + 1; j < n; j++)\n        if (a[j] < a[minIdx]) minIdx = j;\n    swap(a[i], a[minIdx]);\n}', 'Mỗi bước tìm vị trí phần tử nhỏ nhất minIdx để đưa về đầu đoạn -> Selection Sort.'),

-- CHƯƠNG 6 (51..60)
(51, 6, 'Cây nhị phân', 'mot_dap_an', 'de', 'Trong cây tổng quát, nút không có bất kỳ nút con nào được gọi là gì?', NULL, 'Nút không có con gọi là Nút lá (Leaf Node).'),
(52, 6, 'Duyệt BST', 'mot_dap_an', 'de', 'Phép duyệt cây nào trên Binary Search Tree (BST) luôn cho dãy giá trị theo thứ tự TĂNG DẦN?', NULL, 'Inorder (Trái -> Gốc -> Phải) trên BST luôn cho thứ tự tăng dần.'),
(53, 6, 'Thứ tự duyệt', 'du_doan_ket_qua', 'trung_binh', 'Cho cây nhị phân có gốc 10, con trái 5, con phải 15. Thứ tự duyệt Preorder (NLR) là:', NULL, 'Preorder thăm Gốc (10) -> Trái (5) -> Phải (15) => 10, 5, 15.'),
(54, 6, 'AVL Tree', 'mot_dap_an', 'trung_binh', 'Điều kiện cân bằng tại mọi nút của cây AVL là hiệu chiều cao cây con trái và phải nằm trong tập:', NULL, 'Hệ số cân bằng Balance Factor chỉ được phép là -1, 0 hoặc +1.'),
(55, 6, 'Độ phức tạp AVL', 'do_phuc_tap', 'trung_binh', 'Nhờ tự cân bằng, thao tác tìm kiếm trên cây AVL có n nút luôn đảm bảo độ phức tạp:', NULL, 'Chiều cao cây AVL luôn O(log n) nên tìm/thêm/xóa luôn đạt O(log n).'),
(56, 6, 'Heap', 'mot_dap_an', 'de', 'Trong cấu trúc Max-Heap, phần tử có giá trị lớn nhất luôn nằm ở đâu?', NULL, 'Ở nút gốc (Root / chỉ số 0 của mảng Heap).'),
(57, 6, 'Biểu diễn Heap', 'du_doan_ket_qua', 'trung_binh', 'Lưu Heap trong mảng bắt đầu từ chỉ số 0. Nút tại vị trí i = 2 có hai con nằm ở các vị trí nào?', NULL, 'Con trái = 2i + 1 = 5, con phải = 2i + 2 = 6.'),
(58, 6, 'Duyệt BFS trên cây', 'mot_dap_an', 'de', 'Để duyệt cây theo từng tầng (Level-order Traversal / BFS), ta sử dụng cấu trúc dữ liệu phụ trợ nào?', NULL, 'Sử dụng Hàng đợi (Queue) để đưa các con vào xử lý theo từng tầng.'),
(59, 6, 'Xóa nút trên BST', 'mot_dap_an', 'kho', 'Khi xóa một nút có ĐỦ HAI CON trong BST, ta thường thay thế nó bằng nút nào?', NULL, 'Nút nhỏ nhất của cây con phải (Inorder Successor) hoặc lớn nhất của cây con trái (Inorder Predecessor).'),
(60, 6, 'Tính chất cây', 'dung_sai', 'de', 'Cây tìm kiếm nhị phân (BST) bị chèn một dãy số tăng dần liên tiếp mà không cân bằng lại sẽ có chiều cao là O(n).', NULL, 'Đúng. Cây suy biến thành dạng danh sách liên kết lệch phải với chiều cao n.'),

-- CHƯƠNG 7 (61..70)
(61, 7, 'Biểu diễn đồ thị', 'mot_dap_an', 'de', 'Với đồ thị có V đỉnh, Ma trận kề (Adjacency Matrix) tốn bao nhiêu bộ nhớ?', NULL, 'Mảng 2 chiều kích thước V x V tốn O(V²) bộ nhớ.'),
(62, 7, 'Biểu diễn đồ thị', 'mot_dap_an', 'trung_binh', 'Với đồ thị thưa (số cạnh E rất nhỏ so với V²), cách biểu diễn nào tiết kiệm bộ nhớ nhất?', NULL, 'Danh sách kề (Adjacency List) chỉ tốn O(V + E).'),
(63, 7, 'DFS & BFS', 'do_phuc_tap', 'trung_binh', 'Độ phức tạp thời gian của DFS và BFS khi biểu diễn đồ thị bằng Danh sách kề là:', NULL, 'Mỗi đỉnh thăm 1 lần và mỗi cạnh xét tối đa 2 lần -> O(V + E).'),
(64, 7, 'BFS', 'mot_dap_an', 'de', 'Trên đồ thị KHÔNG trọng số, thuật toán nào luôn tìm được đường đi ít cạnh nhất từ đỉnh nguồn S đến các đỉnh khác?', NULL, 'BFS duyệt theo từng lớp khoảng cách nên đảm bảo ít cạnh nhất.'),
(65, 7, 'DFS', 'mot_dap_an', 'de', 'Thuật toán DFS sử dụng cơ chế/cấu trúc dữ liệu nào?', NULL, 'Đệ quy (Call Stack) hoặc Stack tường minh.'),
(66, 7, 'Dijkstra', 'dung_sai', 'trung_binh', 'Thuật toán Dijkstra vẫn tìm đúng đường đi ngắn nhất ngay cả khi đồ thị có cạnh mang trọng số âm.', NULL, 'Sai. Dijkstra yêu cầu mọi trọng số cạnh phải không âm (>= 0).'),
(67, 7, 'Dijkstra', 'do_phuc_tap', 'kho', 'Độ phức tạp của thuật toán Dijkstra khi cài đặt bằng Danh sách kề và Min-Heap (Priority Queue) là:', NULL, 'Mỗi lần nới lỏng đẩy vào heap mất O(log V) -> O((V + E) log V).'),
(68, 7, 'Ứng dụng DFS/BFS', 'nhieu_dap_an', 'trung_binh', 'Những bài toán nào có thể giải trực tiếp bằng DFS hoặc BFS?', NULL, 'Đếm số thành phần liên thông, kiểm tra hai đỉnh có đường đi tới nhau và phát hiện chu trình.'),
(69, 7, 'Đọc hiểu mã BFS', 'doc_hieu_ma', 'trung_binh', 'Mục đích của mảng bool visited[] trong thuật toán DFS/BFS là gì?', NULL, 'Đánh dấu các đỉnh đã thăm để tránh duyệt lặp vô tận khi đồ thị có chu trình.'),
(70, 7, 'Đồ thị vô hướng', 'du_doan_ket_qua', 'de', 'Một đồ thị vô hướng gồm 4 đỉnh tạo thành một chu trình đơn khép kín (hình vuông) có bao nhiêu cạnh?', NULL, 'Hình vuông có 4 đỉnh và 4 cạnh.'),

-- CHƯƠNG 8 (71..80)
(71, 8, 'Hash Table', 'do_phuc_tap', 'de', 'Độ phức tạp thời gian TRUNG BÌNH của thao tác tìm kiếm, chèn và xóa trong Hash Table là:', NULL, 'Nhờ hàm băm ánh xạ trực tiếp tới bucket -> O(1) trung bình.'),
(72, 8, 'Va chạm băm', 'mot_dap_an', 'de', 'Hiện tượng hai khóa khác nhau có cùng giá trị hàm băm h(k1) = h(k2) được gọi là gì?', NULL, 'Gọi là Va chạm / Đụng độ (Hash Collision).'),
(73, 8, 'Xử lý va chạm', 'nhieu_dap_an', 'trung_binh', 'Những kỹ thuật nào dùng để xử lý va chạm trong Bảng băm?', NULL, 'Separate Chaining (dùng danh sách liên kết ở mỗi bucket) và Open Addressing (Linear/Quadratic Probing, Double Hashing).'),
(74, 8, 'Linear Probing', 'du_doan_ket_qua', 'trung_binh', 'Cho bảng băm kích thước M = 7 dùng hàm băm h(k) = k % 7 và Linear Probing. Chèn lần lượt 7 và 14 thì số 14 sẽ nằm ở chỉ số nào?', NULL, 'h(7) = 0 -> ô 0. h(14) = 0 bị trùng nên dò tới (0 + 1) % 7 = 1.'),
(75, 8, 'Load Factor', 'mot_dap_an', 'trung_binh', 'Khi Hệ số tải (Load Factor = n / M) vượt ngưỡng cho phép, bảng băm cần làm gì để duy trì hiệu năng O(1)?', NULL, 'Thực hiện Rehashing: cấp phát mảng mới lớn hơn (thường gấp đôi) và băm lại các phần tử.'),
(76, 8, 'Trường hợp xấu nhất', 'do_phuc_tap', 'trung_binh', 'Nếu mọi khóa đều bị băm vào CÙNG MỘT bucket (dùng Separate Chaining), độ phức tạp tìm kiếm xấu nhất sẽ là:', NULL, 'Trở thành tìm kiếm tuyến tính trên một danh sách dài n phần tử -> O(n).'),
(77, 8, 'Hàm băm', 'dung_sai', 'de', 'Một hàm băm tốt có thể trả về kết quả ngẫu nhiên khác nhau mỗi lần chạy với cùng một khóa đầu vào.', NULL, 'Sai. Hàm băm bắt buộc phải tất định (cùng khóa đầu vào luôn cho cùng một chỉ số).'),
(78, 8, 'Ứng dụng Hash Table', 'mot_dap_an', 'de', 'Sử dụng Hash Map giúp giải bài toán Two Sum (tìm 2 số có tổng bằng Target) trong độ phức tạp tối ưu là:', NULL, 'Chỉ cần 1 lần duyệt mảng và tra cứu O(1) trong Hash Map -> O(n).'),
(79, 8, 'LRU Cache', 'mot_dap_an', 'kho', 'Để thiết kế bộ nhớ đệm LRU Cache đạt O(1) cho cả get() và put(), ta kết hợp hai cấu trúc nào?', NULL, 'Hash Map (tra cứu key O(1)) + Doubly Linked List (cập nhật thứ tự mới/cũ O(1)).'),
(80, 8, 'Cấu trúc nâng cao', 'mot_dap_an', 'trung_binh', 'Cấu trúc dữ liệu nào đặc biệt hiệu quả để lưu trữ từ điển và gợi ý tự động theo tiền tố (Autocomplete)?', NULL, 'Trie (Cây tiền tố / Prefix Tree).');

INSERT INTO `dap_an` (`cau_hoi_id`, `noi_dung`, `la_dap_an_dung`, `thu_tu`) VALUES
(41, 'Mảng chỉ chứa số dương', 0, 1), (41, 'Mảng đã được sắp xếp theo thứ tự', 1, 2), (41, 'Mảng có số phần tử là lũy thừa của 2', 0, 3), (41, 'Mảng không có phần tử âm', 0, 4),
(42, 'O(1)', 0, 1), (42, 'O(log n)', 1, 2), (42, 'O(n)', 0, 3), (42, 'O(n log n)', 0, 4),
(43, 'Đúng', 0, 1), (43, 'Sai', 1, 2),
(44, 'O(n)', 0, 1), (44, 'O(n log n)', 0, 2), (44, 'O(n²)', 1, 3), (44, 'O(log n)', 0, 4),
(45, 'Selection Sort', 0, 1), (45, 'Insertion Sort', 1, 2), (45, 'Heap Sort', 0, 3), (45, 'Counting Sort', 0, 4),
(46, 'Luôn chia đôi mảng', 0, 1), (46, 'Số lần hoán đổi rất ít, tối đa n - 1 lần', 1, 2), (46, 'Tốn O(n) bộ nhớ phụ', 0, 3), (46, 'Đạt O(n) khi mảng đã sắp xếp', 0, 4),
(47, 'O(n log n) và O(n)', 1, 1), (47, 'O(n²) và O(1)', 0, 2), (47, 'O(n log n) và O(1)', 0, 3), (47, 'O(n) và O(n)', 0, 4),
(48, 'Khi mảng có toàn số chẵn', 0, 1), (48, 'Khi Pivot liên tục là phần tử nhỏ nhất hoặc lớn nhất', 1, 2), (48, 'Khi mảng có kích thước lẻ', 0, 3), (48, 'Quick Sort không bao giờ bị O(n²)', 0, 4),
(49, 'Bubble Sort', 1, 1), (49, 'Insertion Sort', 1, 2), (49, 'Merge Sort', 1, 3), (49, 'Selection Sort chuẩn', 0, 4),
(50, 'Bubble Sort', 0, 1), (50, 'Selection Sort', 1, 2), (50, 'Insertion Sort', 0, 3), (50, 'Quick Sort', 0, 4),

(51, 'Nút gốc (Root)', 0, 1), (51, 'Nút lá (Leaf)', 1, 2), (51, 'Nút cha (Parent)', 0, 3), (51, 'Nút trung gian', 0, 4),
(52, 'Preorder (NLR)', 0, 1), (52, 'Inorder (LNR)', 1, 2), (52, 'Postorder (LRN)', 0, 3), (52, 'Level-order (BFS)', 0, 4),
(53, '5, 10, 15', 0, 1), (53, '10, 5, 15', 1, 2), (53, '5, 15, 10', 0, 3), (53, '15, 10, 5', 0, 4),
(54, '{-1, 0, 1}', 1, 1), (54, '{0, 1, 2}', 0, 2), (54, '{-2, 0, 2}', 0, 3), (54, 'Bất kỳ số nguyên nào', 0, 4),
(55, 'O(1)', 0, 1), (55, 'O(log n)', 1, 2), (55, 'O(n)', 0, 3), (55, 'O(n²)', 0, 4),
(56, 'Ở nút lá ngoài cùng bên phải', 0, 1), (56, 'Ở nút gốc (Root)', 1, 2), (56, 'Ở giữa mảng', 0, 3), (56, 'Ở tầng thứ 2', 0, 4),
(57, '3 và 4', 0, 1), (57, '4 và 5', 0, 2), (57, '5 và 6', 1, 3), (57, '6 và 7', 0, 4),
(58, 'Stack', 0, 1), (58, 'Queue', 1, 2), (58, 'Hash Table', 0, 3), (58, 'Linked List đôi', 0, 4),
(59, 'Luôn thay bằng nút gốc', 0, 1), (59, 'Nút nhỏ nhất cây con phải (hoặc lớn nhất cây con trái)', 1, 2), (59, 'Xóa luôn cả hai cây con', 0, 3), (59, 'Nút lá bất kỳ', 0, 4),
(60, 'Đúng', 1, 1), (60, 'Sai', 0, 2),

(61, 'O(V)', 0, 1), (61, 'O(E)', 0, 2), (61, 'O(V + E)', 0, 3), (61, 'O(V²)', 1, 4),
(62, 'Ma trận kề', 0, 1), (62, 'Danh sách kề', 1, 2), (62, 'Ma trận liên thuộc', 0, 3), (62, 'Bảng băm 2 chiều', 0, 4),
(63, 'O(V + E)', 1, 1), (63, 'O(V²)', 0, 2), (63, 'O(E log V)', 0, 3), (63, 'O(V * E)', 0, 4),
(64, 'DFS', 0, 1), (64, 'BFS', 1, 2), (64, 'Quick Sort', 0, 3), (64, 'Binary Search', 0, 4),
(65, 'Queue (FIFO)', 0, 1), (65, 'Stack / Đệ quy (LIFO)', 1, 2), (65, 'Max-Heap', 0, 3), (65, 'Hash Table', 0, 4),
(66, 'Đúng', 0, 1), (66, 'Sai', 1, 2),
(67, 'O(V + E)', 0, 1), (67, 'O((V + E) log V)', 1, 2), (67, 'O(V³)', 0, 3), (67, 'O(2^V)', 0, 4),
(68, 'Tìm thành phần liên thông', 1, 1), (68, 'Kiểm tra đường đi giữa 2 đỉnh', 1, 2), (68, 'Phát hiện chu trình trên đồ thị', 1, 3), (68, 'Sắp xếp mảng số thực nhanh hơn Quick Sort', 0, 4),
(69, 'Lưu trọng số cạnh', 0, 1), (69, 'Đánh dấu đỉnh đã thăm tránh lặp vô tận', 1, 2), (69, 'Đếm số lượng cạnh', 0, 3), (69, 'Sắp xếp thứ tự đỉnh tăng dần', 0, 4),
(70, '3', 0, 1), (70, '4', 1, 2), (70, '6', 0, 3), (70, '8', 0, 4),

(71, 'O(1)', 1, 1), (71, 'O(log n)', 0, 2), (71, 'O(n)', 0, 3), (71, 'O(n log n)', 0, 4),
(72, 'Tràn bộ nhớ', 0, 1), (72, 'Va chạm băm (Hash Collision)', 1, 2), (72, 'Đệ quy vô tận', 0, 3), (72, 'Mất cân bằng cây', 0, 4),
(73, 'Separate Chaining (Nối kết riêng)', 1, 1), (73, 'Open Addressing (Dò tuyến tính, bậc hai, băm kép)', 1, 2), (73, 'Bubble Probing', 0, 3), (73, 'Binary Tree Rotation', 0, 4),
(74, '0', 0, 1), (74, '1', 1, 2), (74, '2', 0, 3), (74, '6', 0, 4),
(75, 'Xóa toàn bộ dữ liệu', 0, 1), (75, 'Rehashing (Mở rộng bảng và băm lại)', 1, 2), (75, 'Chuyển sang Bubble Sort', 0, 3), (75, 'Không cần làm gì', 0, 4),
(76, 'O(1)', 0, 1), (76, 'O(log n)', 0, 2), (76, 'O(n)', 1, 3), (76, 'O(n²)', 0, 4),
(77, 'Đúng', 0, 1), (77, 'Sai', 1, 2),
(78, 'O(1)', 0, 1), (78, 'O(log n)', 0, 2), (78, 'O(n)', 1, 3), (78, 'O(n²)', 0, 4),
(79, 'Stack + Queue', 0, 1), (79, 'Hash Map + Doubly Linked List', 1, 2), (79, 'Binary Tree + Array', 0, 3), (79, 'Graph + Stack', 0, 4),
(80, 'Trie (Cây tiền tố)', 1, 1), (80, 'Min-Heap', 0, 2), (80, 'Circular Queue', 0, 3), (80, 'Bubble Sort', 0, 4);

-- 8 ĐỀ THI CUỐI CHƯƠNG + 1 ĐỀ THI THỬ TỔNG HỢP
INSERT INTO `de_thi` (`id`, `ma_de`, `ten_de_thi`, `mo_ta`, `chuong_id`, `chu_de`, `muc_do`, `so_cau_hoi`, `thoi_gian_phut`, `loai_de`, `che_do_cong_khai`, `do_ai_tao`, `trang_thai_duyet`, `nguoi_tao_id`) VALUES
(1, 'FINAL-CH01', 'Kiểm tra cuối Chương 1: Tổng quan & Big-O', 'Đạt tối thiểu 8/10 điểm để mở khóa Chương 2.', 1, 'Tổng quan & Big-O', 'hon_hop', 10, 15, 'cuoi_chuong', 1, 0, 'da_duyet', 1),
(2, 'FINAL-CH02', 'Kiểm tra cuối Chương 2: Mảng & Danh sách liên kết', 'Đạt tối thiểu 8/10 điểm để mở khóa Chương 3.', 2, 'Mảng & Linked List', 'hon_hop', 10, 15, 'cuoi_chuong', 1, 0, 'da_duyet', 1),
(3, 'FINAL-CH03', 'Kiểm tra cuối Chương 3: Stack & Queue', 'Đạt tối thiểu 8/10 điểm để mở khóa Chương 4.', 3, 'Stack & Queue', 'hon_hop', 10, 15, 'cuoi_chuong', 1, 0, 'da_duyet', 1),
(4, 'FINAL-CH04', 'Kiểm tra cuối Chương 4: Đệ quy', 'Đạt tối thiểu 8/10 điểm để mở khóa Chương 5.', 4, 'Đệ quy', 'hon_hop', 10, 15, 'cuoi_chuong', 1, 0, 'da_duyet', 1),
(5, 'FINAL-CH05', 'Kiểm tra cuối Chương 5: Tìm kiếm & Sắp xếp', 'Đạt tối thiểu 8/10 điểm để mở khóa Chương 6.', 5, 'Tìm kiếm & Sắp xếp', 'hon_hop', 10, 15, 'cuoi_chuong', 1, 0, 'da_duyet', 1),
(6, 'FINAL-CH06', 'Kiểm tra cuối Chương 6: Cây (Tree & Heap)', 'Đạt tối thiểu 8/10 điểm để mở khóa Chương 7.', 6, 'Cây', 'hon_hop', 10, 15, 'cuoi_chuong', 1, 0, 'da_duyet', 1),
(7, 'FINAL-CH07', 'Kiểm tra cuối Chương 7: Đồ thị & Đường đi ngắn nhất', 'Đạt tối thiểu 8/10 điểm để mở khóa Chương 8.', 7, 'Đồ thị', 'hon_hop', 10, 15, 'cuoi_chuong', 1, 0, 'da_duyet', 1),
(8, 'FINAL-CH08', 'Kiểm tra cuối Chương 8: Bảng băm & Cấu trúc nâng cao', 'Đạt tối thiểu 8/10 điểm để hoàn thành toàn bộ khóa học và nhận Chứng chỉ!', 8, 'Bảng băm', 'hon_hop', 10, 15, 'cuoi_chuong', 1, 0, 'da_duyet', 1),
(9, 'MOCK-ALL-20', 'Đề thi thử Tổng hợp CTDL & GT (20 câu)', 'Mô phỏng bài kiểm tra giữa kỳ/cuối kỳ môn Cấu trúc dữ liệu và Giải thuật.', NULL, 'Tổng hợp 8 chương', 'hon_hop', 20, 25, 'thi_thu', 1, 0, 'da_duyet', 1);

-- Gắn câu hỏi vào 8 đề cuối chương (mỗi đề 10 câu đúng chương)
INSERT INTO `de_thi_cau_hoi` (`de_thi_id`, `cau_hoi_id`, `thu_tu`, `diem_cau`)
SELECT `chuong_id`, `id`, ((`id` - 1) % 10) + 1, 1.00 FROM `cau_hoi` WHERE `id` <= 80;

-- Gắn 20 câu tiêu biểu vào đề thi thử tổng hợp (id=9)
INSERT INTO `de_thi_cau_hoi` (`de_thi_id`, `cau_hoi_id`, `thu_tu`, `diem_cau`) VALUES
(9, 1, 1, 1), (9, 4, 2, 1), (9, 9, 3, 1), (9, 11, 4, 1), (9, 15, 5, 1),
(9, 21, 6, 1), (9, 25, 7, 1), (9, 31, 8, 1), (9, 35, 9, 1), (9, 41, 10, 1),
(9, 45, 11, 1), (9, 48, 12, 1), (9, 52, 13, 1), (9, 55, 14, 1), (9, 61, 15, 1),
(9, 64, 16, 1), (9, 67, 17, 1), (9, 71, 18, 1), (9, 74, 19, 1), (9, 79, 20, 1);

-- ============================================================================
-- DỮ LIỆU MẪU NGHIỆP VỤ (TIẾN ĐỘ, THI CỬ, PHÒNG THI, CODING, AI, XP, CHỨNG CHỈ)
-- ============================================================================

-- Tiến độ học lý thuyết, yêu thích và ghi chú cá nhân
INSERT INTO `tien_do_hoc` (`nguoi_dung_id`, `chuong_id`, `bai_hoc_id`, `da_hoan_thanh`, `yeu_thich`, `ghi_chu_ca_nhan`, `lan_cuoi_truy_cap`, `hoan_thanh_luc`) VALUES
(1, 1, 1, 1, 1, 'Ghi nhớ: Chương trình = Cấu trúc dữ liệu + Giải thuật.', NOW() - INTERVAL 6 DAY, NOW() - INTERVAL 6 DAY),
(1, 1, 2, 1, 0, NULL, NOW() - INTERVAL 6 DAY, NOW() - INTERVAL 6 DAY),
(1, 1, 3, 1, 1, 'So sánh O(1) < O(log n) < O(n) < O(n log n) < O(n^2).', NOW() - INTERVAL 5 DAY, NOW() - INTERVAL 5 DAY),
(1, 2, 4, 1, 0, NULL, NOW() - INTERVAL 5 DAY, NOW() - INTERVAL 5 DAY),
(1, 2, 5, 1, 1, 'Linked List chèn đầu O(1) nhưng truy cập ngẫu nhiên O(n).', NOW() - INTERVAL 4 DAY, NOW() - INTERVAL 4 DAY),
(1, 5, 15, 1, 1, 'Merge Sort ổn định O(n log n); Quick Sort in-place rất nhanh thực tế.', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY),
(1, 7, 21, 1, 1, 'Dijkstra dùng Min-Heap đạt O((V+E) log V), không áp dụng cạnh âm.', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY),
(2, 1, 1, 1, 1, 'Cần phân biệt cấu trúc tuyến tính và phi tuyến tính.', NOW() - INTERVAL 4 DAY, NOW() - INTERVAL 4 DAY),
(2, 1, 2, 1, 0, 'Đếm số phép toán cơ bản trong trường hợp xấu nhất.', NOW() - INTERVAL 4 DAY, NOW() - INTERVAL 4 DAY),
(2, 1, 3, 1, 1, 'Big-O là cận trên, Big-Omega là cận dưới, Big-Theta là cận chặt.', NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 3 DAY),
(2, 2, 4, 1, 0, 'Mảng cấp phát liên tiếp trên RAM nên truy cập A[i] mất O(1).', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY),
(2, 2, 5, 1, 1, 'Lưu ý cập nhật con trỏ head khi chèn hoặc xóa nút đầu tiên.', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY),
(2, 2, 6, 1, 0, 'Doubly Linked List hỗ trợ duyệt 2 chiều nhưng tốn thêm con trỏ prev.', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY),
(2, 3, 7, 0, 1, 'Đang học ứng dụng Stack kiểm tra dấu ngoặc và chuyển biểu thức hậu tố.', NOW(), NULL),
(3, 1, 1, 1, 0, NULL, NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 3 DAY),
(3, 1, 2, 1, 1, 'Ôn kỹ phần tính độ phức tạp vòng lặp lồng nhau.', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY),
(3, 1, 3, 1, 0, NULL, NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY),
(3, 2, 4, 0, 0, 'Đang luyện bài tập mảng 2 chiều.', NOW() - INTERVAL 1 HOUR, NULL),
(4, 1, 1, 1, 1, 'Bài mở đầu dễ hiểu, cần ôn thêm Big-O ở bài sau.', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY);

-- Lịch sử kết quả thi trắc nghiệm (khớp với mo_khoa_chuong)
INSERT INTO `ket_qua_thi` (`nguoi_dung_id`, `de_thi_id`, `chuong_id`, `che_do_thi`, `tong_cau`, `so_cau_dung`, `so_cau_sai`, `diem_so`, `thang_diem_10`, `thoi_gian_lam_giay`, `xp_nhan_duoc`, `da_dat`, `chi_tiet_tra_loi_json`, `bat_dau_luc`, `nop_bai_luc`) VALUES
(1, 1, 1, 'cuoi_chuong', 10, 10, 0, 10.00, 10.00, 320, 100, 1, '{"summary":"Hoàn thành xuất sắc 10/10 câu Chương 1"}', NOW() - INTERVAL 5 DAY, NOW() - INTERVAL 5 DAY + INTERVAL 320 SECOND),
(1, 8, 8, 'cuoi_chuong', 10, 9, 1, 9.00, 9.00, 410, 100, 1, '{"summary":"Vượt qua Chương 8 đạt 9.0/10 và đủ điều kiện nhận chứng chỉ"}', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY + INTERVAL 410 SECOND),
(2, 1, 1, 'cuoi_chuong', 10, 9, 1, 9.00, 9.00, 465, 100, 1, '{"summary":"Đạt 9/10, mở khóa Chương 2"}', NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 3 DAY + INTERVAL 465 SECOND),
(2, 2, 2, 'cuoi_chuong', 10, 9, 1, 8.50, 8.50, 540, 100, 1, '{"summary":"Đạt 8.5/10, mở khóa Chương 3"}', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY + INTERVAL 540 SECOND),
(2, 9, NULL, 'thi_thu', 20, 16, 4, 16.00, 8.00, 980, 60, 1, '{"summary":"Thi thử tổng hợp đạt 16/20 câu"}', NOW() - INTERVAL 6 HOUR, NOW() - INTERVAL 6 HOUR + INTERVAL 980 SECOND),
(3, 1, 1, 'cuoi_chuong', 10, 7, 3, 7.00, 7.00, 510, 20, 0, '{"summary":"Lần 1 đạt 7/10 - chưa đạt ngưỡng mở khóa 8/10"}', NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY + INTERVAL 510 SECOND),
(3, 1, 1, 'cuoi_chuong', 10, 8, 2, 8.00, 8.00, 430, 100, 1, '{"summary":"Lần 2 đạt 8/10 - mở khóa Chương 2"}', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY + INTERVAL 430 SECOND),
(4, 1, 1, 'luyen_tap', 10, 6, 4, 6.00, 6.00, 600, 20, 0, '{"summary":"Luyện tập Chương 1 làm quen dạng câu hỏi Big-O"}', NOW() - INTERVAL 12 HOUR, NOW() - INTERVAL 12 HOUR + INTERVAL 600 SECOND);

-- Phòng thi đấu mẫu: 1 phòng đã kết thúc có xếp hạng + 1 phòng đang chờ (mã AQDEMO)
INSERT INTO `phong_thi` (`id`, `ma_phong`, `ten_phong`, `chu_phong_id`, `de_thi_id`, `chuong_id`, `muc_do`, `so_cau_hoi`, `thoi_gian_phut`, `so_nguoi_toi_da`, `trang_thai`, `bat_dau_luc`, `ket_thuc_luc`) VALUES
(1, 'AQ2026', 'Đấu trường Big-O & Tổng quan CTDL', 2, 1, 1, 'hon_hop', 10, 10, 10, 'ket_thuc', NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY + INTERVAL 10 MINUTE),
(2, 'AQDEMO', 'Phòng ôn thi tổng hợp CTDL&GT (Demo)', 2, 9, NULL, 'hon_hop', 20, 15, 20, 'cho', NULL, NULL);

INSERT INTO `thanh_vien_phong` (`phong_thi_id`, `nguoi_dung_id`, `trang_thai_nguoi_choi`, `diem_so`, `so_cau_dung`, `so_cau_sai`, `thoi_gian_hoan_thanh_giay`, `thu_hang`, `da_nop_bai`, `tham_gia_luc`, `nop_bai_luc`) VALUES
(1, 2, 'da_nop', 9.00, 9, 1, 285, 1, 1, NOW() - INTERVAL 1 DAY - INTERVAL 2 MINUTE, NOW() - INTERVAL 1 DAY + INTERVAL 285 SECOND),
(1, 3, 'da_nop', 8.00, 8, 2, 340, 2, 1, NOW() - INTERVAL 1 DAY - INTERVAL 1 MINUTE, NOW() - INTERVAL 1 DAY + INTERVAL 340 SECOND),
(1, 4, 'da_nop', 7.00, 7, 3, 415, 3, 1, NOW() - INTERVAL 1 DAY - INTERVAL 1 MINUTE, NOW() - INTERVAL 1 DAY + INTERVAL 415 SECOND),
(2, 2, 'san_sang', 0.00, 0, 0, 0, NULL, 0, NOW() - INTERVAL 15 MINUTE, NULL),
(2, 3, 'san_sang', 0.00, 0, 0, 0, NULL, 0, NOW() - INTERVAL 10 MINUTE, NULL);

-- Bài nộp mẫu trên Algo Coding Arena
INSERT INTO `bai_nop` (`nguoi_dung_id`, `bai_tap_id`, `ngon_ngu`, `ma_nguon`, `trang_thai`, `diem_so`, `so_test_dat`, `tong_test`, `thoi_gian_chay_ms`, `chi_tiet_test_json`, `nhan_xet_ai`, `xp_nhan_duoc`) VALUES
(2, 1, 'cpp', '#include <bits/stdc++.h>\nusing namespace std;\nint main(){ int n; cin>>n; vector<long long> a(n); for(int i=0;i<n;i++) cin>>a[i]; long long m1=LLONG_MIN, m2=LLONG_MIN; for(auto x:a){ if(x>m1){m2=m1;m1=x;} else if(x<m1 && x>m2) m2=x; } cout<<(m2==LLONG_MIN?-1:m2); }', 'dat', 100.00, 3, 3, 12, '[{"tc":1,"passed":true},{"tc":2,"passed":true},{"tc":3,"passed":true}]', 'Lời giải duyệt mảng 1 lần đạt độ phức tạp thời gian O(n) và bộ nhớ phụ O(1). Xử lý tốt trường hợp tất cả phần tử bằng nhau (-1).', 60),
(2, 3, 'python', 's = input().strip()\nst = []\nmp = {")":"(","]":"[","}":"{"}\nok = True\nfor ch in s:\n    if ch in "([{": st.append(ch)\n    elif not st or st.pop() != mp.get(ch):\n        ok = False; break\nprint("YES" if ok and not st else "NO")', 'dat', 100.00, 3, 3, 28, '[{"tc":1,"passed":true},{"tc":2,"passed":true},{"tc":3,"passed":true}]', 'Sử dụng Stack chuẩn xác với thời gian O(n) và không gian O(n). Mã nguồn gọn, dễ đọc và bao phủ tốt trường hợp chuỗi dư ngoặc mở.', 60),
(3, 6, 'cpp', '#include <bits/stdc++.h>\nusing namespace std;\nint main(){ int n; long long x; cin>>n>>x; vector<long long> a(n); for(int i=0;i<n;i++) cin>>a[i]; int l=0,r=n-1,ans=-1; while(l<=r){ int m=l+(r-l)/2; if(a[m]==x){ans=m;r=m-1;} else if(a[m]<x) l=m+1; else r=m-1; } cout<<ans; }', 'dat', 100.00, 3, 3, 9, '[{"tc":1,"passed":true},{"tc":2,"passed":true},{"tc":3,"passed":true}]', 'Cài đặt Binary Search tìm vị trí đầu tiên chuẩn xác O(log n), tránh tràn số nguyên nhờ công thức l + (r - l) / 2.', 60);

-- Lịch sử hội thoại mẫu với Trợ lý AI Gemini
INSERT INTO `lich_su_ai` (`nguoi_dung_id`, `phien_chat`, `ngu_canh_trang`, `chuong_id`, `bai_hoc_id`, `vai_tro_tin_nhan`, `noi_dung`, `model_su_dung`) VALUES
(2, 'demo_session_minhanh_01', 'pages/ly_thuyet/bai_hoc.php', 2, 5, 'user', 'Khi nào nên dùng Danh sách liên kết đơn thay vì Mảng?', 'gemini-2.5-flash'),
(2, 'demo_session_minhanh_01', 'pages/ly_thuyet/bai_hoc.php', 2, 5, 'assistant', 'Bạn nên chọn **Danh sách liên kết đơn** khi số lượng phần tử thay đổi liên tục và cần chèn/xóa thường xuyên ở đầu danh sách trong thời gian `O(1)` mà không phải dịch chuyển phần tử. Ngược lại, nếu cần truy cập ngẫu nhiên theo chỉ số `A[i]` trong `O(1)` và tận dụng bộ nhớ đệm (cache locality), **Mảng** sẽ vượt trội hơn.', 'gemini-2.5-flash'),
(2, 'demo_session_minhanh_01', 'pages/ly_thuyet/bai_hoc.php', 1, 3, 'user', 'Giải thích nhanh sự khác nhau giữa Big-O và Big-Theta.', 'gemini-2.5-flash'),
(2, 'demo_session_minhanh_01', 'pages/ly_thuyet/bai_hoc.php', 1, 3, 'assistant', '- **Big-O (`O`)** biểu diễn **cận trên tiệm cận** (trường hợp không tệ hơn mức đó).\n- **Big-Theta (`Θ`)** biểu diễn **cận chặt** (vừa là cận trên vừa là cận dưới, tức tốc độ tăng trưởng chính xác cùng bậc).', 'gemini-2.5-flash');

-- Huy hiệu thành tích đã đạt của các tài khoản mẫu
INSERT INTO `nguoi_dung_thanh_tich` (`nguoi_dung_id`, `thanh_tich_id`, `dat_duoc_luc`) VALUES
(1, 1, NOW() - INTERVAL 6 DAY), (1, 2, NOW() - INTERVAL 4 DAY), (1, 4, NOW() - INTERVAL 5 DAY),
(1, 5, NOW() - INTERVAL 3 DAY), (1, 6, NOW() - INTERVAL 1 DAY), (1, 7, NOW() - INTERVAL 4 DAY),
(1, 8, NOW()), (1, 12, NOW() - INTERVAL 1 DAY),
(2, 1, NOW() - INTERVAL 4 DAY), (2, 2, NOW() - INTERVAL 2 DAY), (2, 4, NOW() - INTERVAL 3 DAY),
(2, 7, NOW() - INTERVAL 2 DAY), (2, 9, NOW() - INTERVAL 1 DAY), (2, 11, NOW() - INTERVAL 1 DAY),
(3, 1, NOW() - INTERVAL 3 DAY), (3, 4, NOW() - INTERVAL 1 DAY), (3, 7, NOW()),
(3, 9, NOW() - INTERVAL 1 DAY), (3, 11, NOW() - INTERVAL 1 DAY),
(4, 1, NOW() - INTERVAL 1 DAY), (4, 11, NOW() - INTERVAL 1 DAY);

-- Tiến độ nhiệm vụ hằng ngày / hằng tuần
INSERT INTO `tien_do_nhiem_vu` (`nguoi_dung_id`, `nhiem_vu_id`, `ky_ap_dung`, `gia_tri_hien_tai`, `da_hoan_thanh`, `da_nhan_thuong`) VALUES
(2, 1, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 1, 1),
(2, 2, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 1, 1),
(2, 3, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 50, 1, 1),
(2, 4, DATE_FORMAT(CURDATE(), '%x-W%v'), 2, 1, 1),
(2, 5, DATE_FORMAT(CURDATE(), '%x-W%v'), 1, 1, 1),
(3, 1, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 1, 1),
(3, 4, DATE_FORMAT(CURDATE(), '%x-W%v'), 1, 0, 0),
(4, 1, DATE_FORMAT(CURDATE(), '%Y-%m-%d'), 1, 1, 1);

-- Lịch sử cộng XP chống trùng lặp
INSERT INTO `lich_su_xp` (`nguoi_dung_id`, `nguon_xp`, `tham_chieu_id`, `ma_chong_trung`, `so_xp`, `mo_ta`) VALUES
(1, 'bai_hoc', 1, 'BAI_HOC_1', 25, 'Hoàn thành bài học CH01-B01'),
(1, 'thanh_tich', 6, 'TT_6', 300, 'Mở khóa huy hiệu: Bậc thầy 8 Chương'),
(2, 'bai_hoc', 1, 'BAI_HOC_1', 25, 'Hoàn thành bài học CH01-B01'),
(2, 'bai_hoc', 2, 'BAI_HOC_2', 25, 'Hoàn thành bài học CH01-B02'),
(2, 'bai_hoc', 3, 'BAI_HOC_3', 25, 'Hoàn thành bài học CH01-B03'),
(2, 'bai_hoc', 4, 'BAI_HOC_4', 25, 'Hoàn thành bài học CH02-B01'),
(2, 'bai_hoc', 5, 'BAI_HOC_5', 25, 'Hoàn thành bài học CH02-B02'),
(2, 'bai_hoc', 6, 'BAI_HOC_6', 25, 'Hoàn thành bài học CH02-B03'),
(2, 'quiz_chuong', 1, 'PASS_CHUONG_1', 100, 'Vượt qua kiểm tra cuối Chương 1 (9.0/10)'),
(2, 'quiz_chuong', 2, 'PASS_CHUONG_2', 100, 'Vượt qua kiểm tra cuối Chương 2 (8.5/10)'),
(2, 'coding', 1, 'CODING_PASS_1', 60, 'Giải thành công ARENA-ARR-01 trên Coding Arena'),
(2, 'coding', 3, 'CODING_PASS_3', 60, 'Giải thành công ARENA-STK-01 trên Coding Arena'),
(2, 'phong_thi', 1, 'ROOM_1', 60, 'Hạng 1 phòng thi đấu AQ2026'),
(3, 'bai_hoc', 1, 'BAI_HOC_1', 25, 'Hoàn thành bài học CH01-B01'),
(3, 'quiz_chuong', 1, 'PASS_CHUONG_1', 100, 'Vượt qua kiểm tra cuối Chương 1 (8.0/10)'),
(3, 'coding', 6, 'CODING_PASS_6', 60, 'Giải thành công ARENA-SRC-01 trên Coding Arena'),
(4, 'bai_hoc', 1, 'BAI_HOC_1', 25, 'Hoàn thành bài học CH01-B01');

-- Chứng chỉ mẫu hợp lệ (dùng để kiểm thử trang xác minh xac_minh.php?ma=AQ-CERT-2026-DEMO01)
INSERT INTO `chung_chi` (`nguoi_dung_id`, `ma_chung_chi`, `ho_ten_tren_chung_chi`, `ten_khoa_hoc`, `ngay_cap`, `trang_thai`, `chu_ky_so`) VALUES
(1, 'AQ-CERT-2026-DEMO01', 'Quản Trị Viên AlgoQuest', 'Cấu trúc dữ liệu và Giải thuật toàn diện (8 Chương)', CURDATE(), 'hop_le', SHA2(CONCAT('1|AQ-CERT-2026-DEMO01|', CURDATE(), '|Quản Trị Viên AlgoQuest'), 256));

-- Nhật ký hoạt động & bảo mật mẫu cho Dashboard Admin
INSERT INTO `nhat_ky_hoat_dong` (`nguoi_dung_id`, `hanh_dong`, `doi_tuong`, `doi_tuong_id`, `mo_ta`, `dia_chi_ip`, `user_agent`, `muc_do_log`) VALUES
(1, 'khoi_tao_he_thong', 'cau_hinh_he_thong', NULL, 'Khởi tạo dữ liệu mẫu 8 chương, 24 bài học, 80 câu hỏi và 10 bài tập Coding', '127.0.0.1', 'AlgoQuest Seed Script', 'info'),
(2, 'vuot_qua_chuong', 'chuong_hoc', 2, 'Đạt 8.5/10 bài kiểm tra cuối Chương 2 và mở khóa Chương 3', '127.0.0.1', 'Mozilla/5.0', 'info'),
(2, 'nop_bai_coding', 'bai_tap', 1, 'Vượt qua 3/3 test case bài ARENA-ARR-01 (C++)', '127.0.0.1', 'Mozilla/5.0', 'info'),
(3, 'vuot_qua_chuong', 'chuong_hoc', 1, 'Đạt 8.0/10 bài kiểm tra cuối Chương 1 và mở khóa Chương 2', '127.0.0.1', 'Mozilla/5.0', 'info'),
(1, 'cap_chung_chi', 'chung_chi', 1, 'Cấp chứng chỉ hoàn thành 8/8 chương mã AQ-CERT-2026-DEMO01', '127.0.0.1', 'Mozilla/5.0', 'info'),
(NULL, 'dang_nhap_sai_nhieu_lan', 'nguoi_dung', NULL, 'Cảnh báo thử sai mật khẩu liên tiếp từ IP cục bộ (mẫu giám sát bảo mật)', '127.0.0.1', 'Mozilla/5.0', 'security');

SET FOREIGN_KEY_CHECKS = 1;
