<?php

require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('GET');

$db      = getDB();
$page    = max(1, (int)($_GET['page']    ?? 1));
$perPage = min(50, max(5, (int)($_GET['per_page'] ?? 10)));
$q       = trim($_GET['q']           ?? '');
$katId   = (int)($_GET['kategori_id'] ?? 0);
$tagId   = (int)($_GET['tag_id']      ?? 0);

$where  = ["a.status = 'published'"];
$params = [];

if ($q !== '') {
    $where[]  = "(a.judul LIKE ? OR a.konten LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($katId > 0) {
    $where[]  = "a.id_kategori = ?";
    $params[] = $katId;
}
if ($tagId > 0) {
    $where[] = "EXISTS (
        SELECT 1 FROM artikel_tag at2
        WHERE at2.id_artikel = a.id AND at2.id_tag = ?
    )";
    $params[] = $tagId;
}

$whereSql = implode(' AND ', $where);

$sql = "
    SELECT
        a.id, a.judul, a.slug, a.ringkasan, a.gambar_utama,
        a.dibuat, a.diperbarui,
        k.id   AS kategori_id,
        k.nama AS kategori_nama,
        p.nama AS penulis_nama,
        p.foto AS penulis_foto
    FROM artikel a
    LEFT JOIN kategori k ON k.id = a.id_kategori
    LEFT JOIN pengguna p ON p.id = a.id_pengguna
    WHERE $whereSql
    ORDER BY a.dibuat DESC
";

$result = paginate($db, $sql, $params, $page, $perPage);

$ids = array_column($result['items'], 'id');
if ($ids) {
    $in   = implode(',', array_fill(0, count($ids), '?'));
    $tags = $db->prepare("
        SELECT at2.id_artikel, t.id, t.nama, t.slug
        FROM artikel_tag at2
        JOIN tag t ON t.id = at2.id_tag
        WHERE at2.id_artikel IN ($in)
    ");
    $tags->execute($ids);
    $tagMap = [];
    foreach ($tags->fetchAll() as $row) {
        $tagMap[$row['id_artikel']][] = [
            'id'   => $row['id'],
            'nama' => $row['nama'],
            'slug' => $row['slug'],
        ];
    }
    foreach ($result['items'] as &$item) {
        $item['tags'] = $tagMap[$item['id']] ?? [];
    }
    unset($item);
}

ok($result);