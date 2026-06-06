<?php

require_once __DIR__ . '/../config/middleware.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('GET');
requireAdmin();

$db   = getDB();
$rows = $db->query("
    SELECT id, nama, email, role, bio, foto, aktif, dibuat
    FROM pengguna
    ORDER BY dibuat DESC
")->fetchAll();

ok($rows);