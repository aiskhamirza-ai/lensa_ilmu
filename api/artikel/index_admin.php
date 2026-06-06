<?php

require_once __DIR__ . '/../config/middleware.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

startSession(); 
setCorsHeaders();
requireMethod('GET');

$user = requireEditor();   // min. harus login sebagai editor
$db   = getDB();

$page    = max(1, (int)($_GET['page']     ?? 1));
$perPage = min(100, max(5, (int)($_GET['per_page'] ?? 50)));
$q       = trim($_GET['q'] ?? '');
$status  = in_array($_GET['status'] ?? '', ['draft','published','archived'])
           ? $_GET['status'] : null;

$where  = [];
$params = [];

// Editor hanya melihat artikel miliknya sendiri
if ($user['role'] === 'editor') {
    $where[]  = 'a.id_pengguna = ?';
    $params[] = $user['uid'];
}

if ($q !== '') {
    $where[]  = '(a.judul LIKE ? OR a.ringkasan LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($status) {
    $where[]  = 'a.status = ?';
    $params[] = $status;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "
    SELECT
        a.id, a.judul, a.slug, a.ringkasan, a.gambar_utama,
        a.status, a.dibuat, a.diperbarui,
        a.id_pengguna,
        k.id   AS kategori_id,
        k.nama AS kategori_nama,
        p.nama AS penulis_nama
    FROM artikel a
    LEFT JOIN kategori k ON k.id = a.id_kategori
    LEFT JOIN pengguna p ON p.id = a.id_pengguna
    $whereSql
    ORDER BY a.dibuat DESC
";

ok(paginate($db, $sql, $params, $page, $perPage));
