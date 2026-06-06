<?php

require_once __DIR__ . '/../config/middleware.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

startSession();
setCorsHeaders();
requireMethod('POST');

$data = getBody();
required($data, ['email', 'password']);

$email    = trim($data['email']);
$password = $data['password'];

$db   = getDB();
$stmt = $db->prepare("SELECT id, nama, email, password, role, aktif FROM pengguna WHERE nama = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    err('Email atau password salah.', 401);
}
if (!$user['aktif']) {
    err('Akun Anda dinonaktifkan. Hubungi administrator.', 403);
}

session_regenerate_id(true);

$_SESSION['uid']         = $user['id'];
$_SESSION['role']        = $user['role'];
$_SESSION['nama']        = $user['nama'];
$_SESSION['email']       = $user['email'];
$_SESSION['last_active'] = time();

ok([
    'uid'   => $user['id'],
    'nama'  => $user['nama'],
    'email' => $user['email'],
    'role'  => $user['role'],
], 'Login berhasil.');