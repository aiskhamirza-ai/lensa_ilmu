<?php

require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/middleware.php';

setCorsHeaders();
requireMethod('POST');

$data = getBody();
required($data, ['nama', 'email', 'password']);

$nama     = trim($data['nama']);
$email    = trim($data['email']);
$password = $data['password'];
$bio      = trim($data['bio'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) err('Format email tidak valid.', 422);
if (strlen($password) < 6) err('Password minimal 6 karakter.', 422);
if (strlen($nama) < 2) err('Nama minimal 2 karakter.', 422);

$db = getDB();

// Cek apakah sudah ada admin — jika belum, jadikan admin; jika sudah, jadikan editor
$countAdmin = $db->query("SELECT COUNT(*) FROM pengguna WHERE role = 'admin'")->fetchColumn();
$role = ((int)$countAdmin === 0) ? 'admin' : 'editor';

// Cek duplikat email
$stmt = $db->prepare("SELECT id FROM pengguna WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) err('Email sudah digunakan.', 409);

$hash = password_hash($password, PASSWORD_BCRYPT);
$db->prepare("
    INSERT INTO pengguna (nama, email, password, role, bio, aktif, dibuat)
    VALUES (?, ?, ?, ?, ?, 1, NOW())
")->execute([$nama, $email, $hash, $role, $bio]);

$newId = (int)$db->lastInsertId();

// Langsung login setelah register
startSession();
session_regenerate_id(true);
$_SESSION['uid']         = $newId;
$_SESSION['role']        = $role;
$_SESSION['nama']        = $nama;
$_SESSION['last_active'] = time();

ok([
    'id'   => $newId,
    'nama' => $nama,
    'email'=> $email,
    'role' => $role,
], 'Registrasi berhasil. Anda otomatis masuk sebagai ' . $role . '.', 201);
