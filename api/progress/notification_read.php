<?php
require_once __DIR__ . '/../../core/permission.php';

$user = require_login(true);
require_csrf(true);

$pdo = get_db();
$pdo->prepare('UPDATE thong_bao SET da_doc = 1 WHERE nguoi_dung_id = ?')->execute([(int) $user['id']]);
json_response(['ok' => true]);
