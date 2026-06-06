<?php

require_once __DIR__ . '/../config/middleware.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('GET');
requireAdmin();

$db      = getDB();
$page    = max(1, (int)($_GET['page']     ?? 1));
$perPage = min(50, max(5, (int)($_GET['per_page'] ?? 20)));
$status  = in_array($_GET['status'] ?? '', ['pending', 'approved', 'spam'])
           ? $_GET['status'] : null;

$where  = [];
$params = [];
if ($status) {
    $where[]  = "k.status = ?";
    $params[] = $status;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "
    SELECT k.id, k.nama, k.email, k.konten, k.status, k.dibuat,
           a.id AS artikel_id, a.judul AS artikel_judul, a.slug AS artikel_slug
    FROM komentar k
    JOIN artikel a ON a.id = k.id_artikel
    $whereSql
    ORDER BY k.dibuat DESC
";

ok(paginate($db, $sql, $params, $page, $perPage));
