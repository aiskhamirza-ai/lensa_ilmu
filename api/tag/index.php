<?php

require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('GET');

$db = getDB();
$stmt = $db->prepare("
    SELECT t.id, t.nama, t.slug, t.dibuat_pada,
           COUNT(at2.id_artikel) AS jumlah_artikel
    FROM tag t
    LEFT JOIN artikel_tag at2 ON at2.id_tag = t.id
    GROUP BY t.id
    ORDER BY t.nama ASC
");
$stmt->execute();
ok($stmt->fetchAll());
