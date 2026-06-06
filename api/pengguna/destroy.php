<?php

require_once __DIR__ . '/../config/middleware.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('POST');

$admin = requireAdmin();
$db    = getDB();
verifyRoleFromDB($admin['uid'], $db);

$data = getBody();
$id   = (int)($data['id'] ?? 0);
if ($id < 1) err('Parameter id tidak valid.', 422);
if ($id === $admin['uid']) err('Tidak dapat menghapus akun Anda sendiri.', 403);

$stmt = $db->prepare("SELECT * FROM pengguna WHERE id = ?");
$stmt->execute([$id]);
$target = $stmt->fetch();
if (!$target) err('Pengguna tidak ditemukan.', 404);

// Hapus foto profil
if ($target['foto']) {
    $path = __DIR__ . '/../../uploads/' . $target['foto'];
    if (file_exists($path)) @unlink($path);
}

// Set artikel ke NULL
$db->prepare("UPDATE artikel SET id_pengguna = NULL WHERE id_pengguna = ?")->execute([$id]);
$db->prepare("DELETE FROM pengguna WHERE id = ?")->execute([$id]);

ok(null, 'Pengguna berhasil dihapus.');