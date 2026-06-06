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
$stmt = $db->prepare("SELECT * FROM tag WHERE id = ?");
$stmt->execute([$id]);
$tag  = $stmt->fetch();
if (!$tag) err('Tag tidak ditemukan.', 404);

$nama = trim($data['nama'] ?? $tag['nama']);
if ($nama === '') err('Nama tag wajib diisi.', 422);

// Cek duplikat nama (exclude diri sendiri)
$dup = $db->prepare("SELECT id FROM tag WHERE nama = ? AND id != ?");
$dup->execute([$nama, $id]);
if ($dup->fetch()) err('Nama tag sudah digunakan.', 409);

$slug = ($nama !== $tag['nama']) ? uniqueSlug(makeSlug($nama), 'tag', $db, $id) : $tag['slug'];

$db->prepare("UPDATE tag SET nama = ?, slug = ? WHERE id = ?")
   ->execute([$nama, $slug, $id]);

ok(['id' => $id, 'slug' => $slug], 'Tag berhasil diperbarui.');
