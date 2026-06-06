<?php

require_once __DIR__ . '/../config/middleware.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('POST');
requireAdmin();

$data   = getBody();
$id     = (int)($data['id'] ?? 0);
$status = $data['status'] ?? '';

if ($id < 1) err('Parameter id tidak valid.', 422);
if (!in_array($status, ['pending', 'approved', 'spam'], true)) {
    err('Status tidak valid. Gunakan: pending, approved, atau spam.', 422);
}

$db   = getDB();
$stmt = $db->prepare("SELECT id FROM komentar WHERE id = ?");
$stmt->execute([$id]);
if (!$stmt->fetch()) err('Komentar tidak ditemukan.', 404);

$db->prepare("UPDATE komentar SET status = ? WHERE id = ?")
   ->execute([$status, $id]);

ok(null, 'Status komentar berhasil diperbarui.');