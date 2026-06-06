<?php

require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('GET');

$slug = trim($_GET['slug'] ?? '');
if ($slug === '') err('Parameter slug wajib diisi.', 422);

$db   = getDB();
$stmt = $db->prepare("
    SELECT
        a.id, a.judul, a.slug, a.ringkasan, a.konten, a.gambar_utama,
        a.status, a.dibuat, a.diperbarui,
        k.id   AS kategori_id,
        k.nama AS kategori_nama,
        k.slug AS kategori_slug,
        p.id   AS pengguna_id,
        p.nama AS penulis_nama,
        p.foto AS penulis_foto
    FROM artikel a
    LEFT JOIN kategori k ON k.id = a.id_kategori
    LEFT JOIN pengguna p ON p.id = a.id_pengguna
    WHERE a.slug = ? AND a.status = 'published'
");
$stmt->execute([$slug]);
$artikel = $stmt->fetch();
if (!$artikel) err('Artikel tidak ditemukan.', 404);

// Tag
$tagStmt = $db->prepare("
    SELECT t.id, t.nama, t.slug
    FROM artikel_tag at2
    JOIN tag t ON t.id = at2.id_tag
    WHERE at2.id_artikel = ?
");
$tagStmt->execute([$artikel['id']]);
$artikel['tags'] = $tagStmt->fetchAll();

// Komentar (hanya approved)
$komStmt = $db->prepare("
    SELECT id, nama, konten, dibuat
    FROM komentar
    WHERE id_artikel = ? AND status = 'approved'
    ORDER BY dibuat ASC
");
$komStmt->execute([$artikel['id']]);
$artikel['komentar'] = $komStmt->fetchAll();

ok($artikel);
