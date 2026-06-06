<?php
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('POST');

$data  = getBody();
required($data, ['email']);

$email = trim($data['email']);
$db    = getDB();

$stmt = $db->prepare("SELECT id, nama FROM pengguna WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) err('Email tidak ditemukan.', 404);

// Buat token reset (berlaku 1 jam)
$token   = bin2hex(random_bytes(32));
$expires = date('Y-m-d H:i:s', time() + 3600);

// Simpan token ke database
$db->prepare("UPDATE pengguna SET reset_token = ?, reset_expires = ? WHERE id = ?")
   ->execute([$token, $expires, $user['id']]);

// Kembalikan token (di production ini dikirim via email)
ok([
  'token' => $token,
  'nama'  => $user['nama'],
  'pesan' => 'Token reset password berhasil dibuat. Salin token di bawah dan buka halaman reset password.'
], 'Token berhasil dibuat.');