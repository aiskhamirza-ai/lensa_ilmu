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
$stmt = $db->prepare("SELECT id FROM komentar WHERE id = ?");
$stmt->execute([$id]);
if (!$stmt->fetch()) err('Komentar tidak ditemukan.', 404);

$db->prepare("DELETE FROM komentar WHERE id = ?")->execute([$id]);
ok(null, 'Komentar berhasil dihapus.');