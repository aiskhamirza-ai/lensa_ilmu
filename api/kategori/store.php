<?php

require_once __DIR__ . '/../config/middleware.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('POST');
requireAdmin();

$data = getBody();
required($data, ['nama']);

$db        = getDB();
$nama      = trim($data['nama']);
$deskripsi = trim($data['deskripsi'] ?? '');
$slug      = uniqueSlug(makeSlug($nama), 'kategori', $db);

$db->prepare("
    INSERT INTO kategori (nama, slug, deskripsi, dibuat) 
    VALUES (?, ?, ?, NOW())
")->execute([$nama, $slug, $deskripsi]);

ok(['id' => (int)$db->lastInsertId(), 'slug' => $slug], 'Kategori berhasil ditambahkan.', 201);