<?php

require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('GET');

$id = (int)($_GET['id'] ?? 0);
if ($id < 1) err('Parameter id tidak valid.', 422);

$db = getDB();
$stmt = $db->prepare("SELECT id, nama, slug, dibuat_pada FROM tag WHERE id = ?");
$stmt->execute([$id]);
$tag = $stmt->fetch();
if (!$tag) err('Tag tidak ditemukan.', 404);

ok($tag);
