<?php

require_once __DIR__ . '/../config/middleware.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('POST');
requireAdmin();

$data = getBody();
required($data, ['nama', 'email', 'password', 'role']);

$nama     = trim($data['nama']);
$email    = trim($data['email']);
$password = $data['password'];
$role     = $data['role'];
$bio      = trim($data['bio'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) err('Format email tidak valid.', 422);
if (!in_array($role, ['admin', 'editor'], true))  err('Role tidak valid. Gunakan: admin atau editor.', 422);
if (strlen($password) < 8) err('Password minimal 8 karakter.', 422);

$db = getDB();

// Cek duplikat email
$stmt = $db->prepare("SELECT id FROM pengguna WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) err('Email sudah digunakan.', 409);

$hash = password_hash($password, PASSWORD_BCRYPT);
$db->prepare("
    INSERT INTO pengguna (nama, email, password, role, bio, aktif, dibuat)
    VALUES (?, ?, ?, ?, ?, 1, NOW())
")->execute([$nama, $email, $hash, $role, $bio]);

ok(['id' => (int)$db->lastInsertId()], 'Pengguna berhasil ditambahkan.', 201);