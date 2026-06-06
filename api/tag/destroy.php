<?php

require_once __DIR__ . '/../config/middleware.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('POST');
requireAdmin();

$data = getBody();
$id   = (int)($data['id'] ?? 0);
if ($id < 1) err('Parameter id tidak valid.', 422);

$db   = getDB();
$stmt = $db->prepare("SELECT id FROM tag WHERE id = ?");
$stmt->execute([$id]);
if (!$stmt->fetch()) err('Tag tidak ditemukan.', 404);

// Hapus relasi artikel_tag
$db->prepare("DELETE FROM artikel_tag WHERE id_tag = ?")->execute([$id]);

// Hapus tag
$db->prepare("DELETE FROM tag WHERE id = ?")->execute([$id]);

ok(null, 'Tag berhasil dihapus.');
