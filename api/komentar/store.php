<?php

require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../config/database.php';

setCorsHeaders();
requireMethod('POST');

$data = getBody();
required($data, ['id_artikel', 'nama', 'konten']);

$artikelId = (int)$data['id_artikel'];
$nama      = trim($data['nama']);
$email     = trim($data['email'] ?? '');
$konten    = trim($data['konten']);

if (mb_strlen($konten) < 3)    err('Komentar terlalu pendek.', 422);
if (mb_strlen($konten) > 2000) err('Komentar terlalu panjang (maks 2000 karakter).', 422);
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    err('Format email tidak valid.', 422);
}

$db   = getDB();
$stmt = $db->prepare("SELECT id FROM artikel WHERE id = ? AND status = 'published'");
$stmt->execute([$artikelId]);
if (!$stmt->fetch()) err('Artikel tidak ditemukan.', 404);

// Anti-spam: 1 IP max 5 komentar per jam
$ip = $_SERVER['HTTP_X_FORWARDED_FOR'] 
    ?? $_SERVER['HTTP_X_REAL_IP'] 
    ?? $_SERVER['REMOTE_ADDR'] 
    ?? '0.0.0.0';

// Ambil IP pertama jika ada beberapa (dari proxy chain)
$ip = trim(explode(',', $ip)[0]);

// Hanya cek anti-spam jika IP valid
if ($ip !== '0.0.0.0') {
    $check = $db->prepare("
        SELECT COUNT(*) FROM komentar
        WHERE ip_address = ? AND dibuat >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ");
    $check->execute([$ip]);
    if ((int)$check->fetchColumn() >= 5) {
        err('Terlalu banyak komentar. Coba lagi nanti.', 429);
    }
}

$db->prepare("
    INSERT INTO komentar (id_artikel, nama, email, konten, status, ip_address, dibuat)
    VALUES (?, ?, ?, ?, 'pending', ?, NOW())
")->execute([$artikelId, $nama, $email, $konten, $ip]);

ok(null, 'Komentar berhasil dikirim dan sedang menunggu moderasi.', 201);