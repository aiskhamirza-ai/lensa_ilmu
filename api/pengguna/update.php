<?php

require_once __DIR__ . '/../config/middleware.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('POST');

$user = requireLogin();
$db   = getDB();

$isMultipart = str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'multipart');
if ($isMultipart) {
    $id = (int)($_POST['id'] ?? 0);
} else {
    $data = getBody();
    $id   = (int)($data['id'] ?? 0);
}
if ($id < 1) err('Parameter id tidak valid.', 422);

// Editor hanya bisa update dirinya sendiri
if ($user['role'] === 'editor' && $id !== $user['uid']) {
    err('Editor hanya dapat mengubah profil sendiri.', 403);
}

$stmt = $db->prepare("SELECT * FROM pengguna WHERE id = ?");
$stmt->execute([$id]);
$target = $stmt->fetch();
if (!$target) err('Pengguna tidak ditemukan.', 404);

$set    = [];
$params = [];

if ($isMultipart) {
    $src = $_POST;
} else {
    $src = $data;
}

if (isset($src['nama']) && trim($src['nama']) !== '') {
    $set[]    = "nama = ?";
    $params[] = trim($src['nama']);
}
if (isset($src['bio'])) {
    $set[]    = "bio = ?";
    $params[] = trim($src['bio']);
}

// Hanya admin yang boleh mengubah email, role, dan status aktif
if ($user['role'] === 'admin') {
    if (isset($src['email']) && filter_var(trim($src['email']), FILTER_VALIDATE_EMAIL)) {
        $dupStmt = $db->prepare("SELECT id FROM pengguna WHERE email = ? AND id != ?");
        $dupStmt->execute([trim($src['email']), $id]);
        if ($dupStmt->fetch()) err('Email sudah digunakan.', 409);
        $set[]    = "email = ?";
        $params[] = trim($src['email']);
    }
    if (isset($src['role']) && in_array($src['role'], ['admin', 'editor'], true)) {
        $set[]    = "role = ?";
        $params[] = $src['role'];
    }
    if (isset($src['aktif'])) {
        $set[]    = "aktif = ?";
        $params[] = (int)(bool)$src['aktif'];
    }
}

// Ganti password
if (!empty($src['password'])) {
    if (strlen($src['password']) < 8) err('Password minimal 8 karakter.', 422);
    $set[]    = "password = ?";
    $params[] = password_hash($src['password'], PASSWORD_BCRYPT);
}

// Foto profil
if (!empty($_FILES['foto']['name'])) {
    if ($target['foto']) {
        $old = __DIR__ . '/../../uploads/' . $target['foto'];
        if (file_exists($old)) @unlink($old);
    }
    $foto     = uploadGambar('foto');
    $set[]    = "foto = ?";
    $params[] = $foto;
}

if (empty($set)) err('Tidak ada data yang diubah.', 422);

$params[] = $id;
$db->prepare("UPDATE pengguna SET " . implode(', ', $set) . " WHERE id = ?")
   ->execute($params);

ok(null, 'Profil berhasil diperbarui.');