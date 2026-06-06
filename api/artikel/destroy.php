<?php

require_once __DIR__ . '/../config/middleware.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('POST');

$user = requireEditor();
$db   = getDB();
verifyRoleFromDB($user['uid'], $db);

$data = getBody();
$id   = (int)($data['id'] ?? 0);
if ($id < 1) err('Parameter id tidak valid.', 422);

$stmt = $db->prepare("SELECT * FROM artikel WHERE id = ?");
$stmt->execute([$id]);
$artikel = $stmt->fetch();
if (!$artikel) err('Artikel tidak ditemukan.', 404);

// Editor hanya hapus milik sendiri
if ($user['role'] === 'editor' && (int)$artikel['id_pengguna'] !== $user['uid']) {
    err('Anda tidak memiliki akses untuk menghapus artikel ini.', 403);
}

// Hapus gambar utama
if ($artikel['gambar_utama']) {
    $path = __DIR__ . '/../../uploads/' . $artikel['gambar_utama'];
    if (file_exists($path)) @unlink($path);
}

// Hapus relasi tag
$db->prepare("DELETE FROM artikel_tag WHERE id_artikel = ?")->execute([$id]);

// Hapus komentar terkait
$db->prepare("DELETE FROM komentar WHERE id_artikel = ?")->execute([$id]);

// Hapus artikel
$db->prepare("DELETE FROM artikel WHERE id = ?")->execute([$id]);

ok(null, 'Artikel berhasil dihapus.');