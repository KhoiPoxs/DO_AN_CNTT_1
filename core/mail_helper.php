<?php
/**
 * Trình gửi email qua giao thức SMTP thuần PHP (không cần Composer bên ngoài).
 * Hỗ trợ STARTTLS (587) và SSL/TLS (465).
 */

require_once __DIR__ . '/../config/mail.php';

/** Gửi email HTML qua kết nối socket SMTP (hỗ trợ STARTTLS và SSL/TLS) bằng tài khoản đã cấu hình. */
function gui_email_smtp(string $toEmail, string $toName, string $subject, string $htmlBody): array
{
    if (SMTP_HOST === '' || SMTP_USERNAME === '' || SMTP_PASSWORD === '') {
        return [
            'ok' => false,
            'configured' => false,
            'message' => 'SMTP chưa được cấu hình trong config/env.local.php (hoặc config/mail.php).',
        ];
    }

    $fromEmail = SMTP_FROM_EMAIL !== '' ? SMTP_FROM_EMAIL : SMTP_USERNAME;
    $fromName = SMTP_FROM_NAME !== '' ? SMTP_FROM_NAME : APP_NAME;

    $host = SMTP_HOST;
    if (SMTP_ENCRYPTION === 'ssl' && !str_starts_with($host, 'ssl://')) {
        $host = 'ssl://' . $host;
    }

    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_client($host . ':' . SMTP_PORT, $errno, $errstr, 12);
    if (!$socket) {
        return ['ok' => false, 'configured' => true, 'message' => "Không kết nối được SMTP ($errno): $errstr"];
    }

    stream_set_timeout($socket, 12);

    /** Đọc phản hồi đa dòng từ máy chủ SMTP qua socket. */
    $read = static function () use ($socket): string {
        $data = '';
        while ($line = fgets($socket, 515)) {
            $data .= $line;
            if (strlen($line) >= 4 && $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };

    /** Gửi một lệnh SMTP và kiểm tra mã trạng thái trả về có nằm trong danh sách kỳ vọng không. */
    $cmd = static function (string $command, array $expectedCodes) use ($socket, $read): array {
        fwrite($socket, $command . "\r\n");
        $resp = $read();
        $code = (int) substr($resp, 0, 3);
        return [in_array($code, $expectedCodes, true), $resp];
    };

    $greet = $read();
    if ((int) substr($greet, 0, 3) !== 220) {
        fclose($socket);
        return ['ok' => false, 'configured' => true, 'message' => 'SMTP banner lỗi: ' . trim($greet)];
    }

    [$ok, $r] = $cmd('EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost'), [250]);
    if (!$ok) {
        fclose($socket);
        return ['ok' => false, 'configured' => true, 'message' => 'EHLO thất bại: ' . trim($r)];
    }

    if (SMTP_ENCRYPTION === 'tls') {
        [$ok, $r] = $cmd('STARTTLS', [220]);
        if (!$ok || !@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($socket);
            return ['ok' => false, 'configured' => true, 'message' => 'Không bật được STARTTLS: ' . trim($r)];
        }
        [$ok, $r] = $cmd('EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost'), [250]);
        if (!$ok) {
            fclose($socket);
            return ['ok' => false, 'configured' => true, 'message' => 'EHLO sau TLS lỗi: ' . trim($r)];
        }
    }

    [$ok, $r] = $cmd('AUTH LOGIN', [334]);
    if (!$ok) {
        fclose($socket);
        return ['ok' => false, 'configured' => true, 'message' => 'AUTH LOGIN lỗi: ' . trim($r)];
    }
    [$ok, $r] = $cmd(base64_encode(SMTP_USERNAME), [334]);
    if (!$ok) {
        fclose($socket);
        return ['ok' => false, 'configured' => true, 'message' => 'SMTP Username bị từ chối: ' . trim($r)];
    }
    [$ok, $r] = $cmd(base64_encode(SMTP_PASSWORD), [235]);
    if (!$ok) {
        fclose($socket);
        return ['ok' => false, 'configured' => true, 'message' => 'SMTP Password bị từ chối: ' . trim($r)];
    }

    [$ok, $r] = $cmd("MAIL FROM:<$fromEmail>", [250]);
    if (!$ok) {
        fclose($socket);
        return ['ok' => false, 'configured' => true, 'message' => 'MAIL FROM lỗi: ' . trim($r)];
    }
    [$ok, $r] = $cmd("RCPT TO:<$toEmail>", [250, 251]);
    if (!$ok) {
        fclose($socket);
        return ['ok' => false, 'configured' => true, 'message' => 'RCPT TO lỗi: ' . trim($r)];
    }
    [$ok, $r] = $cmd('DATA', [354]);
    if (!$ok) {
        fclose($socket);
        return ['ok' => false, 'configured' => true, 'message' => 'DATA lỗi: ' . trim($r)];
    }

    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
    $encodedToName = '=?UTF-8?B?' . base64_encode($toName) . '?=';

    $headers = [
        "From: $encodedFromName <$fromEmail>",
        "To: $encodedToName <$toEmail>",
        "Subject: $encodedSubject",
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];

    $message = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody)) . "\r\n.";
    [$ok, $r] = $cmd($message, [250]);
    $cmd('QUIT', [221]);
    fclose($socket);

    if (!$ok) {
        return ['ok' => false, 'configured' => true, 'message' => 'Gửi nội dung mail thất bại: ' . trim($r)];
    }

    return ['ok' => true, 'configured' => true, 'message' => 'Đã gửi email thành công.'];
}
