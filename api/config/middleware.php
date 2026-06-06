<?php

$sessionPath = realpath(__DIR__ . '/../../') . DIRECTORY_SEPARATOR . 'sessions';
if (!is_dir($sessionPath)) mkdir($sessionPath, 0777, true);
ini_set('session.save_path', $sessionPath);

// Auto-start session saat middleware di-require
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => false,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

define('SESSION_TIMEOUT', 8 * 60 * 60);

function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => false,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function requireLogin(): array {
    startSession();
    if (empty($_SESSION['uid'])) {
        err('Sesi tidak ditemukan. Silakan login.', 401);
    }
    if (!empty($_SESSION['last_active']) && (time() - $_SESSION['last_active']) > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        err('Sesi telah habis. Silakan login kembali.', 401);
    }
    $_SESSION['last_active'] = time();

    return [
        'uid'   => (int)    $_SESSION['uid'],
        'role'  => (string) $_SESSION['role'],
        'nama'  => (string) $_SESSION['nama'],
    ];
}

function requireAdmin(): array {
    $user = requireLogin();
    if ($user['role'] !== 'admin') {
        err('Akses ditolak. Hanya Admin yang diizinkan.', 403);
    }
    return $user;
}

function requireEditor(): array {
    $user = requireLogin();
    if (!in_array($user['role'], ['admin', 'editor'], true)) {
        err('Akses ditolak. Hanya Editor/Admin yang diizinkan.', 403);
    }
    return $user;
}

function verifyRoleFromDB(int $uid, PDO $db): string {
    $stmt = $db->prepare("SELECT role FROM pengguna WHERE id = ? AND aktif = 1");
    $stmt->execute([$uid]);
    $row = $stmt->fetch();
    if (!$row) {
        session_unset();
        session_destroy();
        err('Akun tidak ditemukan atau dinonaktifkan.', 401);
    }
    return $row['role'];
}