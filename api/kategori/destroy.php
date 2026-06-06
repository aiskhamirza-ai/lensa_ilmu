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
$stmt = $db->prepare("SELECT id FROM kategori WHERE id = ?");
$stmt->execute([$id]);
if (!$stmt->fetch()) err('Kategori tidak ditemukan.', 404);

// Set artikel yang pakai kategori ini menjadi NULL
$db->prepare("
    UPDATE artikel SET id_kategori = NULL WHERE id_kategori = ?
")->execute([$id]);

$db->prepare("DELETE FROM kategori WHERE id = ?")->execute([$id]);
ok(null, 'Kategori berhasil dihapus.');