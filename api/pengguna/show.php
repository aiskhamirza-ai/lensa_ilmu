<?php

require_once __DIR__ . '/../config/middleware.php';
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('GET');
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
if ($id < 1) err('Parameter id tidak valid.', 422);

$db   = getDB();
$stmt = $db->prepare("
    SELECT id, nama, email, role, bio, foto, aktif, dibuat 
    FROM pengguna 
    WHERE id = ?
");
$stmt->execute([$id]);
$user = $stmt->fetch();
if (!$user) err('Pengguna tidak ditemukan.', 404);
ok($user);