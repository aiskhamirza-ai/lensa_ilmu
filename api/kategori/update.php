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
$stmt = $db->prepare("SELECT * FROM kategori WHERE id = ?");
$stmt->execute([$id]);
$kat = $stmt->fetch();
if (!$kat) err('Kategori tidak ditemukan.', 404);

$nama      = trim($data['nama']      ?? $kat['nama']);
$deskripsi = trim($data['deskripsi'] ?? $kat['deskripsi']);
if ($nama === '') err('Nama kategori wajib diisi.', 422);

$slug = ($nama !== $kat['nama'])
    ? uniqueSlug(makeSlug($nama), 'kategori', $db, $id)
    : $kat['slug'];

$db->prepare("
    UPDATE kategori 
    SET nama = ?, slug = ?, deskripsi = ? 
    WHERE id = ?
")->execute([$nama, $slug, $deskripsi, $id]);

ok(['id' => $id, 'slug' => $slug], 'Kategori berhasil diperbarui.');