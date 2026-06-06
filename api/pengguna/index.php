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
$role    = in_array($_GET['role'] ?? '', ['admin', 'editor']) ? $_GET['role'] : null;

$where  = [];
$params = [];
if ($role) {
    $where[]  = "role = ?";
    $params[] = $role;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "
    SELECT id, nama, email, role, aktif, dibuat
    FROM pengguna
    $whereSql
    ORDER BY dibuat DESC
";

ok(paginate($db, $sql, $params, $page, $perPage));