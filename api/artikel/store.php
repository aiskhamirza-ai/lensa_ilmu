<?php

require_once __DIR__ . '/../config/middleware.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('POST');

$user = requireEditor();
$db   = getDB();
verifyRoleFromDB($user['uid'], $db);

$judul      = trim($_POST['judul']       ?? '');
$konten     = trim($_POST['konten']      ?? '');
$ringkasan  = trim($_POST['ringkasan']   ?? '');
$kategoriId = (int)($_POST['id_kategori'] ?? 0);
$status     = in_array($_POST['status'] ?? '', ['draft', 'published', 'archived'])
              ? $_POST['status'] : 'draft';
$tagIds     = isset($_POST['tag_ids']) ? (array)$_POST['tag_ids'] : [];

if ($judul === '')  err('Judul wajib diisi.', 422);
if ($konten === '') err('Konten wajib diisi.', 422);

// Gambar utama (opsional)
$gambar = null;
if (!empty($_FILES['gambar_utama']['name'])) {
    $gambar = uploadGambar('gambar_utama');
}

// Slug unik
$slug = uniqueSlug(makeSlug($judul), 'artikel', $db);

$stmt = $db->prepare("
    INSERT INTO artikel 
    (judul, slug, ringkasan, konten, gambar_utama, status, id_kategori, id_pengguna, dibuat, diperbarui)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
");
$stmt->execute([
    $judul, $slug, $ringkasan, $konten, 
    $gambar, $status, $kategoriId ?: null, $user['uid']
]);
$newId = (int)$db->lastInsertId();

// Simpan tag
if ($tagIds) {
    $ins = $db->prepare("INSERT IGNORE INTO artikel_tag (id_artikel, id_tag) VALUES (?, ?)");
    foreach ($tagIds as $tid) {
        $tid = (int)$tid;
        if ($tid > 0) $ins->execute([$newId, $tid]);
    }
}

ok(['id' => $newId, 'slug' => $slug], 'Artikel berhasil dibuat.', 201);