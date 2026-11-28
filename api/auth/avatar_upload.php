<?php
require_once __DIR__ . '/../../core/permission.php';

$user = require_login(true);
$body = json_decode(file_get_contents('php://input'), true) ?: $_POST;
require_csrf(true);

$pdo = get_db();
$uid = (int) $user['id'];
$mode = $body['mode'] ?? '';

if ($mode === 'preset') {
    $defaults = require APP_ROOT . '/assets/images/avatars/default_avatars.php';
    $allowed = array_column($defaults, 'path');
    $path = (string) ($body['avatar_path'] ?? '');
    if (!in_array($path, $allowed, true)) {
        json_response(['ok' => false, 'message' => 'Avatar mặc định không hợp lệ.'], 400);
    }
    $pdo->prepare('UPDATE nguoi_dung SET anh_dai_dien = ? WHERE id = ?')->execute([$path, $uid]);
    json_response(['ok' => true, 'message' => 'Đã cập nhật Avatar mặc định!']);
}

if ($mode === 'upload_cropped') {
    $b64 = (string) ($body['image_base64'] ?? '');
    if (!preg_match('/^data:image\/png;base64,([A-Za-z0-9+\/=]+)$/', $b64, $m)) {
        json_response(['ok' => false, 'message' => 'Định dạng ảnh cắt 1:1 không hợp lệ.'], 400);
    }
    $bin = base64_decode($m[1], true);
    if ($bin === false || strlen($bin) > 2 * 1024 * 1024) {
        json_response(['ok' => false, 'message' => 'Ảnh quá lớn (tối đa 2MB).'], 400);
    }
    $fileName = 'av_' . $uid . '_' . time() . '.png';
    $relPath = 'uploads/avatars/' . $fileName;
    $absPath = APP_ROOT . '/' . $relPath;
    file_put_contents($absPath, $bin);

    $pdo->prepare('UPDATE nguoi_dung SET anh_dai_dien = ? WHERE id = ?')->execute([$relPath, $uid]);
    json_response(['ok' => true, 'path' => $relPath, 'message' => 'Đã cắt 1:1 hình tròn và lưu Avatar mới!']);
}

json_response(['ok' => false, 'message' => 'Chế độ không hợp lệ.'], 400);
