<?php

require_once __DIR__ . '/../config/middleware.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('POST');
requireAdmin();

$data = getBody();
required($data, ['nama']);

$nama = trim($data['nama']);
if ($nama === '') err('Nama tag wajib diisi.', 422);

$db   = getDB();
$dup = $db->prepare("SELECT id FROM tag WHERE nama = ?");
$dup->execute([$nama]);
if ($dup->fetch()) err('Nama tag sudah digunakan.', 409);

// Baru generate slug setelah lolos validasi
$slug = uniqueSlug(makeSlug($nama), 'tag', $db);

$db->prepare("INSERT INTO tag (nama, slug) VALUES (?, ?)")
   ->execute([$nama, $slug]);

ok(['id' => (int)$db->lastInsertId(), 'slug' => $slug], 'Tag berhasil ditambahkan.', 201);
