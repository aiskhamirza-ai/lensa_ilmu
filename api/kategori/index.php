<?php

require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('GET');

$db   = getDB();
$stmt = $db->query("SELECT id, nama, slug, deskripsi, dibuat FROM kategori ORDER BY nama ASC");
ok($stmt->fetchAll());