<?php

require_once __DIR__ . '/../config/middleware.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('POST');

$user = requireEditor();
$db   = getDB();
verifyRoleFromDB($user['uid'], $db);

$id = (int)($_POST['id'] ?? 0);
if ($id < 1) err('Parameter id tidak valid.', 422);

// Ambil artikel
$stmt = $db->prepare("SELECT * FROM artikel WHERE id = ?");
$stmt->execute([$id]);
$artikel = $stmt->fetch();
if (!$artikel) err('Artikel tidak ditemukan.', 404);

// Editor hanya edit milik sendiri
if ($user['role'] === 'editor' && (int)$artikel['id_pengguna'] !== $user['uid']) {
    err('Anda tidak memiliki akses untuk mengedit artikel ini.', 403);
}

$judul      = trim($_POST['judul']       ?? $artikel['judul']);
$konten     = trim($_POST['konten']      ?? $artikel['konten']);
$ringkasan  = trim($_POST['ringkasan']   ?? $artikel['ringkasan']);
$kategoriId = isset($_POST['id_kategori']) ? (int)$_POST['id_kategori'] : $artikel['id_kategori'];
$status     = in_array($_POST['status'] ?? '', ['draft', 'published', 'archived'])
              ? $_POST['status'] : $artikel['status'];
$tagIds     = isset($_POST['tag_ids']) ? (array)$_POST['tag_ids'] : null;

if ($judul === '')  err('Judul wajib diisi.', 422);
if ($konten === '') err('Konten wajib diisi.', 422);

// Gambar baru (opsional)
$gambar = $artikel['gambar_utama'];
if (!empty($_FILES['gambar_utama']['name'])) {
    if ($gambar) {
        $oldPath = __DIR__ . '/../../uploads/' . $gambar;
        if (file_exists($oldPath)) @unlink($oldPath);
    }
    $gambar = uploadGambar('gambar_utama');
}

// Slug: regenerate hanya jika judul berubah
$slug = $artikel['slug'];
if ($judul !== $artikel['judul']) {
    $slug = uniqueSlug(makeSlug($judul), 'artikel', $db, $id);
}

$db->prepare("
    UPDATE artikel
    SET judul = ?, slug = ?, ringkasan = ?, konten = ?, gambar_utama = ?,
        status = ?, id_kategori = ?, diperbarui = NOW()
    WHERE id = ?
")->execute([$judul, $slug, $ringkasan, $konten, $gambar, $status, $kategoriId ?: null, $id]);

// Update tag
if ($tagIds !== null) {
    $db->prepare("DELETE FROM artikel_tag WHERE id_artikel = ?")->execute([$id]);
    $ins = $db->prepare("INSERT IGNORE INTO artikel_tag (id_artikel, id_tag) VALUES (?, ?)");
    foreach ($tagIds as $tid) {
        $tid = (int)$tid;
        if ($tid > 0) $ins->execute([$id, $tid]);
    }
}

ok(['id' => $id, 'slug' => $slug], 'Artikel berhasil diperbarui.');