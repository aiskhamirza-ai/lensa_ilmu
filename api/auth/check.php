<?php

require_once __DIR__ . '/../config/middleware.php';
require_once __DIR__ . '/../config/helper.php';

startSession();
setCorsHeaders();
requireMethod('GET');

if (empty($_SESSION['uid'])) {
    err('Belum login.', 401);
}

if (!empty($_SESSION['last_active']) && (time() - $_SESSION['last_active']) > SESSION_TIMEOUT) {
    session_unset();
    session_destroy();
    err('Sesi telah habis.', 401);
}
$_SESSION['last_active'] = time();

require_once __DIR__ . '/../config/database.php';
$db   = getDB();
$stmt = $db->prepare("SELECT foto FROM pengguna WHERE id = ?");
$stmt->execute([$_SESSION['uid']]);
$row  = $stmt->fetch();

ok([
    'uid'   => (int)    $_SESSION['uid'],
    'nama'  => (string) $_SESSION['nama'],
    'role'  => (string) $_SESSION['role'],
    'email' => (string) $_SESSION['email'],
    'foto'  => $row['foto'] ?? null,
], 'Sesi aktif.');