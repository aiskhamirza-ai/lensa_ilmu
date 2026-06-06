<?php

require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('GET');

$slug = trim($_GET['slug'] ?? '');
if ($slug === '') err('Parameter slug wajib diisi.', 422);

$db   = getDB();
$stmt = $db->prepare("SELECT * FROM kategori WHERE slug = ?");
$stmt->execute([$slug]);
$kat  = $stmt->fetch();
if (!$kat) err('Kategori tidak ditemukan.', 404);
ok($kat);