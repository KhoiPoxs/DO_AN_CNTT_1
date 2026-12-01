<?php
/**
 * Các hàm hỗ trợ lưu và khôi phục bài làm trắc nghiệm đang dở trên máy chủ (đồng bộ đa thiết bị).
 */

/** Đảm bảo bảng bai_lam_nhap tồn tại trong CSDL (tự tạo nếu DB được import từ bản cũ). */
function aq_ensure_quiz_draft_table(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    try {
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS `bai_lam_nhap` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `nguoi_dung_id` INT UNSIGNED NOT NULL,
              `khoa_bai_lam` VARCHAR(120) NOT NULL,
              `de_thi_id` INT UNSIGNED DEFAULT NULL,
              `chuong_id` INT UNSIGNED DEFAULT NULL,
              `che_do_thi` VARCHAR(30) NOT NULL DEFAULT "luyen_tap",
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ');
    } catch (Throwable $e) {
        error_log('[Quiz Draft Schema] ' . $e->getMessage());
    }
}

/** Tạo khóa định danh ổn định cho bài thi theo đề cố định hoặc bộ lọc tùy chỉnh để khôi phục đúng bài trên mọi thiết bị. */
function aq_tao_khoa_bai_lam(int $deThiId, string $cheDo, ?int $chuongId, string $chuDe, string $mucDo, int $soCau, int $timeMinutes): string
{
    if ($deThiId > 0) {
        return 'DE_' . $deThiId;
    }
    return 'CUSTOM_' . md5(json_encode([$cheDo, $chuongId, $chuDe, $mucDo, $soCau, $timeMinutes]));
}

/** Chuẩn hóa mảng lựa chọn đáp án từ client thành dạng [cau_hoi_id => [dap_an_id, ...]] chỉ giữ câu hợp lệ. */
function aq_chuan_hoa_lua_chon(array $rawAnswers, array $validQuestionIds): array
{
    $validSet = array_flip(array_map('intval', $validQuestionIds));
    $clean = [];
    foreach ($rawAnswers as $qidRaw => $vals) {
        $qid = (int) $qidRaw;
        if (!isset($validSet[$qid])) {
            continue;
        }
        $arr = is_array($vals) ? array_map('intval', $vals) : [(int) $vals];
        $arr = array_values(array_unique(array_filter($arr, static fn($v) => $v > 0)));
        if ($arr !== []) {
            $clean[$qid] = $arr;
        }
    }
    return $clean;
}

/** Lưu hoặc cập nhật bản nháp bài làm trắc nghiệm của người dùng lên cơ sở dữ liệu. */
function aq_luu_nhap_bai_lam(
    PDO $pdo,
    int $userId,
    string $draftKey,
    ?int $deThiId,
    ?int $chuongId,
    string $cheDo,
    string $title,
    array $questionIds,
    array $selectedAnswers,
    int $timeMinutes,
    int $startedAt,
    ?int $deadline
): void {
    aq_ensure_quiz_draft_table($pdo);
    $qJson = json_encode(array_values(array_map('intval', $questionIds)));
    $aJson = json_encode($selectedAnswers, JSON_UNESCAPED_UNICODE);
    $startStr = date('Y-m-d H:i:s', $startedAt);
    $deadStr = $deadline ? date('Y-m-d H:i:s', $deadline) : null;

    $stmt = $pdo->prepare('
        INSERT INTO bai_lam_nhap (nguoi_dung_id, khoa_bai_lam, de_thi_id, chuong_id, che_do_thi, tieu_de, question_ids_json, dap_an_chon_json, thoi_gian_phut, bat_dau_luc, het_han_luc)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            de_thi_id = VALUES(de_thi_id),
            chuong_id = VALUES(chuong_id),
            che_do_thi = VALUES(che_do_thi),
            tieu_de = VALUES(tieu_de),
            question_ids_json = VALUES(question_ids_json),
            dap_an_chon_json = VALUES(dap_an_chon_json),
            thoi_gian_phut = VALUES(thoi_gian_phut),
            bat_dau_luc = VALUES(bat_dau_luc),
            het_han_luc = VALUES(het_han_luc),
            updated_at = NOW()
    ');
    $stmt->execute([
        $userId,
        $draftKey,
        $deThiId ?: null,
        $chuongId ?: null,
        $cheDo,
        mb_strimwidth($title, 0, 215, '...'),
        $qJson,
        $aJson,
        $timeMinutes,
        $startStr,
        $deadStr,
    ]);
}

/** Xóa bản nháp bài làm khỏi CSDL sau khi nộp bài hoặc hủy làm bài. */
function aq_xoa_nhap_bai_lam(PDO $pdo, int $userId, string $draftKey): void
{
    aq_ensure_quiz_draft_table($pdo);
    $pdo->prepare('DELETE FROM bai_lam_nhap WHERE nguoi_dung_id = ? AND khoa_bai_lam = ?')
        ->execute([$userId, $draftKey]);
}
