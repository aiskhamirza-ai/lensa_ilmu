<?php
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('POST');

$data = getBody();
required($data, ['token', 'password']);

$token    = trim($data['token']);
$password = $data['password'];

if (strlen($password) < 6) err('Password minimal 6 karakter.', 422);

$db   = getDB();
$stmt = $db->prepare("SELECT id FROM pengguna WHERE reset_token = ? AND reset_expires > NOW()");
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) err('Token tidak valid atau sudah kadaluarsa.', 400);

// Update password dan hapus token
$hash = password_hash($password, PASSWORD_DEFAULT);
$db->prepare("UPDATE pengguna SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?")
   ->execute([$hash, $user['id']]);

ok([], 'Password berhasil direset. Silakan login dengan password baru.');