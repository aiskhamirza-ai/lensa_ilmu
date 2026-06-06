<?php

require_once __DIR__ . '/../config/middleware.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('GET');

$user = requireEditor();
$id   = (int)($_GET['id'] ?? 0);
if ($id < 1) err('Parameter id tidak valid.', 422);

$db   = getDB();
$stmt = $db->prepare("
    SELECT a.*, k.nama AS kategori_nama, p.nama AS penulis_nama
    FROM artikel a
    LEFT JOIN kategori k ON k.id = a.id_kategori
    LEFT JOIN pengguna p ON p.id = a.id_pengguna
    WHERE a.id = ?
");
$stmt->execute([$id]);
$artikel = $stmt->fetch();
if (!$artikel) err('Artikel tidak ditemukan.', 404);

// Editor hanya bisa lihat milik sendiri
if ($user['role'] === 'editor' && (int)$artikel['id_pengguna'] !== $user['uid']) {
    err('Anda tidak memiliki akses ke artikel ini.', 403);
}

// Tag
$tagStmt = $db->prepare("
    SELECT t.id, t.nama, t.slug 
    FROM artikel_tag at2 
    JOIN tag t ON t.id = at2.id_tag 
    WHERE at2.id_artikel = ?
");
$tagStmt->execute([$id]);
$artikel['tags'] = $tagStmt->fetchAll();

ok($artikel);